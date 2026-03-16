<?php
/**
 * 小红书 AI 生成图片 API
 * 支持 Nano Banana Pro (gemini-3-pro-imagen) 和其他图片生成 API
 */

set_error_handler(function($errno, $errstr, $errfile, $errline) {
    echo json_encode(['success' => false, 'message' => 'PHP错误: ' . $errstr]);
    exit;
});

set_exception_handler(function($e) {
    echo json_encode(['success' => false, 'message' => '异常: ' . $e->getMessage()]);
    exit;
});

ob_start();
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => '致命错误: ' . $error['message']]);
    }
    ob_end_flush();
});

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

// 获取请求数据
$input = json_decode(file_get_contents('php://input'), true);
$workId = intval($input['work_id'] ?? 0);
$index = intval($input['index'] ?? 0);
$prompt = trim($input['prompt'] ?? '');
$refImages = $input['ref_images'] ?? [];
$ratio = $input['ratio'] ?? '3:4';
$quality = $input['quality'] ?? '1k';

if (empty($workId)) {
    echo json_encode(['success' => false, 'message' => '参数错误：缺少作品ID']);
    exit;
}

if (empty($prompt)) {
    echo json_encode(['success' => false, 'message' => '参数错误：缺少生成提示词']);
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

// 获取图片生成 AI 配置
$imageConfig = [];
$configs = $db->fetchAll("SELECT `key`, `value` FROM xhs_config WHERE `group` = 'image'");
if ($configs) {
    foreach ($configs as $cfg) {
        $imageConfig[$cfg['key']] = $cfg['value'];
    }
}

if (empty($imageConfig['api_key'])) {
    echo json_encode(['success' => false, 'message' => '图片生成服务未配置：缺少API密钥']);
    exit;
}

if (empty($imageConfig['api_url'])) {
    echo json_encode(['success' => false, 'message' => '图片生成服务未配置：缺少API地址']);
    exit;
}

$apiUrl = $imageConfig['api_url'];
$apiKey = $imageConfig['api_key'];
$model = $imageConfig['model'] ?? 'gemini-3-pro-imagen';

// 检测是否是 Nano Banana Pro / Gemini 图片生成模型（使用 chat/completions 端点）
$isGeminiImagen = (strpos($model, 'gemini') !== false && strpos($model, 'imagen') !== false);
$isChatEndpoint = (strpos($apiUrl, '/chat/completions') !== false);

// 计算图片尺寸描述
$sizeDesc = '';
switch ($ratio) {
    case '1:1': $sizeDesc = '正方形 1:1 比例'; break;
    case '3:4': $sizeDesc = '竖版 3:4 比例（适合小红书）'; break;
    case '4:3': $sizeDesc = '横版 4:3 比例'; break;
    case '9:16': $sizeDesc = '竖版 9:16 比例（手机全屏）'; break;
    default: $sizeDesc = '3:4 比例';
}

$qualityDesc = ($quality === '2k') ? '高清 2K 分辨率' : '标准 1K 分辨率';

if ($isGeminiImagen || $isChatEndpoint) {
    // ========== Nano Banana Pro / Gemini Imagen 模式 ==========
    // 使用 chat/completions 端点，返回图片 URL 或 base64
    
    // 构建消息内容
    $messageContent = [];
    
    // 添加提示词，包含尺寸和质量要求
    $fullPrompt = "请生成一张图片。\n\n";
    $fullPrompt .= "【图片要求】\n";
    $fullPrompt .= "- 比例：{$sizeDesc}\n";
    $fullPrompt .= "- 质量：{$qualityDesc}\n\n";
    $fullPrompt .= "【图片描述】\n{$prompt}";
    
    $messageContent[] = [
        'type' => 'text',
        'text' => $fullPrompt
    ];
    
    // 添加参考图（如果有）
    if (!empty($refImages)) {
        foreach ($refImages as $refImg) {
            // 如果是本地路径，转换为 base64
            if (strpos($refImg, 'data:image') === 0) {
                // 已经是 base64 格式
                $messageContent[] = [
                    'type' => 'image_url',
                    'image_url' => ['url' => $refImg]
                ];
            } elseif (strpos($refImg, '/') === 0) {
                // 本地路径，读取并转换为 base64
                $localPath = __DIR__ . '/../..' . $refImg;
                if (file_exists($localPath)) {
                    $imgData = file_get_contents($localPath);
                    $imgBase64 = 'data:image/jpeg;base64,' . base64_encode($imgData);
                    $messageContent[] = [
                        'type' => 'image_url',
                        'image_url' => ['url' => $imgBase64]
                    ];
                }
            } else {
                // 远程 URL
                $messageContent[] = [
                    'type' => 'image_url',
                    'image_url' => ['url' => $refImg]
                ];
            }
        }
    }
    
    $requestData = [
        'model' => $model,
        'messages' => [
            [
                'role' => 'user',
                'content' => $messageContent
            ]
        ],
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
        echo json_encode([
            'success' => false, 
            'message' => '图片生成服务连接失败：' . $curlError,
            'debug' => ['api_url' => $apiUrl, 'model' => $model]
        ]);
        exit;
    }
    
    if ($httpCode !== 200) {
        $errorData = json_decode($response, true);
        $errorMsg = $errorData['error']['message'] ?? ($errorData['message'] ?? '未知错误');
        echo json_encode([
            'success' => false, 
            'message' => '图片生成失败(' . $httpCode . ')：' . $errorMsg,
            'debug' => [
                'api_url' => $apiUrl,
                'model' => $model,
                'response' => $response ? substr($response, 0, 500) : '(空响应)'
            ]
        ]);
        exit;
    }
    
    $result = json_decode($response, true);
    
    // 提取图片
    $imageUrl = null;
    $imageBase64 = null;
    
    // 格式1: choices[0].message.content 中包含 Markdown 图片链接
    if (isset($result['choices'][0]['message']['content'])) {
        $content = $result['choices'][0]['message']['content'];
        
        // 移除 <think>...</think> 标签
        $content = preg_replace('/<think>.*?<\/think>/s', '', $content);
        
        // 提取 Markdown 图片链接: ![image](url) 或 ![](url)
        if (preg_match('/!\[.*?\]\((https?:\/\/[^\)]+)\)/', $content, $matches)) {
            $imageUrl = $matches[1];
        }
        // 也尝试提取纯 URL
        elseif (preg_match('/(https?:\/\/[^\s\)]+\.(jpg|jpeg|png|gif|webp))/i', $content, $matches)) {
            $imageUrl = $matches[1];
        }
    }
    
    // 格式2: data[0].url (某些 API 的格式)
    if (!$imageUrl && isset($result['data'][0]['url'])) {
        $imageUrl = $result['data'][0]['url'];
    }
    
    // 格式3: data[0].b64_json (Base64 格式)
    if (!$imageUrl && !$imageBase64 && isset($result['data'][0]['b64_json'])) {
        $imageBase64 = $result['data'][0]['b64_json'];
        // 如果 b64_json 已经包含 data:image 前缀，提取纯 base64
        if (strpos($imageBase64, 'data:image') === 0) {
            $parts = explode(',', $imageBase64, 2);
            $imageBase64 = $parts[1] ?? $imageBase64;
        }
    }
    
    if (!$imageUrl && !$imageBase64) {
        echo json_encode([
            'success' => false, 
            'message' => '图片生成返回格式错误：未找到图片',
            'debug' => [
                'api_url' => $apiUrl,
                'model' => $model,
                'response' => substr($response, 0, 1000)
            ]
        ]);
        exit;
    }
    
} else {
    // ========== 标准 images/generations 端点模式 ==========
    
    // 如果配置的是 chat 端点，尝试转换为 images 端点
    if (strpos($apiUrl, '/chat/completions') !== false) {
        $apiUrl = str_replace('/chat/completions', '/images/generations', $apiUrl);
    }
    
    // 计算图片尺寸
    $sizes = [
        '1:1' => ['1k' => '1024x1024', '2k' => '2048x2048'],
        '3:4' => ['1k' => '768x1024', '2k' => '1536x2048'],
        '4:3' => ['1k' => '1024x768', '2k' => '2048x1536'],
        '9:16' => ['1k' => '576x1024', '2k' => '1152x2048']
    ];
    $size = $sizes[$ratio][$quality] ?? '1024x1024';
    
    $requestData = [
        'model' => $model,
        'prompt' => $prompt,
        'n' => 1,
        'size' => $size
    ];
    
    // DALL-E 特定参数
    if (strpos($model, 'dall-e') !== false) {
        $requestData['response_format'] = 'url';
        $requestData['quality'] = ($quality === '2k') ? 'hd' : 'standard';
    }
    
    // 如果有参考图，添加到请求中
    if (!empty($refImages)) {
        $requestData['image'] = $refImages[0];
    }
    
    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ],
        CURLOPT_POSTFIELDS => json_encode($requestData),
        CURLOPT_TIMEOUT => 180,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if ($curlError) {
        echo json_encode([
            'success' => false, 
            'message' => '图片生成服务连接失败：' . $curlError,
            'debug' => ['api_url' => $apiUrl]
        ]);
        exit;
    }
    
    if ($httpCode !== 200) {
        $errorData = json_decode($response, true);
        $errorMsg = $errorData['error']['message'] ?? ($errorData['message'] ?? '未知错误');
        echo json_encode([
            'success' => false, 
            'message' => '图片生成失败(' . $httpCode . ')：' . $errorMsg,
            'debug' => [
                'api_url' => $apiUrl,
                'model' => $model,
                'size' => $size,
                'response' => $response ? substr($response, 0, 500) : '(空响应)'
            ]
        ]);
        exit;
    }
    
    $result = json_decode($response, true);
    
    // 提取图片
    $imageUrl = null;
    $imageBase64 = null;
    
    if (isset($result['data'][0]['url'])) {
        $imageUrl = $result['data'][0]['url'];
    } elseif (isset($result['data'][0]['b64_json'])) {
        $imageBase64 = $result['data'][0]['b64_json'];
        if (strpos($imageBase64, 'data:image') === 0) {
            $parts = explode(',', $imageBase64, 2);
            $imageBase64 = $parts[1] ?? $imageBase64;
        }
    } elseif (isset($result['images'][0]['url'])) {
        $imageUrl = $result['images'][0]['url'];
    } elseif (isset($result['output']['image_url'])) {
        $imageUrl = $result['output']['image_url'];
    }
    
    if (!$imageUrl && !$imageBase64) {
        echo json_encode([
            'success' => false, 
            'message' => '图片生成返回格式错误',
            'debug' => ['response' => substr($response, 0, 500)]
        ]);
        exit;
    }
}

// ========== 保存图片到本地 ==========
$uploadDir = __DIR__ . '/../../uploads/xiaohongshu/generated/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$filename = 'gen_' . $workId . '_' . $index . '_' . time() . '.jpg';
$localPath = $uploadDir . $filename;
$localUrl = '/user/uploads/xiaohongshu/generated/' . $filename;

if ($imageBase64) {
    // 从 base64 保存
    $imageContent = base64_decode($imageBase64);
    if ($imageContent === false) {
        echo json_encode(['success' => false, 'message' => 'Base64 解码失败']);
        exit;
    }
    file_put_contents($localPath, $imageContent);
} elseif ($imageUrl) {
    // 从 URL 下载
    $ch = curl_init($imageUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_SSL_VERIFYPEER => false
    ]);
    $imageContent = curl_exec($ch);
    $downloadError = curl_error($ch);
    curl_close($ch);
    
    if ($imageContent && !$downloadError) {
        file_put_contents($localPath, $imageContent);
    } else {
        // 如果下载失败，直接使用远程 URL
        $localUrl = $imageUrl;
    }
}

// 更新作品的 images 字段
$images = json_decode($work['images'] ?: '[]', true);
while (count($images) <= $index) {
    $images[] = null;
}
$images[$index] = $localUrl;

$db->update('xhs_works', [
    'images' => json_encode($images),
    'updated_at' => date('Y-m-d H:i:s')
], 'id = ?', [$workId]);

echo json_encode([
    'success' => true,
    'message' => '图片生成成功',
    'data' => [
        'image_url' => $localUrl,
        'index' => $index
    ]
]);
