<?php
/**
 * 小红书配置 API
 */
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../../core/config.php';
require_once '../../core/db.php';
require_once '../common/functions.php';
require_once '../config.php';

// 检查登录
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    jsonError('请先登录', 401);
}

$action = $_GET['a'] ?? '';

switch ($action) {
    case 'get':
        getConfig();
        break;
    case 'save':
        saveConfig();
        break;
    case 'storage_stats':
        getStorageStats();
        break;
    case 'cleanup':
        runCleanup();
        break;
    default:
        jsonError('未知操作');
}

/**
 * 获取配置
 */
function getConfig() {
    $group = clean_input($_GET['group'] ?? '');
    
    $db = new Database();
    
    if ($group) {
        $rows = $db->fetchAll("SELECT `key`, `value` FROM xhs_config WHERE `group` = ?", [$group]);
    } else {
        $rows = $db->fetchAll("SELECT `group`, `key`, `value` FROM xhs_config");
    }
    
    $result = [];
    foreach ($rows as $row) {
        if (isset($row['group'])) {
            $result[$row['group']][$row['key']] = $row['value'];
        } else {
            $result[$row['key']] = $row['value'];
        }
    }
    
    jsonSuccess('获取成功', $result);
}

/**
 * 保存配置
 */
function saveConfig() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $group = clean_input($input['group'] ?? '');
    $data = $input['data'] ?? [];
    
    if (empty($group)) {
        jsonError('分组不能为空');
    }
    
    // 验证分组
    $validGroups = ['price', 'chat', 'image', 'system'];
    if (!in_array($group, $validGroups)) {
        jsonError('无效的分组');
    }
    
    if (empty($data) || !is_array($data)) {
        jsonError('数据不能为空');
    }
    
    $db = new Database();
    
    foreach ($data as $key => $value) {
        // 检查是否存在
        $exists = $db->fetchOne(
            "SELECT id FROM xhs_config WHERE `group` = ? AND `key` = ?",
            [$group, $key]
        );
        
        if ($exists) {
            $db->query(
                "UPDATE xhs_config SET `value` = ? WHERE `group` = ? AND `key` = ?",
                [$value, $group, $key]
            );
        } else {
            $db->query(
                "INSERT INTO xhs_config (`group`, `key`, `value`) VALUES (?, ?, ?)",
                [$group, $key, $value]
            );
        }
    }
    
    jsonSuccess('保存成功');
}

function jsonSuccess($message, $data = []) {
    echo json_encode(['success' => true, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonError($message, $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * 获取存储统计
 */
function getStorageStats() {
    $stats = [
        'users' => [],
        'temp' => ['count' => 0, 'size' => 0],
        'generated' => ['count' => 0, 'size' => 0],
        'total' => ['count' => 0, 'size' => 0]
    ];
    
    $baseDir = __DIR__ . '/../../user/uploads/xiaohongshu/';
    
    // 统计用户目录
    $usersDir = $baseDir . 'users/';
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
            $userStats['size_formatted'] = formatBytes($userStats['size']);
            $stats['users'][$userDir] = $userStats;
            $stats['total']['count'] += $userStats['count'];
            $stats['total']['size'] += $userStats['size'];
        }
    }
    
    // 统计临时目录
    $tempDir = $baseDir . 'temp/';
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
    $stats['temp']['size_formatted'] = formatBytes($stats['temp']['size']);
    
    // 统计旧的 generated 目录
    $generatedDir = $baseDir . 'generated/';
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
    $stats['generated']['size_formatted'] = formatBytes($stats['generated']['size']);
    
    // 统计根目录下的旧文件
    $rootFiles = scandir($baseDir);
    $rootStats = ['count' => 0, 'size' => 0];
    foreach ($rootFiles as $file) {
        if ($file === '.' || $file === '..') continue;
        $filePath = $baseDir . $file;
        if (is_file($filePath)) {
            $rootStats['count']++;
            $rootStats['size'] += filesize($filePath);
        }
    }
    if ($rootStats['count'] > 0) {
        $rootStats['size_formatted'] = formatBytes($rootStats['size']);
        $stats['root'] = $rootStats;
        $stats['total']['count'] += $rootStats['count'];
        $stats['total']['size'] += $rootStats['size'];
    }
    
    $stats['total']['size_formatted'] = formatBytes($stats['total']['size']);
    
    jsonSuccess('获取成功', $stats);
}

/**
 * 执行清理
 */
function runCleanup() {
    $db = new Database();
    $baseDir = __DIR__ . '/../../user/uploads/xiaohongshu/';
    $tempDeleted = 0;
    $orphanDeleted = 0;
    $oneHourAgo = time() - 3600;
    
    // 1. 清理临时目录中超过1小时的文件
    $tempDir = $baseDir . 'temp/';
    if (is_dir($tempDir)) {
        $files = scandir($tempDir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            $filePath = $tempDir . $file;
            if (is_file($filePath) && filemtime($filePath) < $oneHourAgo) {
                if (unlink($filePath)) {
                    $tempDeleted++;
                }
            }
        }
    }
    
    // 2. 获取所有数据库中引用的图片
    $referencedImages = [];
    
    // 从 xhs_works 表获取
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
    
    // 从 xhs_tasks 表获取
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
    
    // 3. 清理用户目录中的孤立文件
    $usersDir = $baseDir . 'users/';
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
                
                if (!isset($referencedImages[$urlPath]) && filemtime($filePath) < $oneHourAgo) {
                    if (unlink($filePath)) {
                        $orphanDeleted++;
                    }
                }
            }
        }
    }
    
    // 4. 清理旧的 generated 目录中的孤立文件
    $generatedDir = $baseDir . 'generated/';
    if (is_dir($generatedDir)) {
        $files = scandir($generatedDir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            
            $filePath = $generatedDir . $file;
            if (!is_file($filePath)) continue;
            
            $urlPath = '/user/uploads/xiaohongshu/generated/' . $file;
            
            if (!isset($referencedImages[$urlPath]) && filemtime($filePath) < $oneHourAgo) {
                if (unlink($filePath)) {
                    $orphanDeleted++;
                }
            }
        }
    }
    
    // 5. 清理根目录下的旧文件（孤立的参考图等）
    $rootFiles = scandir($baseDir);
    foreach ($rootFiles as $file) {
        if ($file === '.' || $file === '..') continue;
        $filePath = $baseDir . $file;
        if (!is_file($filePath)) continue;
        
        $urlPath = '/user/uploads/xiaohongshu/' . $file;
        
        if (!isset($referencedImages[$urlPath]) && filemtime($filePath) < $oneHourAgo) {
            if (unlink($filePath)) {
                $orphanDeleted++;
            }
        }
    }
    
    jsonSuccess('清理完成', [
        'temp_deleted' => $tempDeleted,
        'orphan_deleted' => $orphanDeleted
    ]);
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
