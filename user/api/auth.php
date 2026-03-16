<?php
/**
 * 用户认证 API
 */

// 设置 session 过期时间：默认 7 天
ini_set('session.gc_maxlifetime', 7 * 24 * 3600);
session_set_cookie_params(7 * 24 * 3600);
session_start();
header('Content-Type: application/json; charset=utf-8');

// 错误处理
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});

try {
    require_once __DIR__ . '/../../core/config.php';
    require_once __DIR__ . '/../../core/db.php';
    require_once __DIR__ . '/../../core/Mailer.php';
    require_once __DIR__ . '/../common/functions.php';
    require_once __DIR__ . '/../config.php';
} catch (Exception $e) {
    json_error('系统初始化失败: ' . $e->getMessage());
}

$action = $_GET['a'] ?? '';

switch ($action) {
    case 'login':
        login();
        break;
    case 'register':
        register();
        break;
    case 'send_reset_code':
        sendResetCode();
        break;
    case 'reset_password':
        resetPassword();
        break;
    case 'logout':
        logout();
        break;
    default:
        json_error('未知操作');
}

/**
 * 用户登录
 */
function login() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $account = clean_input($input['account'] ?? '');
    $password = $input['password'] ?? '';
    $remember = $input['remember'] ?? false;
    
    if (empty($account) || empty($password)) {
        json_error('请输入账号和密码');
    }
    
    $db = new Database();
    
    // 支持用户名、邮箱、手机号登录
    $user = $db->fetchOne(
        "SELECT * FROM users WHERE username = ? OR email = ? OR phone = ?",
        [$account, $account, $account]
    );
    
    if (!$user) {
        json_error('账号不存在');
    }
    
    // 验证密码（支持明文和加密两种方式）
    if ($user['password'] !== $password && !password_verify($password, $user['password'])) {
        json_error('密码错误');
    }
    
    if ($user['status'] != 1) {
        json_error('账号已被禁用，请联系管理员');
    }
    
    // 更新登录信息
    $db->query(
        "UPDATE users SET last_login = NOW(), last_ip = ? WHERE id = ?",
        [get_client_ip(), $user['id']]
    );
    
    // 设置 session
    $_SESSION['user_logged_in'] = true;
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['username'];
    
    // 记住我：延长到 30 天
    if ($remember) {
        $token = generate_random_string(64);
        $expire = time() + 30 * 24 * 3600; // 30天
        
        // 延长 session 到 30 天
        ini_set('session.gc_maxlifetime', 30 * 24 * 3600);
        session_set_cookie_params(30 * 24 * 3600);
        session_regenerate_id(true);
        
        $db->query(
            "UPDATE users SET remember_token = ?, remember_expire = ? WHERE id = ?",
            [$token, date('Y-m-d H:i:s', $expire), $user['id']]
        );
        
        setcookie('remember_token', $token, $expire, '/', '', false, true);
        setcookie('user_id', $user['id'], $expire, '/', '', false, true);
    }
    
    json_success('登录成功', [
        'redirect' => '/user/dashboard.php',
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'nickname' => $user['nickname']
        ]
    ]);
}

/**
 * 用户注册
 */
function register() {
    try {
        $rawInput = file_get_contents('php://input');
        $input = json_decode($rawInput, true);
        
        if (!is_array($input)) {
            $input = [];
        }
        
        $username = clean_input($input['username'] ?? '');
        $email = clean_input($input['email'] ?? '');
        $password = $input['password'] ?? '';
        $inviteCode = clean_input($input['invite_code'] ?? '');
        
        // 验证
        if (empty($username)) {
            json_error('请输入用户名');
        }
        if (strlen($username) < 3 || strlen($username) > 20) {
            json_error('用户名长度应为3-20个字符');
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            json_error('用户名只能包含字母、数字和下划线');
        }
        if (empty($password)) {
            json_error('请输入密码');
        }
        if (strlen($password) < 6) {
            json_error('密码长度不能少于6位');
        }
        
        // 验证邮箱格式
        if (!empty($email) && !is_valid_email($email)) {
            json_error('邮箱格式不正确');
        }
        
        $db = new Database();
        
        // 检查注册是否开放
        $registerEnabled = Settings::get('user.register_enabled', '1');
        if ($registerEnabled != '1') {
            json_error('系统暂未开放注册');
        }
        
        // 检查是否需要邀请码（兼容布尔值和字符串）
        $registerInviteOnly = Settings::get('user.register_invite_only', '0');
        $needInviteCode = ($registerInviteOnly === true || $registerInviteOnly === '1' || $registerInviteOnly === 1);
        
        // 检查用户名是否存在
        if ($db->fetchOne("SELECT id FROM users WHERE username = ?", [$username])) {
            json_error('用户名已被使用');
        }
        
        // 检查邮箱是否存在
        if (!empty($email) && $db->fetchOne("SELECT id FROM users WHERE email = ?", [$email])) {
            json_error('邮箱已被使用');
        }
        
        // 处理邀请码
        $inviterId = null;
        $rewardPoints = 0;
        $rewardBalance = 0;
        $invite = null;
        
        if ($needInviteCode && empty($inviteCode)) {
            json_error('请输入邀请码');
        }
        
        if ($needInviteCode && !empty($inviteCode)) {
            $invite = $db->fetchOne(
                "SELECT * FROM invite_codes WHERE code = ? AND status = 1",
                [$inviteCode]
            );
            
            if (!$invite) {
                json_error('邀请码无效');
            }
            
            // 检查是否过期
            if ($invite['expire_at'] && strtotime($invite['expire_at']) < time()) {
                json_error('邀请码已过期');
            }
            
            // 检查使用次数
            if ($invite['used_count'] >= $invite['max_uses']) {
                json_error('邀请码已达到使用上限');
            }
            
            $rewardPoints = intval($invite['reward_points']);
            $rewardBalance = floatval($invite['reward_balance']);
        }
        
        // 生成用户邀请码
        $userInviteCode = generateUserInviteCode($db);
        
        // 获取默认积分和余额
        $defaultPoints = intval(Settings::get('user.register_default_points', 0));
        $defaultBalance = floatval(Settings::get('user.register_default_balance', 0));
        
        // 插入用户
        $db->query(
            "INSERT INTO users (username, password, nickname, email, invite_code, inviter_id, points, balance, status, created_at) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())",
            [
                $username, 
                $password,
                $username, 
                $email ?: null, 
                $userInviteCode, 
                $inviterId,
                $defaultPoints + $rewardPoints,
                $defaultBalance + $rewardBalance
            ]
        );
        
        $userId = $db->lastInsertId();
        
        // 更新邀请码使用记录
        if (!empty($inviteCode) && $invite) {
            $db->query(
                "UPDATE invite_codes SET used_count = used_count + 1 WHERE id = ?",
                [$invite['id']]
            );
            
            // 记录使用日志
            $db->query(
                "INSERT INTO invite_code_logs (invite_code_id, user_id, ip, created_at) VALUES (?, ?, ?, NOW())",
                [$invite['id'], $userId, get_client_ip()]
            );
        }
        
        json_success('注册成功');
        
    } catch (Exception $e) {
        json_error('注册失败: ' . $e->getMessage());
    }
}

/**
 * 发送密码重置验证码
 */
function sendResetCode() {
    $rawInput = file_get_contents('php://input');
    $input = json_decode($rawInput, true);
    
    if (!is_array($input)) {
        $input = [];
    }
    
    $email = isset($input['email']) ? clean_input($input['email']) : '';
    
    if (empty($email)) {
        json_error('请输入邮箱');
    }
    
    if (!is_valid_email($email)) {
        json_error('邮箱格式不正确');
    }
    
    $db = new Database();
    
    $user = $db->fetchOne("SELECT id, username FROM users WHERE email = ?", [$email]);
    if (!$user) {
        json_error('该邮箱未注册');
    }
    
    // 检查是否频繁发送（1分钟内只能发送一次）
    $lastSend = $db->fetchOne(
        "SELECT reset_code_expire FROM users WHERE id = ? AND reset_code IS NOT NULL AND reset_code_expire > DATE_SUB(NOW(), INTERVAL 9 MINUTE)",
        [$user['id']]
    );
    if ($lastSend) {
        json_error('发送太频繁，请稍后再试');
    }
    
    // 生成6位验证码
    $code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expire = date('Y-m-d H:i:s', time() + 600); // 10分钟有效
    
    // 保存验证码
    $db->query(
        "UPDATE users SET reset_code = ?, reset_code_expire = ? WHERE id = ?",
        [$code, $expire, $user['id']]
    );
    
    // 发送邮件
    $mailer = new Mailer();
    
    // 从数据库配置初始化SMTP
    if (!$mailer->initFromSettings()) {
        json_error('邮件服务未配置：' . $mailer->getLastError());
    }
    
    $siteName = Settings::get('site_name', '用户中心');
    
    $subject = "[{$siteName}] 密码重置验证码";
    $body = "
        <div style='max-width:600px;margin:0 auto;padding:20px;font-family:Arial,sans-serif;background:#fff;'>
            <div style='text-align:center;padding:20px 0;border-bottom:1px solid #eee;'>
                <h1 style='color:#333;margin:0;font-size:24px;'>{$siteName}</h1>
            </div>
            <div style='padding:30px 20px;'>
                <h2 style='color:#333;font-size:18px;margin:0 0 20px;'>密码重置验证码</h2>
                <p style='color:#666;line-height:1.6;margin:0 0 20px;'>您好，<strong>{$user['username']}</strong>：</p>
                <p style='color:#666;line-height:1.6;margin:0 0 20px;'>您正在重置密码，验证码为：</p>
                <div style='background:#f8f9fa;padding:25px;text-align:center;margin:20px 0;border-radius:8px;'>
                    <span style='font-size:36px;font-weight:bold;letter-spacing:8px;color:#3b5998;font-family:monospace;'>{$code}</span>
                </div>
                <p style='color:#999;font-size:14px;line-height:1.6;margin:20px 0 0;'>
                    <i>• 验证码10分钟内有效</i><br>
                    <i>• 请勿将验证码泄露给他人</i><br>
                    <i>• 如果这不是您的操作，请忽略此邮件</i>
                </p>
            </div>
            <div style='padding:20px;background:#f8f9fa;text-align:center;border-top:1px solid #eee;'>
                <p style='color:#999;font-size:12px;margin:0;'>&copy; " . date('Y') . " {$siteName}. All rights reserved.</p>
            </div>
        </div>
    ";
    
    if ($mailer->send($email, $subject, $body)) {
        json_success('验证码已发送到您的邮箱');
    } else {
        // 发送失败，清除验证码
        $db->query("UPDATE users SET reset_code = NULL, reset_code_expire = NULL WHERE id = ?", [$user['id']]);
        json_error('邮件发送失败：' . $mailer->getLastError());
    }
}

/**
 * 重置密码
 */
function resetPassword() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $email = clean_input($input['email'] ?? '');
    $code = clean_input($input['code'] ?? '');
    $password = $input['password'] ?? '';
    
    if (empty($email) || empty($code) || empty($password)) {
        json_error('参数不完整');
    }
    
    if (strlen($password) < 6) {
        json_error('密码长度不能少于6位');
    }
    
    $db = new Database();
    
    $user = $db->fetchOne(
        "SELECT id, reset_code, reset_code_expire FROM users WHERE email = ?",
        [$email]
    );
    
    if (!$user) {
        json_error('用户不存在');
    }
    
    if ($user['reset_code'] !== $code) {
        json_error('验证码错误');
    }
    
    if (strtotime($user['reset_code_expire']) < time()) {
        json_error('验证码已过期');
    }
    
    // 更新密码
    $db->query(
        "UPDATE users SET password = ?, reset_code = NULL, reset_code_expire = NULL WHERE id = ?",
        [$password, $user['id']] // 可以改为 password_hash($password, PASSWORD_DEFAULT)
    );
    
    json_success('密码重置成功');
}

/**
 * 退出登录
 */
function logout() {
    // 只清除用户端相关的 session 变量，不影响后端管理员登录状态
    unset($_SESSION['user_logged_in']);
    unset($_SESSION['user_id']);
    unset($_SESSION['user_name']);
    
    // 清除 cookie
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/');
        setcookie('user_id', '', time() - 3600, '/');
    }
    
    json_success('退出成功', ['redirect' => '/user/login.php']);
}

/**
 * 生成用户邀请码
 */
function generateUserInviteCode($db) {
    do {
        $code = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
        $exists = $db->fetchOne("SELECT id FROM users WHERE invite_code = ?", [$code]);
    } while ($exists);
    return $code;
}
