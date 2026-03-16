<?php
/**
 * 用户管理 API 接口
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
    case 'list':
        getList();
        break;
    case 'get':
        getUser();
        break;
    case 'create':
        createUser();
        break;
    case 'update':
        updateUser();
        break;
    case 'delete':
        deleteUser();
        break;
    case 'toggle_status':
        toggleStatus();
        break;
    case 'batch_status':
        batchStatus();
        break;
    case 'batch_delete':
        batchDelete();
        break;
    default:
        jsonError('未知操作');
}

/**
 * 获取用户列表
 */
function getList() {
    $db = new Database();
    
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = max(1, min(100, intval($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    
    $keyword = clean_input($_GET['keyword'] ?? '');
    $status = $_GET['status'] ?? '';
    
    $where = '1=1';
    $params = [];
    
    if (!empty($keyword)) {
        $where .= ' AND (username LIKE ? OR nickname LIKE ? OR email LIKE ? OR phone LIKE ?)';
        $searchKey = "%{$keyword}%";
        $params = array_merge($params, [$searchKey, $searchKey, $searchKey, $searchKey]);
    }
    
    if ($status !== '') {
        $where .= ' AND status = ?';
        $params[] = intval($status);
    }
    
    // 获取总数
    $total = $db->fetchOne("SELECT COUNT(*) as cnt FROM users WHERE {$where}", $params)['cnt'];
    
    // 获取列表
    $users = $db->fetchAll(
        "SELECT id, username, nickname, email, phone, avatar, balance, points, status, last_login, last_ip, created_at 
         FROM users WHERE {$where} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}",
        $params
    );
    
    jsonSuccess('获取成功', [
        'list' => $users,
        'total' => intval($total),
        'page' => $page,
        'limit' => $limit,
        'pages' => ceil($total / $limit)
    ]);
}

/**
 * 获取单个用户
 */
function getUser() {
    $id = intval($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonError('用户ID无效');
    }
    
    $db = new Database();
    $user = $db->fetchOne(
        "SELECT id, username, nickname, email, phone, avatar, invite_code, inviter_id, balance, points, status, last_login, last_ip, created_at 
         FROM users WHERE id = ?",
        [$id]
    );
    
    if (!$user) {
        jsonError('用户不存在');
    }
    
    jsonSuccess('获取成功', $user);
}

/**
 * 创建用户
 */
function createUser() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $username = clean_input($input['username'] ?? '');
    $password = $input['password'] ?? '';
    $nickname = clean_input($input['nickname'] ?? '');
    $email = clean_input($input['email'] ?? '');
    $phone = clean_input($input['phone'] ?? '');
    $status = intval($input['status'] ?? 1);
    
    // 验证
    if (empty($username)) {
        jsonError('用户名不能为空');
    }
    if (strlen($username) < 3 || strlen($username) > 50) {
        jsonError('用户名长度应为3-50个字符');
    }
    if (empty($password)) {
        jsonError('密码不能为空');
    }
    if (strlen($password) < 6) {
        jsonError('密码长度不能少于6位');
    }
    
    $db = new Database();
    
    // 检查用户名是否存在
    if ($db->fetchOne("SELECT id FROM users WHERE username = ?", [$username])) {
        jsonError('用户名已存在');
    }
    
    // 检查手机号是否存在
    if (!empty($phone) && $db->fetchOne("SELECT id FROM users WHERE phone = ?", [$phone])) {
        jsonError('手机号已被使用');
    }
    
    // 生成邀请码
    $inviteCode = generateInviteCode($db);
    
    // 插入数据
    $db->query(
        "INSERT INTO users (username, password, nickname, email, phone, invite_code, status, created_at) 
         VALUES (?, ?, ?, ?, ?, ?, ?, NOW())",
        [$username, $password, $nickname, $email ?: null, $phone ?: null, $inviteCode, $status]
    );
    
    jsonSuccess('用户创建成功');
}

/**
 * 更新用户
 */
function updateUser() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $id = intval($input['id'] ?? 0);
    if ($id <= 0) {
        jsonError('用户ID无效');
    }
    
    $db = new Database();
    
    // 检查用户是否存在
    $user = $db->fetchOne("SELECT id FROM users WHERE id = ?", [$id]);
    if (!$user) {
        jsonError('用户不存在');
    }
    
    $username = clean_input($input['username'] ?? '');
    $nickname = clean_input($input['nickname'] ?? '');
    $email = clean_input($input['email'] ?? '');
    $phone = clean_input($input['phone'] ?? '');
    $password = $input['password'] ?? '';
    $balance = floatval($input['balance'] ?? 0);
    $points = intval($input['points'] ?? 0);
    $status = intval($input['status'] ?? 1);
    
    // 验证
    if (empty($username)) {
        jsonError('用户名不能为空');
    }
    
    // 检查用户名是否被其他用户使用
    if ($db->fetchOne("SELECT id FROM users WHERE username = ? AND id != ?", [$username, $id])) {
        jsonError('用户名已被使用');
    }
    
    // 检查手机号是否被其他用户使用
    if (!empty($phone) && $db->fetchOne("SELECT id FROM users WHERE phone = ? AND id != ?", [$phone, $id])) {
        jsonError('手机号已被使用');
    }
    
    // 构建更新SQL
    $sql = "UPDATE users SET username = ?, nickname = ?, email = ?, phone = ?, balance = ?, points = ?, status = ?";
    $params = [$username, $nickname, $email ?: null, $phone ?: null, $balance, $points, $status];
    
    // 如果提供了新密码则更新
    if (!empty($password)) {
        if (strlen($password) < 6) {
            jsonError('密码长度不能少于6位');
        }
        $sql .= ", password = ?";
        $params[] = $password;
    }
    
    $sql .= " WHERE id = ?";
    $params[] = $id;
    
    $db->query($sql, $params);
    
    jsonSuccess('用户更新成功');
}

/**
 * 删除用户
 */
function deleteUser() {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? 0);
    
    if ($id <= 0) {
        jsonError('用户ID无效');
    }
    
    $db = new Database();
    
    // 检查用户是否存在
    if (!$db->fetchOne("SELECT id FROM users WHERE id = ?", [$id])) {
        jsonError('用户不存在');
    }
    
    $db->query("DELETE FROM users WHERE id = ?", [$id]);
    
    jsonSuccess('用户删除成功');
}

/**
 * 切换用户状态
 */
function toggleStatus() {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? 0);
    
    if ($id <= 0) {
        jsonError('用户ID无效');
    }
    
    $db = new Database();
    
    $user = $db->fetchOne("SELECT id, status FROM users WHERE id = ?", [$id]);
    if (!$user) {
        jsonError('用户不存在');
    }
    
    $newStatus = $user['status'] == 1 ? 0 : 1;
    $db->query("UPDATE users SET status = ? WHERE id = ?", [$newStatus, $id]);
    
    jsonSuccess($newStatus == 1 ? '用户已启用' : '用户已禁用', ['status' => $newStatus]);
}

/**
 * 生成唯一邀请码
 */
function generateInviteCode($db) {
    do {
        $code = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
        $exists = $db->fetchOne("SELECT id FROM users WHERE invite_code = ?", [$code]);
    } while ($exists);
    return $code;
}

/**
 * 批量修改状态
 */
function batchStatus() {
    $input = json_decode(file_get_contents('php://input'), true);
    $ids = $input['ids'] ?? [];
    $status = intval($input['status'] ?? 0);
    
    if (empty($ids) || !is_array($ids)) {
        jsonError('请选择要操作的用户');
    }
    
    // 过滤有效ID
    $ids = array_filter(array_map('intval', $ids), function($id) {
        return $id > 0;
    });
    
    if (empty($ids)) {
        jsonError('请选择有效的用户');
    }
    
    $db = new Database();
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $db->query("UPDATE users SET status = ? WHERE id IN ({$placeholders})", array_merge([$status], $ids));
    
    $statusText = $status == 1 ? '启用' : '禁用';
    jsonSuccess("成功{$statusText} " . count($ids) . " 个用户");
}

/**
 * 批量删除
 */
function batchDelete() {
    $input = json_decode(file_get_contents('php://input'), true);
    $ids = $input['ids'] ?? [];
    
    if (empty($ids) || !is_array($ids)) {
        jsonError('请选择要删除的用户');
    }
    
    // 过滤有效ID
    $ids = array_filter(array_map('intval', $ids), function($id) {
        return $id > 0;
    });
    
    if (empty($ids)) {
        jsonError('请选择有效的用户');
    }
    
    $db = new Database();
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $db->query("DELETE FROM users WHERE id IN ({$placeholders})", $ids);
    
    jsonSuccess("成功删除 " . count($ids) . " 个用户");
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
