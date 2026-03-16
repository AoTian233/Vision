<?php
/**
 * 小红书 - 自动生成 API
 * 
 * 支持的操作：
 * - start: 启动自动生成任务
 * - status: 查询自动生成状态
 * - stop: 停止自动生成
 * 
 * 自动生成逻辑：
 * 1. 创建一个自动生成主任务
 * 2. 按顺序一张一张生成图片
 * 3. 图片1的参考图 = 用户上传的参考图
 * 4. 图片N的参考图 = 图片N-1生成的图片
 * 5. 已有图片的位置跳过
 */

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../core/config.php';
require_once __DIR__ . '/../../../core/db.php';

// 检查登录
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => '请先登录']);
    exit;
}

$db = new Database();
$userId = $_SESSION['user_id'];
$action = $_GET['a'] ?? '';

// 立即关闭 session，释放锁
session_write_close();

// 获取价格配置
function getImagePrice($db) {
    $config = $db->fetchOne("SELECT `value` FROM xhs_config WHERE `group` = 'price' AND `key` = 'image_price'");
    return $config ? floatval($config['value']) : 0.5;
}

// 获取用户余额
function getUserBalance($db, $userId) {
    $user = $db->fetchOne("SELECT balance FROM users WHERE id = ?", [$userId]);
    return $user ? floatval($user['balance']) : 0;
}

// 扣除用户余额
function deductBalance($db, $userId, $amount) {
    $result = $db->query(
        "UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?",
        [$amount, $userId, $amount]
    );
    return $result && $result->rowCount() > 0;
}

switch ($action) {
    case 'start':
        // 启动自动生成
        $input = json_decode(file_get_contents('php://input'), true);
        $workId = intval($input['work_id'] ?? 0);
        
        if (empty($workId)) {
            echo json_encode(['success' => false, 'message' => '参数错误']);
            exit;
        }
        
        // 验证作品归属并获取作品信息
        $work = $db->fetchOne(
            "SELECT * FROM xhs_works WHERE id = ? AND user_id = ?",
            [$workId, $userId]
        );
        
        if (!$work) {
            echo json_encode(['success' => false, 'message' => '作品不存在']);
            exit;
        }
        
        // 检查是否已有自动生成任务在执行
        $existingAutoTask = $db->fetchOne(
            "SELECT id, status FROM xhs_auto_generate WHERE work_id = ? AND user_id = ? AND status IN ('pending', 'processing')",
            [$workId, $userId]
        );
        
        if ($existingAutoTask) {
            echo json_encode([
                'success' => true,
                'message' => '自动生成任务已存在',
                'data' => ['auto_id' => $existingAutoTask['id'], 'status' => $existingAutoTask['status']]
            ]);
            exit;
        }
        
        // 解析作品数据
        $imageCount = intval($work['image_count']);
        $existingImages = json_decode($work['images'] ?: '[]', true);
        $storyboards = json_decode($work['storyboards'] ?: '[]', true);
        $refImages = json_decode($work['ref_images'] ?: '[]', true);
        
        // 计算需要生成的图片数量
        $needGenerateCount = 0;
        for ($i = 0; $i < $imageCount; $i++) {
            if (empty($existingImages[$i]) || $existingImages[$i] === 'null') {
                $needGenerateCount++;
            }
        }
        
        if ($needGenerateCount === 0) {
            echo json_encode(['success' => false, 'message' => '所有图片已生成完成']);
            exit;
        }
        
        // 检查余额
        $imagePrice = getImagePrice($db);
        $totalCost = $imagePrice * $needGenerateCount;
        $userBalance = getUserBalance($db, $userId);
        
        if ($userBalance < $totalCost) {
            echo json_encode([
                'success' => false, 
                'message' => "余额不足，需要生成 {$needGenerateCount} 张图片，共需 {$totalCost} 元，当前余额 {$userBalance} 元"
            ]);
            exit;
        }
        
        // 创建自动生成主任务
        $autoId = $db->insert('xhs_auto_generate', [
            'user_id' => $userId,
            'work_id' => $workId,
            'total_count' => $imageCount,
            'need_generate' => $needGenerateCount,
            'completed_count' => 0,
            'failed_count' => 0,
            'current_index' => 0,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        if (!$autoId) {
            echo json_encode(['success' => false, 'message' => '创建任务失败']);
            exit;
        }
        
        echo json_encode([
            'success' => true,
            'message' => '自动生成任务已创建',
            'data' => [
                'auto_id' => $autoId,
                'status' => 'pending',
                'total_count' => $imageCount,
                'need_generate' => $needGenerateCount,
                'total_cost' => $totalCost
            ]
        ]);
        break;
        
    case 'status':
        // 查询自动生成状态
        $workId = intval($_GET['work_id'] ?? 0);
        $autoId = intval($_GET['auto_id'] ?? 0);
        
        if ($autoId) {
            $autoTask = $db->fetchOne(
                "SELECT * FROM xhs_auto_generate WHERE id = ? AND user_id = ?",
                [$autoId, $userId]
            );
        } elseif ($workId) {
            $autoTask = $db->fetchOne(
                "SELECT * FROM xhs_auto_generate WHERE work_id = ? AND user_id = ? ORDER BY id DESC LIMIT 1",
                [$workId, $userId]
            );
        } else {
            echo json_encode(['success' => false, 'message' => '参数错误']);
            exit;
        }
        
        if (!$autoTask) {
            echo json_encode(['success' => true, 'data' => null]);
            exit;
        }
        
        echo json_encode([
            'success' => true,
            'data' => [
                'auto_id' => $autoTask['id'],
                'status' => $autoTask['status'],
                'total_count' => $autoTask['total_count'],
                'need_generate' => $autoTask['need_generate'],
                'completed_count' => $autoTask['completed_count'],
                'failed_count' => $autoTask['failed_count'],
                'current_index' => $autoTask['current_index'],
                'error_message' => $autoTask['error_message']
            ]
        ]);
        break;
        
    case 'stop':
        // 停止自动生成
        $input = json_decode(file_get_contents('php://input'), true);
        $autoId = intval($input['auto_id'] ?? 0);
        
        if (empty($autoId)) {
            echo json_encode(['success' => false, 'message' => '参数错误']);
            exit;
        }
        
        $result = $db->update('xhs_auto_generate', [
            'status' => 'stopped',
            'completed_at' => date('Y-m-d H:i:s')
        ], 'id = ? AND user_id = ? AND status IN ("pending", "processing")', [$autoId, $userId]);
        
        echo json_encode([
            'success' => $result > 0,
            'message' => $result > 0 ? '已停止' : '无法停止'
        ]);
        break;
        
    case 'process':
        // 处理自动生成（由轮询触发）
        $autoId = intval($_GET['auto_id'] ?? 0);
        
        if (empty($autoId)) {
            echo json_encode(['success' => false, 'message' => '参数错误']);
            exit;
        }
        
        // 获取自动生成任务
        $autoTask = $db->fetchOne(
            "SELECT * FROM xhs_auto_generate WHERE id = ? AND user_id = ? AND status IN ('pending', 'processing')",
            [$autoId, $userId]
        );
        
        if (!$autoTask) {
            echo json_encode(['success' => false, 'message' => '任务不存在或已完成']);
            exit;
        }
        
        // 处理自动生成
        processAutoGenerate($db, $autoTask, $userId);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => '未知操作']);
}


/**
 * 处理自动生成逻辑
 */
function processAutoGenerate($db, $autoTask, $userId) {
    $autoId = $autoTask['id'];
    $workId = $autoTask['work_id'];
    $currentIndex = intval($autoTask['current_index']);
    $totalCount = intval($autoTask['total_count']);
    
    // 获取作品信息
    $work = $db->fetchOne("SELECT * FROM xhs_works WHERE id = ?", [$workId]);
    if (!$work) {
        $db->update('xhs_auto_generate', [
            'status' => 'failed',
            'error_message' => '作品不存在',
            'completed_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$autoId]);
        echo json_encode(['success' => false, 'message' => '作品不存在']);
        return;
    }
    
    $storyboards = json_decode($work['storyboards'] ?: '[]', true);
    $existingImages = json_decode($work['images'] ?: '[]', true);
    $refImages = json_decode($work['ref_images'] ?: '[]', true);
    
    // 检查是否有正在执行的图片任务
    $processingTask = $db->fetchOne(
        "SELECT id, image_index, status FROM xhs_tasks WHERE work_id = ? AND user_id = ? AND task_type = 'image' AND status = 'processing'",
        [$workId, $userId]
    );
    
    if ($processingTask) {
        // 有任务正在执行，返回当前状态
        echo json_encode([
            'success' => true,
            'message' => '有任务正在执行',
            'data' => [
                'status' => 'processing',
                'current_index' => $processingTask['image_index'],
                'processing_task_id' => $processingTask['id']
            ]
        ]);
        return;
    }
    
    // 检查当前索引的任务状态
    $currentTask = $db->fetchOne(
        "SELECT * FROM xhs_tasks WHERE work_id = ? AND task_type = 'image' AND image_index = ? ORDER BY id DESC LIMIT 1",
        [$workId, $currentIndex]
    );
    
    // 如果当前索引的任务已完成，更新计数并移到下一个
    if ($currentTask && $currentTask['status'] === 'completed') {
        // 更新已完成计数
        $db->query(
            "UPDATE xhs_auto_generate SET completed_count = completed_count + 1, current_index = ? WHERE id = ?",
            [$currentIndex + 1, $autoId]
        );
        $currentIndex++;
    } elseif ($currentTask && $currentTask['status'] === 'failed') {
        // 任务失败，更新失败计数并移到下一个
        $db->query(
            "UPDATE xhs_auto_generate SET failed_count = failed_count + 1, current_index = ? WHERE id = ?",
            [$currentIndex + 1, $autoId]
        );
        $currentIndex++;
    }
    
    // 找到下一个需要生成的图片
    $nextIndex = -1;
    for ($i = $currentIndex; $i < $totalCount; $i++) {
        // 检查是否已有图片
        if (!empty($existingImages[$i]) && $existingImages[$i] !== 'null') {
            continue;
        }
        // 检查是否有 pending 任务
        $pendingTask = $db->fetchOne(
            "SELECT id FROM xhs_tasks WHERE work_id = ? AND task_type = 'image' AND image_index = ? AND status = 'pending'",
            [$workId, $i]
        );
        if ($pendingTask) {
            $nextIndex = $i;
            break;
        }
        // 没有任务，需要创建
        $nextIndex = $i;
        break;
    }
    
    // 如果没有下一个需要生成的，检查是否全部完成
    if ($nextIndex === -1) {
        // 重新统计完成数量
        $completedCount = 0;
        $failedCount = 0;
        for ($i = 0; $i < $totalCount; $i++) {
            if (!empty($existingImages[$i]) && $existingImages[$i] !== 'null') {
                $completedCount++;
            } else {
                $lastTask = $db->fetchOne(
                    "SELECT status FROM xhs_tasks WHERE work_id = ? AND task_type = 'image' AND image_index = ? ORDER BY id DESC LIMIT 1",
                    [$workId, $i]
                );
                if ($lastTask && $lastTask['status'] === 'completed') {
                    $completedCount++;
                } elseif ($lastTask && $lastTask['status'] === 'failed') {
                    $failedCount++;
                }
            }
        }
        
        $db->update('xhs_auto_generate', [
            'status' => 'completed',
            'completed_count' => $completedCount,
            'failed_count' => $failedCount,
            'current_index' => $totalCount,
            'completed_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$autoId]);
        
        echo json_encode([
            'success' => true,
            'message' => '自动生成完成',
            'data' => [
                'status' => 'completed',
                'completed_count' => $completedCount,
                'failed_count' => $failedCount
            ]
        ]);
        return;
    }
    
    // 更新当前索引
    $db->update('xhs_auto_generate', [
        'status' => 'processing',
        'current_index' => $nextIndex,
        'started_at' => $autoTask['started_at'] ?: date('Y-m-d H:i:s')
    ], 'id = ?', [$autoId]);
    
    // 获取参考图
    $taskRefImages = [];
    if ($nextIndex === 0) {
        // 第一张图：使用用户上传的参考图
        if (!empty($refImages)) {
            $taskRefImages = [$refImages[0]];
        }
    } else {
        // 后续图片：使用上一张生成的图片
        for ($i = $nextIndex - 1; $i >= 0; $i--) {
            if (!empty($existingImages[$i]) && $existingImages[$i] !== 'null') {
                $taskRefImages = [$existingImages[$i]];
                break;
            }
        }
        // 如果没有找到，使用上传的参考图
        if (empty($taskRefImages) && !empty($refImages)) {
            $taskRefImages = [$refImages[0]];
        }
    }
    
    // 获取提示词
    $prompt = $storyboards[$nextIndex]['prompt'] ?? '';
    if (empty($prompt)) {
        // 没有提示词，跳过这张
        $db->query(
            "UPDATE xhs_auto_generate SET failed_count = failed_count + 1, current_index = ? WHERE id = ?",
            [$nextIndex + 1, $autoId]
        );
        echo json_encode([
            'success' => true,
            'message' => "图片 {$nextIndex} 没有提示词，已跳过",
            'data' => ['status' => 'processing', 'current_index' => $nextIndex + 1]
        ]);
        return;
    }
    
    // 检查余额
    $imagePrice = getImagePrice($db);
    $userBalance = getUserBalance($db, $userId);
    
    if ($userBalance < $imagePrice) {
        $db->update('xhs_auto_generate', [
            'status' => 'failed',
            'error_message' => '余额不足',
            'completed_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$autoId]);
        echo json_encode(['success' => false, 'message' => '余额不足']);
        return;
    }
    
    // 扣除余额
    if (!deductBalance($db, $userId, $imagePrice)) {
        $db->update('xhs_auto_generate', [
            'status' => 'failed',
            'error_message' => '扣费失败',
            'completed_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$autoId]);
        echo json_encode(['success' => false, 'message' => '扣费失败']);
        return;
    }
    
    // 创建图片生成任务
    $taskId = $db->insert('xhs_tasks', [
        'user_id' => $userId,
        'work_id' => $workId,
        'task_type' => 'image',
        'image_index' => $nextIndex,
        'prompt' => $prompt,
        'ref_images' => json_encode($taskRefImages),
        'ratio' => $work['image_ratio'] ?? '3:4',
        'quality' => $work['image_quality'] ?? '1k',
        'status' => 'pending',
        'created_at' => date('Y-m-d H:i:s')
    ]);
    
    if (!$taskId) {
        // 退款
        $db->query("UPDATE users SET balance = balance + ? WHERE id = ?", [$imagePrice, $userId]);
        echo json_encode(['success' => false, 'message' => '创建任务失败']);
        return;
    }
    
    echo json_encode([
        'success' => true,
        'message' => '已创建图片任务',
        'data' => [
            'status' => 'processing',
            'current_index' => $nextIndex,
            'task_id' => $taskId
        ]
    ]);
}
