<?php
/**
 * 邀请码管理 API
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
        getOne();
        break;
    case 'create':
        create();
        break;
    case 'update':
        update();
        break;
    case 'delete':
        delete();
        break;
    case 'batch_create':
        batchCreate();
        break;
    case 'batch_status':
        batchStatus();
        break;
    case 'batch_delete':
        batchDelete();
        break;
    case 'toggle_status':
        toggleStatus();
        break;
    case 'use_logs':
        getUseLogs();
        break;
    default:
        jsonError('未知操作');
}

/**
 * 获取列表
 */
function getList() {
    $db = new Database();
    
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = max(1, min(100, intval($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    
    $keyword = clean_input($_GET['keyword'] ?? '');
    $status = $_GET['status'] ?? '';
    $type = $_GET['type'] ?? '';
    
    $where = '1=1';
    $params = [];
    
    if (!empty($keyword)) {
        $where .= ' AND (ic.code LIKE ? OR ic.remark LIKE ?)';
        $params[] = "%{$keyword}%";
        $params[] = "%{$keyword}%";
    }
    
    if ($status !== '') {
        $where .= ' AND ic.status = ?';
        $params[] = intval($status);
    }
    
    if ($type !== '') {
        $where .= ' AND ic.type = ?';
        $params[] = intval($type);
    }
    
    $total = $db->fetchOne("SELECT COUNT(*) as cnt FROM invite_codes ic WHERE {$where}", $params)['cnt'];
    
    // 查询列表，对于一次性邀请码关联查询使用者
    $list = $db->fetchAll(
        "SELECT ic.*, 
                (SELECT u.username FROM invite_code_logs icl 
                 LEFT JOIN users u ON icl.user_id = u.id 
                 WHERE icl.invite_code_id = ic.id LIMIT 1) as used_by_username
         FROM invite_codes ic 
         WHERE {$where} 
         ORDER BY ic.id DESC 
         LIMIT {$limit} OFFSET {$offset}",
        $params
    );
    
    jsonSuccess('获取成功', [
        'list' => $list,
        'total' => intval($total),
        'page' => $page,
        'limit' => $limit,
        'pages' => ceil($total / $limit)
    ]);
}

/**
 * 获取单个
 */
function getOne() {
    $id = intval($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonError('ID无效');
    }
    
    $db = new Database();
    $item = $db->fetchOne("SELECT * FROM invite_codes WHERE id = ?", [$id]);
    
    if (!$item) {
        jsonError('邀请码不存在');
    }
    
    jsonSuccess('获取成功', $item);
}

/**
 * 创建
 */
function create() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $code = strtoupper(clean_input($input['code'] ?? ''));
    $type = intval($input['type'] ?? 1);
    $maxUses = intval($input['max_uses'] ?? 1);
    $rewardPoints = intval($input['reward_points'] ?? 0);
    $rewardBalance = floatval($input['reward_balance'] ?? 0);
    $expireAt = clean_input($input['expire_at'] ?? '');
    $status = intval($input['status'] ?? 1);
    $remark = clean_input($input['remark'] ?? '');
    
    // 自动生成邀请码
    if (empty($code)) {
        $code = generateCode();
    }
    
    // 验证
    if (strlen($code) < 4 || strlen($code) > 32) {
        jsonError('邀请码长度应为4-32个字符');
    }
    
    if ($type == 1) {
        $maxUses = 1;
    } elseif ($maxUses < 1) {
        $maxUses = 1;
    }
    
    $db = new Database();
    
    // 检查是否存在
    if ($db->fetchOne("SELECT id FROM invite_codes WHERE code = ?", [$code])) {
        jsonError('邀请码已存在');
    }
    
    $db->query(
        "INSERT INTO invite_codes (code, type, max_uses, reward_points, reward_balance, expire_at, status, remark, created_by) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
            $code, 
            $type, 
            $maxUses, 
            $rewardPoints, 
            $rewardBalance, 
            $expireAt ?: null, 
            $status, 
            $remark ?: null,
            $_SESSION['admin_id'] ?? null
        ]
    );
    
    jsonSuccess('创建成功');
}

/**
 * 更新
 */
function update() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $id = intval($input['id'] ?? 0);
    if ($id <= 0) {
        jsonError('ID无效');
    }
    
    $db = new Database();
    
    if (!$db->fetchOne("SELECT id FROM invite_codes WHERE id = ?", [$id])) {
        jsonError('邀请码不存在');
    }
    
    $type = intval($input['type'] ?? 1);
    $maxUses = intval($input['max_uses'] ?? 1);
    $rewardPoints = intval($input['reward_points'] ?? 0);
    $rewardBalance = floatval($input['reward_balance'] ?? 0);
    $expireAt = clean_input($input['expire_at'] ?? '');
    $status = intval($input['status'] ?? 1);
    $remark = clean_input($input['remark'] ?? '');
    
    if ($type == 1) {
        $maxUses = 1;
    }
    
    $db->query(
        "UPDATE invite_codes SET type = ?, max_uses = ?, reward_points = ?, reward_balance = ?, 
         expire_at = ?, status = ?, remark = ? WHERE id = ?",
        [$type, $maxUses, $rewardPoints, $rewardBalance, $expireAt ?: null, $status, $remark ?: null, $id]
    );
    
    jsonSuccess('更新成功');
}

/**
 * 删除
 */
function delete() {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? 0);
    
    if ($id <= 0) {
        jsonError('ID无效');
    }
    
    $db = new Database();
    $db->query("DELETE FROM invite_codes WHERE id = ?", [$id]);
    
    jsonSuccess('删除成功');
}

/**
 * 批量生成
 */
function batchCreate() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $count = intval($input['count'] ?? 10);
    $type = intval($input['type'] ?? 1);
    $maxUses = intval($input['max_uses'] ?? 1);
    $rewardPoints = intval($input['reward_points'] ?? 0);
    $rewardBalance = floatval($input['reward_balance'] ?? 0);
    $expireAt = clean_input($input['expire_at'] ?? '');
    
    if ($count < 1 || $count > 100) {
        jsonError('数量应在1-100之间');
    }
    
    if ($type == 1) {
        $maxUses = 1;
    } elseif ($maxUses < 1) {
        $maxUses = 1;
    }
    
    $db = new Database();
    $created = 0;
    
    for ($i = 0; $i < $count; $i++) {
        $code = generateCode();
        
        // 确保唯一
        $attempts = 0;
        while ($db->fetchOne("SELECT id FROM invite_codes WHERE code = ?", [$code]) && $attempts < 10) {
            $code = generateCode();
            $attempts++;
        }
        
        if ($attempts >= 10) continue;
        
        $db->query(
            "INSERT INTO invite_codes (code, type, max_uses, reward_points, reward_balance, expire_at, status, created_by) 
             VALUES (?, ?, ?, ?, ?, ?, 1, ?)",
            [
                $code, 
                $type, 
                $maxUses, 
                $rewardPoints, 
                $rewardBalance, 
                $expireAt ?: null,
                $_SESSION['admin_id'] ?? null
            ]
        );
        $created++;
    }
    
    jsonSuccess("成功生成 {$created} 个邀请码");
}

/**
 * 批量修改状态
 */
function batchStatus() {
    $input = json_decode(file_get_contents('php://input'), true);
    $ids = $input['ids'] ?? [];
    $status = intval($input['status'] ?? 0);
    
    if (empty($ids) || !is_array($ids)) {
        jsonError('请选择要操作的邀请码');
    }
    
    $ids = array_filter(array_map('intval', $ids), function($id) { return $id > 0; });
    if (empty($ids)) {
        jsonError('请选择有效的邀请码');
    }
    
    $db = new Database();
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $db->query("UPDATE invite_codes SET status = ? WHERE id IN ({$placeholders})", array_merge([$status], $ids));
    
    jsonSuccess('操作成功');
}

/**
 * 切换状态
 */
function toggleStatus() {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? 0);
    
    if ($id <= 0) {
        jsonError('ID无效');
    }
    
    $db = new Database();
    $item = $db->fetchOne("SELECT id, status FROM invite_codes WHERE id = ?", [$id]);
    
    if (!$item) {
        jsonError('邀请码不存在');
    }
    
    $newStatus = $item['status'] == 1 ? 0 : 1;
    $db->query("UPDATE invite_codes SET status = ? WHERE id = ?", [$newStatus, $id]);
    
    jsonSuccess($newStatus == 1 ? '已启用' : '已禁用');
}

/**
 * 批量删除
 */
function batchDelete() {
    $input = json_decode(file_get_contents('php://input'), true);
    $ids = $input['ids'] ?? [];
    
    if (empty($ids) || !is_array($ids)) {
        jsonError('请选择要删除的邀请码');
    }
    
    $ids = array_filter(array_map('intval', $ids), function($id) { return $id > 0; });
    if (empty($ids)) {
        jsonError('请选择有效的邀请码');
    }
    
    $db = new Database();
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $db->query("DELETE FROM invite_codes WHERE id IN ({$placeholders})", $ids);
    
    jsonSuccess("成功删除 " . count($ids) . " 个邀请码");
}

/**
 * 生成邀请码
 */
function generateCode() {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $code = '';
    for ($i = 0; $i < 8; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $code;
}

/**
 * 获取使用记录
 */
function getUseLogs() {
    $id = intval($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonError('ID无效');
    }
    
    $db = new Database();
    
    $logs = $db->fetchAll(
        "SELECT icl.*, u.username 
         FROM invite_code_logs icl 
         LEFT JOIN users u ON icl.user_id = u.id 
         WHERE icl.invite_code_id = ? 
         ORDER BY icl.created_at DESC 
         LIMIT 100",
        [$id]
    );
    
    jsonSuccess('获取成功', $logs);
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
