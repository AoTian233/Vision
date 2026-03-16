<?php
/**
 * 小红书 AI 生成创作方案 API
 */

// 设置错误处理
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

if (empty($workId)) {
    echo json_encode(['success' => false, 'message' => '参数错误：缺少作品ID']);
    exit;
}

// 获取作品信息
$work = $db->fetchOne(
    "SELECT * FROM xhs_works WHERE id = ? AND user_id = ?",
    [$workId, $userId]
);

if (!$work) {
    echo json_encode(['success' => false, 'message' => '作品不存在']);
    exit;
}

// 获取小红书 AI 配置
$chatConfig = [];
$configs = $db->fetchAll("SELECT `key`, `value` FROM xhs_config WHERE `group` = 'chat'");
if ($configs) {
    foreach ($configs as $cfg) {
        $chatConfig[$cfg['key']] = $cfg['value'];
    }
}

if (empty($chatConfig['api_key'])) {
    echo json_encode(['success' => false, 'message' => 'AI服务未配置：缺少API密钥']);
    exit;
}

if (empty($chatConfig['api_url'])) {
    echo json_encode(['success' => false, 'message' => 'AI服务未配置：缺少API地址']);
    exit;
}

// 构建提示词
$imageCount = intval($work['image_count']);
$imageRatio = $work['image_ratio'];
$imageQuality = $work['image_quality'];
$description = $work['description'];
$refImages = json_decode($work['ref_images'] ?: '[]', true);
$refImageCount = count($refImages);

// 详细的系统提示词（参考分镜分析提示词文档）
$systemPrompt = <<<PROMPT
你是一位专业的小红书内容创作专家和产品摄影视觉营销专家，擅长为产品设计吸引人的场景化图片方案。

**任务**：
根据用户提供的创作需求描述，设计完整的小红书创作方案，包括标题、正文、话题标签和 {$imageCount} 张场景化图片的分镜脚本。

**输出格式**：
请严格按照以下 JSON 格式输出，不要添加任何其他内容：

{
  "title": "小红书标题（15字以内，吸引眼球，可用数字、疑问句、感叹句）",
  "content": "小红书正文内容（300-500字，包含emoji表情，分段清晰，有互动感，小红书风格）",
  "topics": ["话题1", "话题2", "话题3", "话题4", "话题5"],
  "storyboards": [
    {
      "scene_number": 1,
      "scene_name": "场景名称（如：咖啡厅桌面展示）",
      "scene_description": "详细的场景描述（中文，80-100字，描述具体场景、人物动作、产品位置等）",
      "composition": "构图建议（拍摄角度、景别、重点，如：俯拍45度角，产品占画面中心偏右）",
      "atmosphere": "氛围描述（光线、色调、情绪，如：温暖自然光，下午茶氛围，色调偏暖黄）",
      "prompt": "中文生图提示词（150-200字，详细描述画面内容、人物、场景、构图、光线、氛围、摄影风格等）"
    }
  ],
  "style_guide": {
    "color_palette": ["主色调1", "主色调2", "主色调3"],
    "photography_style": "摄影风格（如：生活化、原相机直出、无滤镜、自然松弛）",
    "lighting": "光线建议（如：自然环境光、柔和不刺眼）",
    "mood": "整体情绪（如：轻松、可爱、日常感）"
  }
}

**分镜设计要求**：
1. 分镜数量必须是 {$imageCount} 个
2. 图片比例是 {$imageRatio}，请在prompt中体现
3. 每个分镜场景要不同，展示产品的不同使用场景
4. scene_description 要详细具体，包含场景、人物、动作、产品位置
5. prompt 必须是中文，要详细具体，包含：
   - 主体描述（产品特征、人物特征、穿着打扮）
   - 场景环境（具体地点、背景元素、道具摆设）
   - 构图角度（拍摄视角、景别、画面比例 {$imageRatio}）
   - 光线氛围（光源类型、光线质感、色调倾向）
   - 摄影风格（如：生活化摄影、原相机直出风格、小红书风格）
   - 画面质量（高清、细节丰富、真实感）

**小红书风格要点**：
- 强调"生活化"、"不刻意"、"松弛感"
- 多用"手部特写"、"第一人称视角"
- 色调偏暖、自然光
- 抓拍瞬间、非摆拍感
- 松弛构图、日常生活感

**中文prompt示例**：
"一位年轻女生坐在咖啡厅靠窗的位置，手持一款粉色可爱手机壳的手机正在自拍，手机壳上有毛绒小熊装饰，女生穿着白色针织衫，妆容清淡自然，背景是模糊的咖啡厅环境和窗外的绿植，自然光从窗户照进来，光线柔和温暖，整体色调偏暖黄，生活化摄影风格，原相机直出质感，画面比例3:4竖版，高清细腻，真实自然的小红书风格照片"
PROMPT;

// 用户提示词
$userPrompt = "**创作需求**：{$description}\n\n**图片数量**：{$imageCount}张\n**图片比例**：{$imageRatio}\n**图片画质**：{$imageQuality}";

if ($refImageCount > 0) {
    $userPrompt .= "\n\n**参考图**：用户上传了 {$refImageCount} 张参考图，请参考其风格进行创作，保持风格一致性。";
}

// 调用 AI API
$apiUrl = $chatConfig['api_url'];
$apiKey = $chatConfig['api_key'];
$model = $chatConfig['model'] ?? 'gpt-3.5-turbo';

// 构建消息内容
$messages = [
    ['role' => 'system', 'content' => $systemPrompt]
];

// 如果有参考图片，使用多模态格式（支持 GPT-4V、Claude 3、Gemini 等）
if ($refImageCount > 0) {
    $userContent = [];
    
    // 添加文本
    $userContent[] = [
        'type' => 'text',
        'text' => $userPrompt
    ];
    
    // 添加参考图片
    foreach ($refImages as $index => $imageUrl) {
        // 获取图片的完整URL
        $fullImageUrl = $imageUrl;
        
        // 如果是相对路径，转换为绝对路径
        if (strpos($imageUrl, 'http') !== 0) {
            // 获取当前域名
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $fullImageUrl = $protocol . '://' . $host . $imageUrl;
        }
        
        // 尝试读取图片并转为 base64
        $imagePath = __DIR__ . '/../../..' . $imageUrl;
        if (file_exists($imagePath)) {
            $imageData = file_get_contents($imagePath);
            $base64Image = base64_encode($imageData);
            $mimeType = mime_content_type($imagePath) ?: 'image/jpeg';
            
            $userContent[] = [
                'type' => 'image_url',
                'image_url' => [
                    'url' => 'data:' . $mimeType . ';base64,' . $base64Image
                ]
            ];
        } else {
            // 如果无法读取本地文件，使用URL
            $userContent[] = [
                'type' => 'image_url',
                'image_url' => [
                    'url' => $fullImageUrl
                ]
            ];
        }
    }
    
    $messages[] = ['role' => 'user', 'content' => $userContent];
} else {
    // 没有图片，使用普通文本格式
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
    echo json_encode([
        'success' => false, 
        'message' => 'AI连接失败：' . $curlError,
        'debug' => [
            'api_url' => $apiUrl,
            'model' => $model
        ]
    ]);
    exit;
}

if ($httpCode !== 200) {
    $errorData = json_decode($response, true);
    $errorMsg = $errorData['error']['message'] ?? '未知错误';
    echo json_encode([
        'success' => false, 
        'message' => 'AI返回错误(' . $httpCode . ')：' . $errorMsg,
        'debug' => [
            'api_url' => $apiUrl,
            'model' => $model,
            'response' => substr($response, 0, 500)
        ]
    ]);
    exit;
}

$result = json_decode($response, true);
$aiContent = $result['choices'][0]['message']['content'] ?? null;

if (!$aiContent) {
    echo json_encode([
        'success' => false, 
        'message' => 'AI返回格式错误',
        'debug' => [
            'api_url' => $apiUrl,
            'model' => $model,
            'response' => substr($response, 0, 500)
        ]
    ]);
    exit;
}

// 解析 JSON
$aiContent = preg_replace('/```json\s*/', '', $aiContent);
$aiContent = preg_replace('/```\s*/', '', $aiContent);
$aiContent = trim($aiContent);

$planData = json_decode($aiContent, true);

if (!$planData || !isset($planData['title'])) {
    echo json_encode([
        'success' => false, 
        'message' => 'AI生成内容格式有误，请手动编辑',
        'debug' => [
            'api_url' => $apiUrl,
            'model' => $model,
            'system_prompt' => mb_substr($systemPrompt, 0, 500) . '...',
            'user_prompt' => $userPrompt,
            'ai_response' => mb_substr($aiContent, 0, 1000)
        ]
    ]);
    exit;
}

// 提取分镜描述（用于显示）
$storyboardTexts = [];
if (isset($planData['storyboards'])) {
    foreach ($planData['storyboards'] as $sb) {
        $storyboardTexts[] = $sb['scene_description'] ?? '';
    }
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

echo json_encode([
    'success' => true, 
    'message' => '生成成功',
    'data' => $planData,
    'debug' => [
        'api_url' => $apiUrl,
        'model' => $model,
        'has_images' => $refImageCount > 0,
        'image_count' => $refImageCount,
        'system_prompt_length' => mb_strlen($systemPrompt),
        'user_prompt' => $userPrompt,
        'ai_response_length' => mb_strlen($aiContent)
    ]
]);
