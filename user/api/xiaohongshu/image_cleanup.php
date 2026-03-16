<?php
/**
 * 图片清理 API
 * 
 * 功能：
 * 1. 将被替换的旧图片移动到临时文件夹
 * 2. 清理超过1小时的临时图片
 * 3. 清理数据库中没有引用的孤立图片
 * 
 * 调用方式：
 * - 定时任务：php image_cleanup.php （命令行）
 * - API调用：?a=cleanup （需要管理员权限）
 * - 移动旧图片：moveToTemp($oldImagePath) （内部调用）
 */

// 如果是命令行调用
if (php_sapi_name() === 'cli') {
    require_once __DIR__ . '/../../../core/config.php';
    require_once __DIR__ . '/../../../core/db.php';
    
    $db = new Database();
    cleanupTempImages($db);
    cleanupOrphanImages($db);
    echo "清理完成\n";
    exit;
}

// API 调用
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../core/config.php';
require_once __DIR__ . '/../../../core/db.php';

$action = $_GET['a'] ?? '';

switch ($action) {
    case 'cleanup':
        // 需要管理员权限
        if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            echo json_encode(['success' => false, 'message' => '需要管理员权限']);
            exit;
        }
        
        $db = new Database();
        $tempResult = cleanupTempImages($db);
        $orphanResult = cleanupOrphanImages($db);
        
        echo json_encode([
            'success' => true,
            'message' => '清理完成',
            'data' => [
                'temp_deleted' => $tempResult,
                'orphan_deleted' => $orphanResult
            ]
        ]);
        break;
        
    case 'stats':
        // 查看存储统计
        if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            echo json_encode(['success' => false, 'message' => '需要管理员权限']);
            exit;
        }
        
        $db = new Database();
        $stats = getStorageStats($db);
        echo json_encode(['success' => true, 'data' => $stats]);
        break;
    
    case 'cron':
        // 定时任务调用（通过密钥验证）
        // 使用方式：?a=cron&key=你的密钥
        // 密钥可以在 xhs_config 表中配置，或使用默认密钥
        $key = $_GET['key'] ?? '';
        
        // 从配置获取密钥，如果没有配置则使用默认密钥
        $db = new Database();
        $configKey = $db->fetchOne("SELECT `value` FROM xhs_config WHERE `group` = 'system' AND `key` = 'cron_key'");
        $validKey = $configKey ? $configKey['value'] : 'xhs_cleanup_2024';
        
        if ($key !== $validKey) {
            echo json_encode(['success' => false, 'message' => '密钥错误']);
            exit;
        }
        
        $tempResult = cleanupTempImages($db);
        $orphanResult = cleanupOrphanImages($db);
        
        echo json_encode([
            'success' => true,
            'message' => '定时清理完成',
            'data' => [
                'temp_deleted' => $tempResult,
                'orphan_deleted' => $orphanResult,
                'time' => date('Y-m-d H:i:s')
            ]
        ]);
        break;
        
    case '':
        // 默认显示使用说明
        echo json_encode([
            'success' => true,
            'message' => '图片清理 API',
            'usage' => [
                '查看统计' => '?a=stats (需要管理员登录)',
                '执行清理' => '?a=cleanup (需要管理员登录)',
                '定时任务' => '?a=cron&key=你的密钥',
                '推荐' => '请使用管理后台 /sanyue/app/xiaohongshu.php?tab=storage'
            ]
        ]);
        break;
    default:
        echo json_encode(['success' => false, 'message' => '未知操作']);
}

/**
 * 获取用户图片存储目录
 * @param int $userId 用户ID
 * @return string 目录路径
 */
function getUserImageDir($userId) {
    $baseDir = __DIR__ . '/../../uploads/xiaohongshu/users/' . $userId . '/';
    if (!is_dir($baseDir)) {
        mkdir($baseDir, 0755, true);
    }
    return $baseDir;
}

/**
 * 获取用户图片URL前缀
 * @param int $userId 用户ID
 * @return string URL前缀
 */
function getUserImageUrlPrefix($userId) {
    return '/user/uploads/xiaohongshu/users/' . $userId . '/';
}

/**
 * 获取临时图片目录
 * @return string 目录路径
 */
function getTempImageDir() {
    $tempDir = __DIR__ . '/../../uploads/xiaohongshu/temp/';
    if (!is_dir($tempDir)) {
        mkdir($tempDir, 0755, true);
    }
    return $tempDir;
}

/**
 * 将旧图片移动到临时文件夹
 * @param string $imagePath 图片URL路径（如 /user/uploads/xiaohongshu/users/1/xxx.jpg）
 * @return bool 是否成功
 */
function moveToTemp($imagePath) {
    if (empty($imagePath)) return false;
    
    // 转换URL路径为文件系统路径
    $localPath = __DIR__ . '/../..' . str_replace('/user', '', $imagePath);
    
    if (!file_exists($localPath)) {
        return false;
    }
    
    $tempDir = getTempImageDir();
    $filename = basename($localPath);
    $tempPath = $tempDir . time() . '_' . $filename;
    
    return rename($localPath, $tempPath);
}

/**
 * 清理超过1小时的临时图片
 * @param Database $db
 * @return int 删除的文件数量
 */
function cleanupTempImages($db) {
    $tempDir = getTempImageDir();
    $deletedCount = 0;
    $oneHourAgo = time() - 3600; // 1小时前
    
    if (!is_dir($tempDir)) {
        return 0;
    }
    
    $files = scandir($tempDir);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') continue;
        
        $filePath = $tempDir . $file;
        if (is_file($filePath)) {
            $fileTime = filemtime($filePath);
            if ($fileTime < $oneHourAgo) {
                if (unlink($filePath)) {
                    $deletedCount++;
                }
            }
        }
    }
    
    return $deletedCount;
}

/**
 * 清理数据库中没有引用的孤立图片
 * @param Database $db
 * @return int 删除的文件数量
 */
function cleanupOrphanImages($db) {
    $deletedCount = 0;
    
    // 获取所有数据库中引用的图片
    $referencedImages = [];
    
    // 从 xhs_works 表获取引用的图片
    $works = $db->fetchAll("SELECT images, ref_images FROM xhs_works");
    foreach ($works as $work) {
        $images = json_decode($work['images'] ?: '[]', true);
        $refImages = json_decode($work['ref_images'] ?: '[]', true);
        
        foreach ($images as $img) {
            if ($img && $img !== 'null') {
                $referencedImages[$img] = true;
            }
        }
        foreach ($refImages as $img) {
            if ($img && $img !== 'null') {
                $referencedImages[$img] = true;
            }
        }
    }
    
    // 从 xhs_tasks 表获取引用的图片
    $tasks = $db->fetchAll("SELECT result_image, ref_images FROM xhs_tasks WHERE result_image IS NOT NULL OR ref_images IS NOT NULL");
    foreach ($tasks as $task) {
        if ($task['result_image']) {
            $referencedImages[$task['result_image']] = true;
        }
        $refImages = json_decode($task['ref_images'] ?: '[]', true);
        foreach ($refImages as $img) {
            if ($img && $img !== 'null') {
                $referencedImages[$img] = true;
            }
        }
    }
    
    // 扫描用户目录中的图片
    $usersDir = __DIR__ . '/../../uploads/xiaohongshu/users/';
    if (is_dir($usersDir)) {
        $userDirs = scandir($usersDir);
        foreach ($userDirs as $userDir) {
            if ($userDir === '.' || $userDir === '..') continue;
            
            $userPath = $usersDir . $userDir . '/';
            if (!is_dir($userPath)) continue;
            
            $files = scandir($userPath);
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') continue;
                
                $filePath = $userPath . $file;
                if (!is_file($filePath)) continue;
                
                $urlPath = '/user/uploads/xiaohongshu/users/' . $userDir . '/' . $file;
                
                // 如果图片不在引用列表中，且文件创建时间超过1小时，删除
                if (!isset($referencedImages[$urlPath])) {
                    $fileTime = filemtime($filePath);
                    if ($fileTime < time() - 3600) {
                        if (unlink($filePath)) {
                            $deletedCount++;
                        }
                    }
                }
            }
        }
    }
    
    // 扫描旧的 generated 目录
    $generatedDir = __DIR__ . '/../../uploads/xiaohongshu/generated/';
    if (is_dir($generatedDir)) {
        $files = scandir($generatedDir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            
            $filePath = $generatedDir . $file;
            if (!is_file($filePath)) continue;
            
            $urlPath = '/user/uploads/xiaohongshu/generated/' . $file;
            
            // 如果图片不在引用列表中，且文件创建时间超过1小时，删除
            if (!isset($referencedImages[$urlPath])) {
                $fileTime = filemtime($filePath);
                if ($fileTime < time() - 3600) {
                    if (unlink($filePath)) {
                        $deletedCount++;
                    }
                }
            }
        }
    }
    
    return $deletedCount;
}

/**
 * 获取存储统计信息
 * @param Database $db
 * @return array
 */
function getStorageStats($db) {
    $stats = [
        'users' => [],
        'temp' => ['count' => 0, 'size' => 0],
        'generated' => ['count' => 0, 'size' => 0],
        'total' => ['count' => 0, 'size' => 0]
    ];
    
    // 统计用户目录
    $usersDir = __DIR__ . '/../../uploads/xiaohongshu/users/';
    if (is_dir($usersDir)) {
        $userDirs = scandir($usersDir);
        foreach ($userDirs as $userDir) {
            if ($userDir === '.' || $userDir === '..') continue;
            
            $userPath = $usersDir . $userDir . '/';
            if (!is_dir($userPath)) continue;
            
            $userStats = ['count' => 0, 'size' => 0];
            $files = scandir($userPath);
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') continue;
                $filePath = $userPath . $file;
                if (is_file($filePath)) {
                    $userStats['count']++;
                    $userStats['size'] += filesize($filePath);
                }
            }
            $stats['users'][$userDir] = $userStats;
            $stats['total']['count'] += $userStats['count'];
            $stats['total']['size'] += $userStats['size'];
        }
    }
    
    // 统计临时目录
    $tempDir = __DIR__ . '/../../uploads/xiaohongshu/temp/';
    if (is_dir($tempDir)) {
        $files = scandir($tempDir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            $filePath = $tempDir . $file;
            if (is_file($filePath)) {
                $stats['temp']['count']++;
                $stats['temp']['size'] += filesize($filePath);
            }
        }
        $stats['total']['count'] += $stats['temp']['count'];
        $stats['total']['size'] += $stats['temp']['size'];
    }
    
    // 统计旧的 generated 目录
    $generatedDir = __DIR__ . '/../../uploads/xiaohongshu/generated/';
    if (is_dir($generatedDir)) {
        $files = scandir($generatedDir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            $filePath = $generatedDir . $file;
            if (is_file($filePath)) {
                $stats['generated']['count']++;
                $stats['generated']['size'] += filesize($filePath);
            }
        }
        $stats['total']['count'] += $stats['generated']['count'];
        $stats['total']['size'] += $stats['generated']['size'];
    }
    
    // 格式化大小
    $stats['temp']['size_formatted'] = formatBytes($stats['temp']['size']);
    $stats['generated']['size_formatted'] = formatBytes($stats['generated']['size']);
    $stats['total']['size_formatted'] = formatBytes($stats['total']['size']);
    foreach ($stats['users'] as $userId => $userStats) {
        $stats['users'][$userId]['size_formatted'] = formatBytes($userStats['size']);
    }
    
    return $stats;
}

/**
 * 格式化字节大小
 */
function formatBytes($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' B';
    }
}
