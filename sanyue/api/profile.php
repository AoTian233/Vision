<?php
/**
 * 个人资料 API 接口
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
    case 'avatar':
        updateAvatar();
        break;
    case 'username':
        updateUsername();
        break;
    case 'password':
        updatePassword();
        break;
    default:
        jsonError('未知操作');
}

/**
 * 更新头像
 */
function updateAvatar() {
    $input = json_decode(file_get_contents('php://input'), true);
    $avatar = clean_input($input['avatar'] ?? '');
    
    if (empty($avatar)) {
        jsonError('头像地址不能为空');
    }
    
    // 简单验证URL格式
    if (!filter_var($avatar, FILTER_VALIDATE_URL) && strpos($avatar, '/') !== 0) {
        jsonError('请输入有效的URL地址');
    }
    
    $db = new Database();
    $db->query("UPDATE admins SET avatar = ? WHERE id = ?", [$avatar, $_SESSION['admin_id']]);
    
    // 更新session
    $_SESSION['admin_avatar'] = $avatar;
    
    jsonSuccess('头像更新成功');
}

/**
 * 更新用户名
 */
function updateUsername() {
    $input = json_decode(file_get_contents('php://input'), true);
    $username = clean_input($input['username'] ?? '');
    $password = $input['password'] ?? '';
    
    if (empty($username)) {
        jsonError('用户名不能为空');
    }
    
    if (strlen($username) < 3 || strlen($username) > 20) {
        jsonError('用户名长度应为3-20个字符');
    }
    
    if (empty($password)) {
        jsonError('请输入当前密码确认身份');
    }
    
    $db = new Database();
    
    // 验证当前密码
    $admin = $db->fetchOne("SELECT password FROM admins WHERE id = ?", [$_SESSION['admin_id']]);
    if (!password_verify($password, $admin['password']) && $password !== $admin['password']) {
        jsonError('当前密码错误');
    }
    
    // 检查用户名是否已存在
    $exists = $db->fetchOne("SELECT id FROM admins WHERE username = ? AND id != ?", [$username, $_SESSION['admin_id']]);
    if ($exists) {
        jsonError('该用户名已被使用');
    }
    
    // 更新用户名
    $db->query("UPDATE admins SET username = ? WHERE id = ?", [$username, $_SESSION['admin_id']]);
    
    // 更新session
    $_SESSION['admin_name'] = $username;
    
    jsonSuccess('用户名修改成功');
}

/**
 * 更新密码
 */
function updatePassword() {
    $input = json_decode(file_get_contents('php://input'), true);
    $currentPassword = $input['current_password'] ?? '';
    $newPassword = $input['new_password'] ?? '';
    
    if (empty($currentPassword)) {
        jsonError('请输入当前密码');
    }
    
    if (empty($newPassword)) {
        jsonError('请输入新密码');
    }
    
    if (strlen($newPassword) < 6) {
        jsonError('新密码长度不能少于6位');
    }
    
    $db = new Database();
    
    // 验证当前密码
    $admin = $db->fetchOne("SELECT password FROM admins WHERE id = ?", [$_SESSION['admin_id']]);
    if (!password_verify($currentPassword, $admin['password']) && $currentPassword !== $admin['password']) {
        jsonError('当前密码错误');
    }
    
    // 更新密码（使用bcrypt加密）
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $db->query("UPDATE admins SET password = ? WHERE id = ?", [$hashedPassword, $_SESSION['admin_id']]);
    
    jsonSuccess('密码修改成功');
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
