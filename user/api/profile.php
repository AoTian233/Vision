<?php
/**
 * 用户资料 API
 */
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../core/config.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../common/functions.php';

// 检查登录
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    json_error('请先登录', 401);
}

$userId = $_SESSION['user_id'];
$action = $_GET['a'] ?? '';

switch ($action) {
    case 'update':
        updateProfile();
        break;
    case 'upload_avatar':
        uploadAvatar();
        break;
    case 'redeem':
        redeemCard();
        break;
    default:
        json_error('未知操作');
}

/**
 * 更新资料
 */
function updateProfile() {
    global $userId;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $nickname = clean_input($input['nickname'] ?? '');
    $email = clean_input($input['email'] ?? '');
    $phone = clean_input($input['phone'] ?? '');
    $password = $input['password'] ?? '';
    
    // 验证邮箱格式
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_error('邮箱格式不正确');
    }
    
    // 验证手机号格式
    if (!empty($phone) && !preg_match('/^1[3-9]\d{9}$/', $phone)) {
        json_error('手机号格式不正确');
    }
    
    $db = new Database();
    
    // 检查邮箱是否被占用
    if (!empty($email)) {
        $exists = $db->fetchOne(
            "SELECT id FROM users WHERE email = ? AND id != ?",
            [$email, $userId]
        );
        if ($exists) {
            json_error('该邮箱已被使用');
        }
    }
    
    // 检查手机号是否被占用
    if (!empty($phone)) {
        $exists = $db->fetchOne(
            "SELECT id FROM users WHERE phone = ? AND id != ?",
            [$phone, $userId]
        );
        if ($exists) {
            json_error('该手机号已被使用');
        }
    }
    
    // 构建更新语句
    $updates = [];
    $params = [];
    
    $updates[] = "nickname = ?";
    $params[] = $nickname ?: null;
    
    $updates[] = "email = ?";
    $params[] = $email ?: null;
    
    $updates[] = "phone = ?";
    $params[] = $phone ?: null;
    
    // 如果填写了密码则更新
    if (!empty($password)) {
        if (strlen($password) < 6) {
            json_error('密码长度不能少于6位');
        }
        $updates[] = "password = ?";
        $params[] = $password; // 可改为 password_hash($password, PASSWORD_DEFAULT)
    }
    
    $params[] = $userId;
    
    $db->query(
        "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?",
        $params
    );
    
    json_success('保存成功');
}

/**
 * 上传头像
 */
function uploadAvatar() {
    global $userId;
    
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        json_error('请选择文件');
    }
    
    $file = $_FILES['file'];
    
    // 验证文件类型
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        json_error('只支持 JPG、PNG、GIF、WEBP 格式');
    }
    
    // 验证文件大小（最大2MB）
    if ($file['size'] > 2 * 1024 * 1024) {
        json_error('图片大小不能超过2MB');
    }
    
    // 生成文件名
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'avatar_' . $userId . '_' . time() . '.' . $ext;
    
    // 上传目录 - 放在 user/uploads/ 下
    $uploadDir = dirname(__DIR__) . '/uploads/' . date('Y/m');
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $filepath = $uploadDir . '/' . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        json_error('上传失败');
    }
    
    // 生成URL
    $url = '/user/uploads/' . date('Y/m') . '/' . $filename;
    
    // 更新数据库
    $db = new Database();
    $db->query("UPDATE users SET avatar = ? WHERE id = ?", [$url, $userId]);
    
    json_success('上传成功', ['url' => $url]);
}


/**
 * 卡密兑换
 */
function redeemCard() {
    global $userId;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $cardNo = strtoupper(trim($input['card_code'] ?? ''));
    
    if (empty($cardNo)) {
        json_error('请输入卡密');
    }
    
    $db = new Database();
    
    // 查找卡密 (status: 0=未使用/可用, 1=已用完, 2=已禁用)
    $card = $db->fetchOne(
        "SELECT * FROM recharge_cards WHERE card_no = ?",
        [$cardNo]
    );
    
    if (!$card) {
        json_error('卡密不存在');
    }
    
    if ($card['status'] == 1) {
        json_error('该卡密已用完');
    }
    
    if ($card['status'] == 2) {
        json_error('该卡密已被禁用');
    }
    
    // 检查是否过期
    if (!empty($card['expire_at']) && strtotime($card['expire_at']) < time()) {
        json_error('该卡密已过期');
    }
    
    // 检查使用次数
    $useType = intval($card['use_type'] ?? 1);
    $maxUses = intval($card['max_uses'] ?? 1);
    $usedCount = intval($card['used_count'] ?? 0);
    
    if ($usedCount >= $maxUses) {
        json_error('该卡密已达到最大使用次数');
    }
    
    // 检查用户是否已使用过（use_type: 1=一次性, 2=多次每人一次, 3=多次不限）
    if ($useType == 1 || $useType == 2) {
        $hasUsed = $db->fetchOne(
            "SELECT id FROM recharge_card_logs WHERE card_id = ? AND user_id = ?",
            [$card['id'], $userId]
        );
        if ($hasUsed) {
            json_error('您已使用过该卡密');
        }
    }
    
    // 获取用户IP
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    
    $balance = floatval($card['balance']);
    $points = intval($card['points']);
    
    // 记录使用日志
    $db->query(
        "INSERT INTO recharge_card_logs (card_id, user_id, balance, points, ip, created_at) VALUES (?, ?, ?, ?, ?, NOW())",
        [$card['id'], $userId, $balance, $points, $ip]
    );
    
    // 更新卡密使用次数
    $newUsedCount = $usedCount + 1;
    $newStatus = ($newUsedCount >= $maxUses) ? 1 : 0; // 达到最大次数则标记为已用完
    
    $db->query(
        "UPDATE recharge_cards SET used_count = ?, status = ?, used_by = ?, used_at = NOW(), used_ip = ? WHERE id = ?",
        [$newUsedCount, $newStatus, $userId, $ip, $card['id']]
    );
    
    // 增加用户余额/积分
    if ($balance > 0 || $points > 0) {
        $db->query(
            "UPDATE users SET balance = balance + ?, points = points + ? WHERE id = ?",
            [$balance, $points, $userId]
        );
    }
    
    // 构建返回信息
    $rewardInfo = [];
    if ($balance > 0) {
        $rewardInfo[] = '余额 +' . number_format($balance, 2);
    }
    if ($points > 0) {
        $rewardInfo[] = '积分 +' . $points;
    }
    
    json_success('兑换成功', [
        'balance' => $balance,
        'points' => $points,
        'message' => implode('，', $rewardInfo)
    ]);
}
