<?php
/**
 * 用户端 - 临时邮箱 API
 */
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../core/config.php';
require_once __DIR__ . '/../../core/db.php';

// 检查登录
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => '请先登录']);
    exit;
}

$db = new Database();
$userId = $_SESSION['user_id'];
$action = $_GET['a'] ?? '';

// 清理过期邮箱（每次请求时检查）
$db->query("DELETE FROM tempmail_mails WHERE email_id IN (SELECT id FROM tempmail_emails WHERE expire_at IS NOT NULL AND expire_at < NOW())");
$db->query("DELETE FROM tempmail_emails WHERE expire_at IS NOT NULL AND expire_at < NOW()");

switch ($action) {
    case 'create':
        // 创建临时邮箱
        $input = json_decode(file_get_contents('php://input'), true);
        
        $prefix = trim($input['prefix'] ?? '');
        $domain = trim($input['domain'] ?? '');
        $expireTime = $input['expire_time'] ?? 'forever';
        
        // 验证前缀
        if (empty($prefix)) {
            echo json_encode(['success' => false, 'message' => '请输入邮箱前缀']);
            exit;
        }
        
        if (!preg_match('/^[a-zA-Z0-9._]+$/', $prefix)) {
            echo json_encode(['success' => false, 'message' => '邮箱前缀只能包含字母、数字、下划线和点']);
            exit;
        }
        
        if (strlen($prefix) < 1 || strlen($prefix) > 30) {
            echo json_encode(['success' => false, 'message' => '邮箱前缀长度应为1-30个字符']);
            exit;
        }
        
        // 验证过期时间
        $validExpireTimes = ['1h', '24h', '3d', 'forever'];
        if (!in_array($expireTime, $validExpireTimes)) {
            $expireTime = 'forever';
        }
        
        // 计算过期时间
        $expireAt = null;
        switch ($expireTime) {
            case '1h':
                $expireAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
                break;
            case '24h':
                $expireAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
                break;
            case '3d':
                $expireAt = date('Y-m-d H:i:s', strtotime('+3 days'));
                break;
            case 'forever':
            default:
                $expireAt = null;
                break;
        }
        
        // 验证域名是否可用
        $domainExists = $db->fetchOne(
            "SELECT id FROM tempmail_domains WHERE domain = ? AND status = 1",
            [$domain]
        );
        
        if (!$domainExists) {
            echo json_encode(['success' => false, 'message' => '该域名不可用']);
            exit;
        }
        
        $email = strtolower($prefix) . '@' . $domain;
        
        // 检查邮箱是否已存在（排除已过期的）
        // 只检查未过期的邮箱：永久邮箱(expire_at IS NULL) 或 未过期的邮箱(expire_at > NOW())
        $exists = $db->fetchOne(
            "SELECT id FROM tempmail_emails WHERE email = ? AND (expire_at IS NULL OR expire_at > NOW())",
            [$email]
        );
        if ($exists) {
            echo json_encode(['success' => false, 'message' => '该邮箱已被使用']);
            exit;
        }
        
        // 如果存在同名的过期邮箱，先删除它（包括关联的邮件）
        $expiredEmail = $db->fetchOne(
            "SELECT id FROM tempmail_emails WHERE email = ? AND expire_at IS NOT NULL AND expire_at <= NOW()",
            [$email]
        );
        if ($expiredEmail) {
            $db->query("DELETE FROM tempmail_mails WHERE email_id = ?", [$expiredEmail['id']]);
            $db->query("DELETE FROM tempmail_emails WHERE id = ?", [$expiredEmail['id']]);
        }
        
        // 根据过期时间获取对应价格
        $priceKey = 'price_' . $expireTime;
        $priceConfig = $db->fetchOne("SELECT `value` FROM tempmail_config WHERE `key` = ?", [$priceKey]);
        $defaultPrices = ['price_1h' => 0.05, 'price_24h' => 0.1, 'price_3d' => 0.2, 'price_forever' => 0.5];
        $price = $priceConfig ? floatval($priceConfig['value']) : ($defaultPrices[$priceKey] ?? 0.1);
        
        // 检查余额
        $user = $db->fetchOne("SELECT balance FROM users WHERE id = ?", [$userId]);
        if ($user['balance'] < $price) {
            echo json_encode(['success' => false, 'message' => '余额不足，请先充值']);
            exit;
        }
        
        // 扣除余额
        $result = $db->query(
            "UPDATE users SET balance = balance - ? WHERE id = ? AND balance >= ?",
            [$price, $userId, $price]
        );
        
        if (!$result || $result->rowCount() === 0) {
            echo json_encode(['success' => false, 'message' => '扣费失败，请重试']);
            exit;
        }
        
        // 创建邮箱
        try {
            $db->query(
                "INSERT INTO tempmail_emails (user_id, email, expire_time, expire_at, created_at) VALUES (?, ?, ?, ?, NOW())",
                [$userId, $email, $expireTime, $expireAt]
            );
            
            $newEmailId = $db->lastInsertId();
            $newBalance = $db->fetchOne("SELECT balance FROM users WHERE id = ?", [$userId]);
            
            echo json_encode([
                'success' => true, 
                'message' => '创建成功', 
                'data' => [
                    'id' => $newEmailId,
                    'email' => $email,
                    'expire_time' => $expireTime,
                    'expire_at' => $expireAt
                ],
                'new_balance' => $newBalance['balance']
            ]);
        } catch (Exception $e) {
            // 退款
            $db->query("UPDATE users SET balance = balance + ? WHERE id = ?", [$price, $userId]);
            echo json_encode(['success' => false, 'message' => '创建失败：' . $e->getMessage()]);
        }
        break;
        
    case 'list':
        // 获取邮箱列表
        $emails = $db->fetchAll(
            "SELECT id, email, expire_time, expire_at, created_at FROM tempmail_emails WHERE user_id = ? ORDER BY created_at DESC",
            [$userId]
        );
        
        echo json_encode(['success' => true, 'data' => $emails]);
        break;
        
    case 'mails':
        // 获取邮件列表
        $emailId = intval($_GET['email_id'] ?? 0);
        
        // 验证邮箱归属
        $email = $db->fetchOne(
            "SELECT id, email FROM tempmail_emails WHERE id = ? AND user_id = ?",
            [$emailId, $userId]
        );
        
        if (!$email) {
            echo json_encode(['success' => false, 'message' => '邮箱不存在']);
            exit;
        }
        
        // 获取邮件列表
        $mails = $db->fetchAll(
            "SELECT id, from_email, subject, is_read, created_at FROM tempmail_mails WHERE email_id = ? ORDER BY created_at DESC LIMIT 100",
            [$emailId]
        );
        
        echo json_encode(['success' => true, 'data' => $mails]);
        break;
        
    case 'mail_detail':
        // 获取邮件详情
        $mailId = intval($_GET['mail_id'] ?? 0);
        
        // 验证邮件归属
        $mail = $db->fetchOne(
            "SELECT m.* FROM tempmail_mails m 
             JOIN tempmail_emails e ON m.email_id = e.id 
             WHERE m.id = ? AND e.user_id = ?",
            [$mailId, $userId]
        );
        
        if (!$mail) {
            echo json_encode(['success' => false, 'message' => '邮件不存在']);
            exit;
        }
        
        // 标记为已读
        if (!$mail['is_read']) {
            $db->query("UPDATE tempmail_mails SET is_read = 1 WHERE id = ?", [$mailId]);
        }
        
        echo json_encode(['success' => true, 'data' => $mail]);
        break;
        
    case 'delete_email':
        // 删除邮箱
        $input = json_decode(file_get_contents('php://input'), true);
        $emailId = intval($input['email_id'] ?? 0);
        
        // 验证邮箱归属
        $email = $db->fetchOne(
            "SELECT id FROM tempmail_emails WHERE id = ? AND user_id = ?",
            [$emailId, $userId]
        );
        
        if (!$email) {
            echo json_encode(['success' => false, 'message' => '邮箱不存在']);
            exit;
        }
        
        // 删除邮件
        $db->query("DELETE FROM tempmail_mails WHERE email_id = ?", [$emailId]);
        // 删除邮箱
        $db->query("DELETE FROM tempmail_emails WHERE id = ?", [$emailId]);
        
        echo json_encode(['success' => true, 'message' => '删除成功']);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => '未知操作']);
}
