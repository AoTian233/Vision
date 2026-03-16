<?php
/**
 * 邮件接收 API
 * 接收 Cloudflare Email Worker 转发的邮件
 * 
 * POST /sanyue/api/email/receive
 * Header: X-API-Secret: 你设置的密钥
 */

// 禁止显示所有错误（避免 HTML 输出）
error_reporting(0);
ini_set('display_errors', '0');

// 开启输出缓冲，捕获任何意外输出
ob_start();

// 增加内存和执行时间限制
ini_set('memory_limit', '256M');
ini_set('max_execution_time', '60');

// 记录所有请求到日志文件（用于调试）
$logFile = __DIR__ . '/email_receive.log';
$logData = [
    'time' => date('Y-m-d H:i:s'),
    'method' => $_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN',
    'content_length' => $_SERVER['CONTENT_LENGTH'] ?? 0,
    'content_type' => $_SERVER['CONTENT_TYPE'] ?? 'UNKNOWN',
    'ip' => $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN',
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN'
];
@file_put_contents($logFile, json_encode($logData, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);

// 清除任何之前的输出
ob_clean();

header('Content-Type: application/json; charset=utf-8');

// 只允许 POST 请求
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_clean();
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

// 在 require 之前再次确保错误不显示
error_reporting(0);
ini_set('display_errors', '0');

require_once __DIR__ . '/../../../../core/config.php';
require_once __DIR__ . '/../../../../core/db.php';

// require 之后再次禁用错误显示（防止 config.php 中的设置）
error_reporting(0);
ini_set('display_errors', '0');

$db = new Database();

// 从数据库获取 API 密钥
$apiSecretConfig = $db->fetchOne("SELECT `value` FROM tempmail_config WHERE `key` = 'api_secret'");
$apiSecret = $apiSecretConfig ? $apiSecretConfig['value'] : '';

// 1. 验证密钥
$headers = getallheaders();
// 兼容不同服务器的 header 大小写
$receivedSecret = $headers['X-API-Secret'] ?? $headers['x-api-secret'] ?? $headers['X-Api-Secret'] ?? '';

// 记录验证信息（不记录完整密钥，只记录前3位）
@file_put_contents($logFile, "Expected: " . substr($apiSecret, 0, 3) . "..., Received: " . substr($receivedSecret, 0, 3) . "...\n", FILE_APPEND);

if ($receivedSecret !== $apiSecret) {
    ob_clean(); // 清除任何输出
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized', 'debug' => 'API Secret mismatch']);
    @file_put_contents($logFile, "Auth failed\n", FILE_APPEND);
    exit;
}

// 2. 获取邮件数据
$rawInput = file_get_contents('php://input');
@file_put_contents($logFile, "Raw input length: " . strlen($rawInput) . "\n", FILE_APPEND);

$data = json_decode($rawInput, true);

if (!$data) {
    $jsonError = json_last_error_msg();
    @file_put_contents($logFile, "JSON decode error: {$jsonError}\n", FILE_APPEND);
    ob_clean(); // 清除任何输出
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON: ' . $jsonError]);
    exit;
}

$to = $data['to'] ?? '';
$from = $data['from'] ?? '';
$subject = $data['subject'] ?? '(无主题)';
$text = $data['text'] ?? '';
$html = $data['html'] ?? '';
$receivedAt = $data['receivedAt'] ?? date('Y-m-d H:i:s');

@file_put_contents($logFile, "Email to: {$to}, from: {$from}, subject: {$subject}\n", FILE_APPEND);
@file_put_contents($logFile, "Text length: " . strlen($text) . ", HTML length: " . strlen($html) . "\n", FILE_APPEND);

// 验证必要字段
if (empty($to)) {
    ob_clean(); // 清除任何输出
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing "to" field']);
    exit;
}

try {
    $db = new Database();
    
    // 3. 根据收件地址查找对应的邮箱记录
    $email = $db->fetchOne(
        "SELECT id, user_id, expire_at FROM tempmail_emails WHERE email = ?",
        [$to]
    );
    
    if (!$email) {
        // 邮箱不存在，返回成功避免 Worker 重试
        ob_clean(); // 清除任何输出
        echo json_encode(['success' => true, 'message' => 'Email address not found, ignored']);
        exit;
    }
    
    // 4. 检查邮箱是否已过期
    if (!empty($email['expire_at']) && strtotime($email['expire_at']) < time()) {
        // 邮箱已过期，返回成功避免 Worker 重试
        ob_clean(); // 清除任何输出
        echo json_encode(['success' => true, 'message' => 'Email expired, ignored']);
        exit;
    }
    
    // 5. 检查是否已存在相同邮件（去重）
    // 使用发件人、主题和接收时间的组合来判断是否重复
    $receivedAtFormatted = date('Y-m-d H:i:s', strtotime($receivedAt));
    
    // 检查5分钟内是否有相同的邮件
    $fiveMinutesAgo = date('Y-m-d H:i:s', strtotime($receivedAt) - 300);
    $existingMail = $db->fetchOne(
        "SELECT id FROM tempmail_mails 
         WHERE email_id = ? 
         AND from_email = ? 
         AND subject = ? 
         AND created_at BETWEEN ? AND ?
         LIMIT 1",
        [$email['id'], $from, $subject, $fiveMinutesAgo, $receivedAtFormatted]
    );
    
    if ($existingMail) {
        // 邮件已存在，返回成功避免重复保存
        @file_put_contents($logFile, "Duplicate email detected, skipped\n", FILE_APPEND);
        ob_clean(); // 清除任何输出
        echo json_encode(['success' => true, 'message' => 'Duplicate email, ignored']);
        exit;
    }
    
    // 6. 保存邮件到数据库
    $db->query(
        "INSERT INTO tempmail_mails (email_id, from_email, subject, body_text, body_html, is_read, created_at) 
         VALUES (?, ?, ?, ?, ?, 0, ?)",
        [
            $email['id'],
            $from,
            $subject,
            $text,
            $html,
            $receivedAtFormatted
        ]
    );
    
    ob_clean(); // 清除任何输出
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    // 记录错误但返回成功，避免 Worker 重试
    @error_log('Email receive error: ' . $e->getMessage());
    @file_put_contents($logFile, "Exception: " . $e->getMessage() . "\n", FILE_APPEND);
    ob_clean(); // 清除任何输出
    echo json_encode(['success' => true, 'message' => 'Error logged']);
}
