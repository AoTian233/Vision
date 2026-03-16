<?php
/**
 * 任务 API
 * 支持：分镜生成任务、图片生成任务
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

// 立即关闭 session，释放锁，避免阻塞其他请求
session_write_close();

// 获取价格配置
function getPriceConfig($db) {
    $configs = $db->fetchAll("SELECT `key`, `value` FROM xhs_config WHERE `group` = 'price'");
    $prices = [];
    foreach ($configs as $cfg) {
        $prices[$cfg['key']] = floatval($cfg['value']);
    }
    return [
        'chat_price' => $prices['chat_price'] ?? 0.1,
        'image_price' => $prices['image_price'] ?? 0.5
    ];
}

// 获取用户余额
function getUserBalance($db, $userId) {
    $user = $db->fetchOne("SELECT balance FROM users WHERE id = ?", [$userId]);
    return $user ? floatval($user['balance']) : 0;
}

// 扣除用户余额
function deductBalance($db, $userId, $amount, $reason = '') {
    $result = $db->query(
        "UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?",
        [$amount, $userId, $amount]
    );
    return $result && $result->rowCount() > 0;
}

switch ($action) {
    case 'create_storyboard':
        // 创建分镜生成任务
        $input = json_decode(file_get_contents('php://input'), true);
        $workId = intval($input['work_id'] ?? 0);
        $regenerate = !empty($input['regenerate']); // 是否重新生成
        
        if (empty($workId)) {
            echo json_encode(['success' => false, 'message' => '参数错误']);
            exit;
        }
        
        // 验证作品归属
        $work = $db->fetchOne(
            "SELECT * FROM xhs_works WHERE id = ? AND user_id = ?",
            [$workId, $userId]
        );
        
        if (!$work) {
            echo json_encode(['success' => false, 'message' => '作品不存在']);
            exit;
        }
        
        // 检查余额
        $prices = getPriceConfig($db);
        $chatPrice = $prices['chat_price'];
        $userBalance = getUserBalance($db, $userId);
        
        if ($userBalance < $chatPrice) {
            echo json_encode(['success' => false, 'message' => '余额不足，请先充值。需要 ' . $chatPrice . ' 元，当前余额 ' . $userBalance . ' 元']);
            exit;
        }
        
        // 先清理超时的旧任务（超过6分钟还在 processing 的任务）
        $db->query(
            "UPDATE xhs_tasks SET status = 'failed', error_message = '任务超时', completed_at = NOW() 
             WHERE work_id = ? AND task_type = 'storyboard' 
             AND status = 'processing' 
             AND started_at IS NOT NULL 
             AND started_at < DATE_SUB(NOW(), INTERVAL 6 MINUTE)",
            [$workId]
        );
        
        // 检查是否已有相同任务在执行
        $existingTask = $db->fetchOne(
            "SELECT id, status FROM xhs_tasks WHERE work_id = ? AND task_type = 'storyboard' AND status IN ('pending', 'processing')",
            [$workId]
        );
        
        if ($existingTask) {
            // 如果不是重新生成，且作品已有分镜数据，直接返回
            if (!$regenerate) {
                $storyboards = json_decode($work['storyboards'] ?: '[]', true);
                if (!empty($storyboards) && $work['step'] >= 2) {
                    // 分镜已存在，更新任务状态为完成
                    $db->update('xhs_tasks', [
                        'status' => 'completed',
                        'completed_at' => date('Y-m-d H:i:s')
                    ], 'id = ?', [$existingTask['id']]);
                    
                    echo json_encode([
                        'success' => true,
                        'message' => '分镜已生成',
                        'data' => [
                            'task_id' => $existingTask['id'],
                            'status' => 'completed'
                        ]
                    ]);
                    exit;
                }
            }
            
            // 如果是重新生成，取消旧的 pending 任务
            if ($regenerate && $existingTask['status'] === 'pending') {
                $db->update('xhs_tasks', [
                    'status' => 'failed',
                    'error_message' => '用户重新生成',
                    'completed_at' => date('Y-m-d H:i:s')
                ], 'id = ?', [$existingTask['id']]);
            } else if ($existingTask['status'] === 'processing') {
                // 有任务正在执行，不能重复创建
                echo json_encode([
                    'success' => true,
                    'message' => '任务正在执行中',
                    'data' => ['task_id' => $existingTask['id'], 'status' => $existingTask['status']]
                ]);
                exit;
            } else if (!$regenerate) {
                echo json_encode([
                    'success' => true,
                    'message' => '任务已存在',
                    'data' => ['task_id' => $existingTask['id'], 'status' => $existingTask['status']]
                ]);
                exit;
            }
        }
        
        // 扣除余额
        if (!deductBalance($db, $userId, $chatPrice, '分镜生成')) {
            echo json_encode(['success' => false, 'message' => '扣费失败，请重试']);
            exit;
        }
        
        // 创建任务
        $taskId = $db->insert('xhs_tasks', [
            'user_id' => $userId,
            'work_id' => $workId,
            'task_type' => 'storyboard',
            'ratio' => $work['image_ratio'] ?? '3:4',
            'quality' => $work['image_quality'] ?? '1k',
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        if ($taskId) {
            // 不立即执行，让前端轮询时触发
            echo json_encode([
                'success' => true,
                'message' => '任务已创建',
                'data' => [
                    'task_id' => $taskId,
                    'status' => 'pending',
                    'error_message' => null
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => '创建任务失败']);
        }
        break;
    case 'create':
        // 创建图片生成任务
        $input = json_decode(file_get_contents('php://input'), true);
        $workId = intval($input['work_id'] ?? 0);
        $index = intval($input['index'] ?? 0);
        $prompt = trim($input['prompt'] ?? '');
        $refImages = $input['ref_images'] ?? [];
        $ratio = $input['ratio'] ?? '3:4';
        $quality = $input['quality'] ?? '1k';
        
        if (empty($workId) || empty($prompt)) {
            echo json_encode(['success' => false, 'message' => '参数错误']);
            exit;
        }
        
        // 验证作品归属
        $work = $db->fetchOne(
            "SELECT id, images FROM xhs_works WHERE id = ? AND user_id = ?",
            [$workId, $userId]
        );
        
        if (!$work) {
            echo json_encode(['success' => false, 'message' => '作品不存在']);
            exit;
        }
        
        // 先清理超时的旧任务（超过6分钟还在 processing 的任务）
        $db->query(
            "UPDATE xhs_tasks SET status = 'failed', error_message = '任务超时', completed_at = NOW() 
             WHERE work_id = ? AND task_type = 'image' AND image_index = ? 
             AND status = 'processing' 
             AND started_at IS NOT NULL 
             AND started_at < DATE_SUB(NOW(), INTERVAL 6 MINUTE)",
            [$workId, $index]
        );
        
        // 检查是否已有相同任务在执行（只检查 processing 状态）
        $processingTask = $db->fetchOne(
            "SELECT id, status FROM xhs_tasks WHERE work_id = ? AND task_type = 'image' AND image_index = ? AND status = 'processing'",
            [$workId, $index]
        );
        
        if ($processingTask) {
            // 有任务正在执行，不能重复创建
            echo json_encode([
                'success' => true,
                'message' => '任务正在执行中',
                'data' => ['task_id' => $processingTask['id'], 'status' => 'processing']
            ]);
            exit;
        }
        
        // 取消该位置所有 pending 状态的旧任务（用户重新生成）
        $db->query(
            "UPDATE xhs_tasks SET status = 'failed', error_message = '用户重新生成', completed_at = NOW() 
             WHERE work_id = ? AND task_type = 'image' AND image_index = ? AND status = 'pending'",
            [$workId, $index]
        );
        
        // 检查余额
        $prices = getPriceConfig($db);
        $imagePrice = $prices['image_price'];
        $userBalance = getUserBalance($db, $userId);
        
        if ($userBalance < $imagePrice) {
            echo json_encode(['success' => false, 'message' => '余额不足，请先充值。需要 ' . $imagePrice . ' 元，当前余额 ' . $userBalance . ' 元']);
            exit;
        }
        
        // 扣除余额（每次生成都扣费，包括重绘）
        if (!deductBalance($db, $userId, $imagePrice, '图片生成')) {
            echo json_encode(['success' => false, 'message' => '扣费失败，请重试']);
            exit;
        }
        
        // 创建任务
        $taskId = $db->insert('xhs_tasks', [
            'user_id' => $userId,
            'work_id' => $workId,
            'task_type' => 'image',
            'image_index' => $index,
            'prompt' => $prompt,
            'ref_images' => json_encode($refImages),
            'ratio' => $ratio,
            'quality' => $quality,
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        if ($taskId) {
            // 记录调试信息
            $debugInfo = [
                'task_id' => $taskId,
                'work_id' => $workId,
                'index' => $index,
                'prompt_length' => mb_strlen($prompt),
                'prompt_preview' => mb_substr($prompt, 0, 100) . '...',
                'ref_images_count' => count($refImages),
                'ref_images' => $refImages,
                'ratio' => $ratio,
                'quality' => $quality,
                '__DIR__' => __DIR__
            ];
            
            // 不立即执行任务，让前端轮询时触发执行
            // 这样创建请求可以快速返回，避免超时
            
            echo json_encode([
                'success' => true,
                'message' => '任务已创建',
                'data' => [
                    'task_id' => $taskId,
                    'status' => 'pending',
                    'result_image' => null,
                    'error_message' => null
                ],
                'debug' => $debugInfo
            ]);
        } else {
            // 扣费后创建任务失败，需要退款
            $db->query("UPDATE users SET balance = balance + ? WHERE id = ?", [$imagePrice, $userId]);
            echo json_encode(['success' => false, 'message' => '创建任务失败']);
        }
        break;
        
    case 'status':
        // 查询任务状态
        $taskId = intval($_GET['task_id'] ?? 0);
        $workId = intval($_GET['work_id'] ?? 0);
        $taskType = $_GET['type'] ?? '';
        $execute = ($_GET['execute'] ?? '1') !== '0'; // 默认触发执行，传 execute=0 则只查询
        
        // 先清理该用户超时的任务（超过6分钟还在 processing 的任务）
        $db->query(
            "UPDATE xhs_tasks SET status = 'failed', error_message = '任务超时', completed_at = NOW() 
             WHERE user_id = ? AND status = 'processing' 
             AND started_at IS NOT NULL 
             AND started_at < DATE_SUB(NOW(), INTERVAL 6 MINUTE)",
            [$userId]
        );
        
        if ($taskId) {
            $task = $db->fetchOne(
                "SELECT * FROM xhs_tasks WHERE id = ? AND user_id = ?",
                [$taskId, $userId]
            );
            
            if ($task) {
                // 如果任务是 pending 状态且允许执行，尝试原子性地获取并执行它
                if ($task['status'] === 'pending' && $execute) {
                    // 使用原子操作尝试获取任务锁
                    $acquiredTask = tryAcquireTask($db, $userId, $taskId);
                    
                    if ($acquiredTask) {
                        // 成功获取任务锁，执行任务
                        if ($acquiredTask['task_type'] === 'image') {
                            executeImageTask($db, $acquiredTask['id']);
                        } elseif ($acquiredTask['task_type'] === 'storyboard') {
                            executeStoryboardTask($db, $acquiredTask['id']);
                        }
                        // 重新获取任务状态
                        $task = $db->fetchOne("SELECT * FROM xhs_tasks WHERE id = ?", [$taskId]);
                    }
                    // 如果获取失败（有其他任务在执行），保持 pending 状态，等下次轮询再检查
                }
                
                echo json_encode([
                    'success' => true,
                    'data' => [
                        'task_id' => $task['id'],
                        'task_type' => $task['task_type'],
                        'status' => $task['status'],
                        'result_image' => $task['result_image'],
                        'result_data' => $task['result_data'] ? json_decode($task['result_data'], true) : null,
                        'error_message' => $task['error_message'],
                        'image_index' => $task['image_index']
                    ]
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => '任务不存在']);
            }
        } elseif ($workId) {
            // 查询作品的任务（只查询 pending 和 processing 状态的任务）
            $sql = "SELECT id, task_type, image_index, status, result_image, result_data, error_message 
                    FROM xhs_tasks 
                    WHERE work_id = ? AND user_id = ? AND status IN ('pending', 'processing')";
            $params = [$workId, $userId];
            
            if ($taskType) {
                $sql .= " AND task_type = ?";
                $params[] = $taskType;
            }
            
            $sql .= " ORDER BY created_at DESC";
            $tasks = $db->fetchAll($sql, $params);
            
            echo json_encode(['success' => true, 'data' => $tasks]);
        } else {
            echo json_encode(['success' => false, 'message' => '参数错误']);
        }
        break;
        
    case 'cancel':
        // 取消任务
        $taskId = intval($_GET['task_id'] ?? 0);
        
        $result = $db->update('xhs_tasks', 
            ['status' => 'failed', 'error_message' => '用户取消'],
            'id = ? AND user_id = ? AND status = "pending"',
            [$taskId, $userId]
        );
        
        echo json_encode(['success' => $result > 0, 'message' => $result > 0 ? '已取消' : '无法取消']);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => '未知操作']);
}

/**
 * 原子性地尝试获取并锁定一个待执行的任务
 * 使用单条 UPDATE 语句确保只有一个请求能成功获取任务
 * 
 * @param Database $db 数据库实例
 * @param int $userId 用户ID
 * @param int $taskId 指定的任务ID（可选，为0时自动选择最早的pending任务）
 * @return array|null 成功获取的任务信息，或null
 */
function tryAcquireTask($db, $userId, $taskId = 0) {
    // 首先检查该用户是否已有正在执行的任务
    $runningTask = $db->fetchOne(
        "SELECT id FROM xhs_tasks WHERE user_id = ? AND status = 'processing' LIMIT 1",
        [$userId]
    );
    
    if ($runningTask) {
        // 已有任务在执行，不能再获取新任务
        return null;
    }
    
    // 使用原子操作：只有当没有其他 processing 任务时才更新
    // 这里利用 MySQL 的行锁机制，确保只有一个请求能成功
    if ($taskId > 0) {
        // 指定任务ID的情况
        $result = $db->query(
            "UPDATE xhs_tasks 
             SET status = 'processing', started_at = NOW() 
             WHERE id = ? 
               AND user_id = ? 
               AND status = 'pending'
               AND NOT EXISTS (
                   SELECT 1 FROM (SELECT id FROM xhs_tasks WHERE user_id = ? AND status = 'processing' LIMIT 1) AS t
               )",
            [$taskId, $userId, $userId]
        );
    } else {
        // 自动选择最早的 pending 任务（按创建时间排序）
        $pendingTask = $db->fetchOne(
            "SELECT id FROM xhs_tasks WHERE user_id = ? AND status = 'pending' ORDER BY created_at ASC LIMIT 1",
            [$userId]
        );
        
        if (!$pendingTask) {
            return null;
        }
        
        $taskId = $pendingTask['id'];
        $result = $db->query(
            "UPDATE xhs_tasks 
             SET status = 'processing', started_at = NOW() 
             WHERE id = ? 
               AND status = 'pending'
               AND NOT EXISTS (
                   SELECT 1 FROM (SELECT id FROM xhs_tasks WHERE user_id = ? AND status = 'processing' LIMIT 1) AS t
               )",
            [$taskId, $userId]
        );
    }
    
    // 检查是否成功更新（rowCount > 0 表示成功获取到任务）
    if ($result && $result->rowCount() > 0) {
        // 成功获取任务，返回任务信息
        return $db->fetchOne("SELECT * FROM xhs_tasks WHERE id = ?", [$taskId]);
    }
    
    return null;
}

/**
 * 执行分镜生成任务
 */
function executeStoryboardTask($db, $taskId) {
    // 任务已经在 tryAcquireTask 中被标记为 processing，直接获取
    $task = $db->fetchOne("SELECT * FROM xhs_tasks WHERE id = ? AND status = 'processing'", [$taskId]);
    if (!$task) return;
    
    try {
        $workId = $task['work_id'];
        
        // 获取作品信息
        $work = $db->fetchOne("SELECT * FROM xhs_works WHERE id = ?", [$workId]);
        if (!$work) {
            throw new Exception('作品不存在');
        }
        
        // 获取 AI 配置
        $chatConfig = [];
        $configs = $db->fetchAll("SELECT `key`, `value` FROM xhs_config WHERE `group` = 'chat'");
        foreach ($configs as $cfg) {
            $chatConfig[$cfg['key']] = $cfg['value'];
        }
        
        if (empty($chatConfig['api_key']) || empty($chatConfig['api_url'])) {
            throw new Exception('AI服务未配置');
        }
        
        $apiUrl = $chatConfig['api_url'];
        $apiKey = $chatConfig['api_key'];
        $model = $chatConfig['model'] ?? 'gpt-3.5-turbo';
        
        $imageCount = intval($work['image_count']);
        $imageRatio = $work['image_ratio'];
        $imageQuality = $work['image_quality'];
        $description = $work['description'];
        $refImages = json_decode($work['ref_images'] ?: '[]', true);
        $refImageCount = count($refImages);
        
        // 构建提示词
        $systemPrompt = <<<PROMPT
你是一位专业的小红书内容创作专家和产品摄影视觉营销专家。

**任务**：根据用户需求，设计小红书创作方案，包括标题、正文、话题和 {$imageCount} 张图片的分镜脚本。

**输出格式**（严格JSON）：
{
  "title": "小红书标题（15字以内）",
  "content": "正文内容（300-500字，含emoji）",
  "topics": ["话题1", "话题2", "话题3", "话题4", "话题5"],
  "storyboards": [
    {
      "scene_number": 1,
      "scene_name": "场景名称",
      "scene_description": "场景描述（80-100字）",
      "composition": "构图建议",
      "atmosphere": "氛围描述",
      "prompt": "中文生图提示词（150-200字，详细描述画面、人物、场景、构图、光线、风格）"
    }
  ],
  "style_guide": {
    "color_palette": ["色调1", "色调2"],
    "photography_style": "摄影风格",
    "lighting": "光线建议",
    "mood": "整体情绪"
  }
}

**要求**：
1. 分镜数量：{$imageCount} 个
2. 图片比例：{$imageRatio}
3. prompt必须是中文，包含：主体、场景、构图、光线、风格、画面比例

**prompt示例**：
"年轻女生在咖啡厅靠窗位置，手持粉色手机壳手机自拍，手机壳有毛绒装饰，穿白色针织衫，背景模糊咖啡厅环境，自然光柔和温暖，色调偏暖黄，生活化摄影，3:4竖版，高清细腻"
PROMPT;

        $userPrompt = "**创作需求**：{$description}\n**图片数量**：{$imageCount}张\n**图片比例**：{$imageRatio}";
        
        if ($refImageCount > 0) {
            $userPrompt .= "\n**参考图**：已上传 {$refImageCount} 张参考图，请参考其风格。";
        }
        
        // 构建消息
        $messages = [['role' => 'system', 'content' => $systemPrompt]];
        
        if ($refImageCount > 0) {
            $userContent = [['type' => 'text', 'text' => $userPrompt]];
            
            foreach ($refImages as $imageUrl) {
                $imagePath = __DIR__ . '/../../..' . $imageUrl;
                if (file_exists($imagePath)) {
                    $imageData = file_get_contents($imagePath);
                    $base64Image = base64_encode($imageData);
                    $mimeType = mime_content_type($imagePath) ?: 'image/jpeg';
                    
                    $userContent[] = [
                        'type' => 'image_url',
                        'image_url' => ['url' => 'data:' . $mimeType . ';base64,' . $base64Image]
                    ];
                }
            }
            
            $messages[] = ['role' => 'user', 'content' => $userContent];
        } else {
            $messages[] = ['role' => 'user', 'content' => $userPrompt];
        }
        
        $requestData = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => 0.7,
            'max_tokens' => 4000
        ];
        
        $ch = curl_init($apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey
            ],
            CURLOPT_POSTFIELDS => json_encode($requestData),
            CURLOPT_TIMEOUT => 120,
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            throw new Exception('AI连接失败：' . $curlError);
        }
        
        if ($httpCode !== 200) {
            $errorData = json_decode($response, true);
            throw new Exception('AI错误(' . $httpCode . ')：' . ($errorData['error']['message'] ?? '未知'));
        }
        
        $result = json_decode($response, true);
        $aiContent = $result['choices'][0]['message']['content'] ?? null;
        
        if (!$aiContent) {
            throw new Exception('AI返回格式错误');
        }
        
        // 解析 JSON
        $aiContent = preg_replace('/```json\s*/', '', $aiContent);
        $aiContent = preg_replace('/```\s*/', '', $aiContent);
        $aiContent = trim($aiContent);
        
        $planData = json_decode($aiContent, true);
        
        if (!$planData || !isset($planData['title'])) {
            throw new Exception('AI生成内容格式有误');
        }
        
        // 更新作品
        $db->update('xhs_works', [
            'title' => mb_substr($planData['title'] ?? '', 0, 20),
            'content' => mb_substr($planData['content'] ?? '', 0, 1000),
            'topics' => json_encode($planData['topics'] ?? []),
            'storyboards' => json_encode($planData['storyboards'] ?? []),
            'step' => 2,
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$workId]);
        
        // 更新任务状态
        $db->update('xhs_tasks', [
            'status' => 'completed',
            'result_data' => json_encode($planData),
            'completed_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$taskId]);
        
    } catch (Exception $e) {
        $db->update('xhs_tasks', [
            'status' => 'failed',
            'error_message' => $e->getMessage(),
            'completed_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$taskId]);
    }
}

/**
 * 执行图片生成任务
 */
function executeImageTask($db, $taskId) {
    // 任务已经在 tryAcquireTask 中被标记为 processing，直接获取
    $task = $db->fetchOne("SELECT * FROM xhs_tasks WHERE id = ? AND status = 'processing'", [$taskId]);
    if (!$task) return;
    
    try {
        // 获取图片生成配置
        $imageConfig = [];
        $configs = $db->fetchAll("SELECT `key`, `value` FROM xhs_config WHERE `group` = 'image'");
        foreach ($configs as $cfg) {
            $imageConfig[$cfg['key']] = $cfg['value'];
        }
        
        if (empty($imageConfig['api_key']) || empty($imageConfig['api_url'])) {
            throw new Exception('图片生成服务未配置');
        }
        
        $apiUrl = $imageConfig['api_url'];
        $apiKey = $imageConfig['api_key'];
        $model = $imageConfig['model'] ?? 'gemini-3-pro-imagen';
        
        $prompt = $task['prompt'];
        $refImages = json_decode($task['ref_images'] ?: '[]', true);
        $ratio = $task['ratio'];
        $quality = $task['quality'];
        
        // 尺寸描述
        $sizeDesc = '';
        switch ($ratio) {
            case '1:1': $sizeDesc = '正方形 1:1 比例'; break;
            case '3:4': $sizeDesc = '竖版 3:4 比例'; break;
            case '4:3': $sizeDesc = '横版 4:3 比例'; break;
            case '9:16': $sizeDesc = '竖版 9:16 比例'; break;
            default: $sizeDesc = '3:4 比例';
        }
        $qualityDesc = ($quality === '2k') ? '高清 2K' : '标准 1K';
        
        $messageContent = [];
        $fullPrompt = "请生成一张图片。\n【图片要求】比例：{$sizeDesc}，质量：{$qualityDesc}\n【图片描述】{$prompt}";
        $messageContent[] = ['type' => 'text', 'text' => $fullPrompt];
        
        // 添加参考图 - 调试信息（不存储 base64）
        $refImagesDebug = [];
        
        // 添加参考图
        if (!empty($refImages)) {
            foreach ($refImages as $refImg) {
                $debugItem = ['original' => $refImg, 'type' => '', 'exists' => false, 'added' => false];
                
                if (strpos($refImg, 'data:image') === 0) {
                    // 已经是 base64 格式
                    $debugItem['type'] = 'base64';
                    $debugItem['exists'] = true;
                    $debugItem['added'] = true;
                    $messageContent[] = ['type' => 'image_url', 'image_url' => ['url' => $refImg]];
                } elseif (strpos($refImg, '/user/') === 0) {
                    // /user/ 开头的路径，需要去掉 /user 前缀
                    $debugItem['type'] = 'local_user_path';
                    $relativePath = substr($refImg, 5); // 去掉 /user 变成 /uploads/...
                    $localPath = __DIR__ . '/../..' . $relativePath;
                    $debugItem['local_path'] = $localPath;
                    $debugItem['exists'] = file_exists($localPath);
                    
                    if (file_exists($localPath)) {
                        $imgData = file_get_contents($localPath);
                        $mimeType = mime_content_type($localPath) ?: 'image/png';
                        $imgBase64 = 'data:' . $mimeType . ';base64,' . base64_encode($imgData);
                        $debugItem['added'] = true;
                        $debugItem['base64_length'] = strlen($imgBase64);
                        $messageContent[] = ['type' => 'image_url', 'image_url' => ['url' => $imgBase64]];
                    }
                } elseif (strpos($refImg, '/') === 0) {
                    // 其他 / 开头的路径
                    $debugItem['type'] = 'local_path';
                    $localPath = __DIR__ . '/../..' . $refImg;
                    $debugItem['local_path'] = $localPath;
                    $debugItem['exists'] = file_exists($localPath);
                    
                    if (file_exists($localPath)) {
                        $imgData = file_get_contents($localPath);
                        $mimeType = mime_content_type($localPath) ?: 'image/png';
                        $imgBase64 = 'data:' . $mimeType . ';base64,' . base64_encode($imgData);
                        $debugItem['added'] = true;
                        $debugItem['base64_length'] = strlen($imgBase64);
                        $messageContent[] = ['type' => 'image_url', 'image_url' => ['url' => $imgBase64]];
                    }
                } else {
                    // 远程 URL
                    $debugItem['type'] = 'remote_url';
                    $debugItem['exists'] = true;
                    $debugItem['added'] = true;
                    $messageContent[] = ['type' => 'image_url', 'image_url' => ['url' => $refImg]];
                }
                
                $refImagesDebug[] = $debugItem;
            }
        }
        
        // 临时存储调试信息（用于返回给前端，不存数据库）
        $GLOBALS['ref_images_debug'] = $refImagesDebug;
        $GLOBALS['message_content_count'] = count($messageContent);
        
        $requestData = [
            'model' => $model,
            'messages' => [['role' => 'user', 'content' => $messageContent]],
            'stream' => false,
            'temperature' => 0.7,
            'max_tokens' => 4096
        ];
        
        $ch = curl_init($apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey
            ],
            CURLOPT_POSTFIELDS => json_encode($requestData),
            CURLOPT_TIMEOUT => 300,
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            throw new Exception('连接失败：' . $curlError);
        }
        
        if ($httpCode !== 200) {
            $errorData = json_decode($response, true);
            throw new Exception('API错误(' . $httpCode . ')：' . ($errorData['error']['message'] ?? '未知'));
        }
        
        $result = json_decode($response, true);
        
        // 提取图片
        $imageUrl = null;
        $imageBase64 = null;
        
        if (isset($result['choices'][0]['message']['content'])) {
            $content = $result['choices'][0]['message']['content'];
            $content = preg_replace('/<think>.*?<\/think>/s', '', $content);
            if (preg_match('/!\[.*?\]\((https?:\/\/[^\)]+)\)/', $content, $matches)) {
                $imageUrl = $matches[1];
            } elseif (preg_match('/(https?:\/\/[^\s\)]+\.(jpg|jpeg|png|gif|webp))/i', $content, $matches)) {
                $imageUrl = $matches[1];
            }
        }
        
        if (!$imageUrl && isset($result['data'][0]['url'])) {
            $imageUrl = $result['data'][0]['url'];
        }
        
        if (!$imageUrl && isset($result['data'][0]['b64_json'])) {
            $imageBase64 = $result['data'][0]['b64_json'];
            if (strpos($imageBase64, 'data:image') === 0) {
                $parts = explode(',', $imageBase64, 2);
                $imageBase64 = $parts[1] ?? $imageBase64;
            }
        }
        
        if (!$imageUrl && !$imageBase64) {
            throw new Exception('未能获取生成的图片');
        }
        
        // 引入图片清理模块
        require_once __DIR__ . '/image_cleanup.php';
        
        // 获取用户ID
        $userId = $task['user_id'];
        
        // 使用用户专属目录存储图片
        $uploadDir = getUserImageDir($userId);
        $urlPrefix = getUserImageUrlPrefix($userId);
        
        $filename = 'gen_' . $task['work_id'] . '_' . $task['image_index'] . '_' . time() . '.jpg';
        $localPath = $uploadDir . $filename;
        $localUrl = $urlPrefix . $filename;
        
        if ($imageBase64) {
            file_put_contents($localPath, base64_decode($imageBase64));
        } elseif ($imageUrl) {
            $ch = curl_init($imageUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 60,
                CURLOPT_SSL_VERIFYPEER => false
            ]);
            $imageContent = curl_exec($ch);
            curl_close($ch);
            
            if ($imageContent) {
                file_put_contents($localPath, $imageContent);
            } else {
                $localUrl = $imageUrl;
            }
        }
        
        // 更新作品的 images 字段
        $work = $db->fetchOne("SELECT images FROM xhs_works WHERE id = ?", [$task['work_id']]);
        $images = json_decode($work['images'] ?: '[]', true);
        while (count($images) <= $task['image_index']) {
            $images[] = null;
        }
        
        // 如果该位置已有图片（重绘情况），将旧图片移动到临时文件夹
        $oldImage = $images[$task['image_index']] ?? null;
        if ($oldImage && $oldImage !== 'null' && $oldImage !== $localUrl) {
            moveToTemp($oldImage);
        }
        
        $images[$task['image_index']] = $localUrl;
        
        $db->update('xhs_works', [
            'images' => json_encode($images),
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$task['work_id']]);
        
        // 更新任务状态
        $db->update('xhs_tasks', [
            'status' => 'completed',
            'result_image' => $localUrl,
            'completed_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$taskId]);
        
    } catch (Exception $e) {
        $db->update('xhs_tasks', [
            'status' => 'failed',
            'error_message' => $e->getMessage(),
            'completed_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$taskId]);
    }
}
