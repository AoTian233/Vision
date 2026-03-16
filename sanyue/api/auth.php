<?php
/**
 * 认证 API 接口
 * 访问路径: /sanyue/api/auth.php
 */

// 清除之前可能的输出
ob_start();

// 禁止输出错误到页面，避免破坏 JSON 响应
error_reporting(0);
ini_set('display_errors', 0);

// 设置 session 过期时间：默认 1 天
ini_set('session.gc_maxlifetime', 24 * 3600);
session_set_cookie_params(24 * 3600);
session_start();

// 清除可能的输出缓冲
ob_end_clean();

header('Content-Type: application/json; charset=utf-8');

// 加载配置和依赖
require_once '../../core/config.php';
require_once '../../core/db.php';
require_once '../common/functions.php';
require_once '../config.php';

// 获取请求方法和操作
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['a'] ?? '';

switch ($action) {
    case 'login':
        if ($method === 'POST') {
            doLogin();
        } else {
            jsonError('请求方法错误');
        }
        break;
        
    case 'logout':
        doLogout();
        break;
        
    case 'check':
        checkLogin();
        break;
        
    default:
        jsonError('未知操作');
        break;
}

/**
 * 登录接口
 * POST /sanyue/api/auth.php?a=login
 * 参数: username, password, remember(可选)
 */
function doLogin() {
    // 获取 JSON 或表单数据
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }
    
    $username = clean_input($input['username'] ?? '');
    $password = $input['password'] ?? '';
    $remember = isset($input['remember']) ? true : false;
    
    // 验证输入
    if (empty($username) || empty($password)) {
        jsonError('用户名和密码不能为空');
    }
    
    // 连接数据库
    $db = new Database();
    
    // 查询管理员
    $sql = "SELECT * FROM admins WHERE username = ? AND status = 1 LIMIT 1";
    $admin = $db->fetchOne($sql, [$username]);
    
    // 验证用户是否存在
    if (!$admin) {
        jsonError('用户名或密码错误');
    }
    
    // 验证密码（明文比较）
    if (!password_verify($password, $admin['password']) && $password !== $admin['password']) {
        jsonError('用户名或密码错误');
    }
    
    // 登录成功，设置 Session
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_name'] = $admin['username'];
    $_SESSION['admin_email'] = $admin['email'] ?? '';
    $_SESSION['admin_avatar'] = $admin['avatar'] ?? '/sanyue/assets/media/avatars/avatar10.jpg';
    
    // 记住我：延长 session 时间
    if ($remember) {
        // 重新设置 cookie 过期时间为 7 天
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            session_id(),
            time() + 7 * 24 * 3600,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    
    // 更新最后登录时间
    $sql = "UPDATE admins SET last_login = NOW() WHERE id = ?";
    $db->query($sql, [$admin['id']]);
    
    // 返回成功
    jsonSuccess('登录成功', [
        'redirect' => '/sanyue/dashboard.php'
    ]);
}

/**
 * 退出登录接口
 * GET/POST /sanyue/api/auth.php?a=logout
 */
function doLogout() {
    // 清除 Session
    $_SESSION = array();
    
    // 删除 Session Cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // 销毁 Session
    session_destroy();
    
    jsonSuccess('退出成功', [
        'redirect' => '/sanyue/login.php'
    ]);
}

/**
 * 检查登录状态
 * GET /sanyue/api/auth.php?a=check
 */
function checkLogin() {
    if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
        jsonSuccess('已登录', [
            'logged_in' => true,
            'admin_id' => $_SESSION['admin_id'],
            'admin_name' => $_SESSION['admin_name']
        ]);
    } else {
        jsonSuccess('未登录', [
            'logged_in' => false
        ]);
    }
}

/**
 * 返回成功 JSON
 */
function jsonSuccess($message, $data = []) {
    echo json_encode([
        'success' => true,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * 返回错误 JSON
 */
function jsonError($message) {
    echo json_encode([
        'success' => false,
        'message' => $message
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
