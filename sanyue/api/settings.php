<?php
/**
 * 系统设置 API 接口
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
        getSettings();
        break;
    case 'save':
        saveSettings();
        break;
    case 'get_group':
        getGroupSettings();
        break;
    case 'test_email':
        testEmail();
        break;
    default:
        jsonError('未知操作');
}

/**
 * 获取所有设置
 */
function getSettings() {
    $db = new Database();
    $rows = $db->fetchAll("SELECT `group`, `key`, `value`, `type`, `title`, `description` FROM settings ORDER BY `group`, sort");
    
    $result = [];
    foreach ($rows as $row) {
        $result[$row['group']][$row['key']] = [
            'value' => $row['value'],
            'type' => $row['type'],
            'title' => $row['title'],
            'description' => $row['description'],
        ];
    }
    
    jsonSuccess('获取成功', $result);
}

/**
 * 获取指定分组设置
 */
function getGroupSettings() {
    $group = clean_input($_GET['group'] ?? '');
    if (empty($group)) {
        jsonError('分组不能为空');
    }
    
    $db = new Database();
    $rows = $db->fetchAll(
        "SELECT `key`, `value`, `type`, `title`, `description` FROM settings WHERE `group` = ? ORDER BY sort",
        [$group]
    );
    
    $result = [];
    foreach ($rows as $row) {
        $result[$row['key']] = $row['value'];
    }
    
    jsonSuccess('获取成功', $result);
}

/**
 * 保存设置
 */
function saveSettings() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $group = clean_input($input['group'] ?? '');
    $data = $input['data'] ?? [];
    
    if (empty($group)) {
        jsonError('分组不能为空');
    }
    
    if (empty($data) || !is_array($data)) {
        jsonError('数据不能为空');
    }
    
    // 验证分组是否有效
    $validGroups = ['basic', 'user', 'login', 'upload', 'email', 'security'];
    if (!in_array($group, $validGroups)) {
        jsonError('无效的分组');
    }
    
    $db = new Database();
    
    // 获取该分组的所有设置键
    $existingKeys = $db->fetchAll(
        "SELECT `key` FROM settings WHERE `group` = ?",
        [$group]
    );
    $validKeys = array_column($existingKeys, 'key');
    
    // 更新设置
    $updated = 0;
    foreach ($data as $key => $value) {
        // 只更新已存在的键
        if (in_array($key, $validKeys)) {
            $db->query(
                "UPDATE settings SET `value` = ? WHERE `group` = ? AND `key` = ?",
                [$value, $group, $key]
            );
            $updated++;
        }
    }
    
    // 清除设置缓存
    Settings::clearCache();
    
    jsonSuccess("保存成功，更新了 {$updated} 项设置");
}

/**
 * 测试邮件发送
 */
function testEmail() {
    $input = json_decode(file_get_contents('php://input'), true);
    $email = clean_input($input['email'] ?? '');
    
    if (empty($email)) {
        jsonError('请输入收件邮箱');
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonError('邮箱格式不正确');
    }
    
    // 加载邮件类
    require_once __DIR__ . '/../../core/Mailer.php';
    
    $siteName = Settings::get('site_name', '后台管理系统');
    $subject = "【{$siteName}】邮件配置测试";
    $body = "
        <div style='padding:20px;background:#f5f5f5;'>
            <div style='max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,0.1);'>
                <div style='background:#4c6ef5;color:#fff;padding:20px;text-align:center;'>
                    <h2 style='margin:0;'>{$siteName}</h2>
                </div>
                <div style='padding:30px;'>
                    <h3 style='color:#333;margin-top:0;'>邮件配置测试成功！</h3>
                    <p style='color:#666;line-height:1.8;'>
                        恭喜！如果您收到这封邮件，说明您的SMTP邮件配置已经正确设置。
                    </p>
                    <p style='color:#999;font-size:12px;margin-top:20px;'>
                        发送时间：" . date('Y-m-d H:i:s') . "
                    </p>
                </div>
                <div style='background:#f8f9fa;padding:15px;text-align:center;color:#999;font-size:12px;'>
                    此邮件由系统自动发送，请勿回复
                </div>
            </div>
        </div>
    ";
    
    $result = send_mail($email, $subject, $body);
    
    if ($result['success']) {
        jsonSuccess('测试邮件发送成功，请检查收件箱');
    } else {
        jsonError('发送失败：' . $result['message']);
    }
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
