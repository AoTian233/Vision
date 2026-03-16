<?php
/**
 * 卡密管理 API
 */
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../../core/config.php';
require_once '../../core/db.php';
require_once '../common/functions.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    jsonError('请先登录', 401);
}

$action = $_GET['a'] ?? '';

switch ($action) {
    case 'list': getList(); break;
    case 'get': getOne(); break;
    case 'create': create(); break;
    case 'update': update(); break;
    case 'delete': delete(); break;
    case 'batch_create': batchCreate(); break;
    case 'batch_status': batchStatus(); break;
    case 'batch_delete': batchDelete(); break;
    case 'toggle_status': toggleStatus(); break;
    case 'use_logs': getUseLogs(); break;
    default: jsonError('未知操作');
}

function getList() {
    $db = new Database();
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = max(1, min(100, intval($_GET['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    
    $keyword = clean_input($_GET['keyword'] ?? '');
    $status = $_GET['status'] ?? '';
    $cardType = $_GET['card_type'] ?? '';
    
    $where = '1=1';
    $params = [];
    
    if (!empty($keyword)) {
        $where .= ' AND (rc.card_no LIKE ? OR rc.remark LIKE ?)';
        $params[] = "%{$keyword}%";
        $params[] = "%{$keyword}%";
    }
    if ($status !== '') {
        $where .= ' AND rc.status = ?';
        $params[] = intval($status);
    }
    if ($cardType !== '') {
        $where .= ' AND rc.card_type = ?';
        $params[] = intval($cardType);
    }

    $total = $db->fetchOne("SELECT COUNT(*) as cnt FROM recharge_cards rc WHERE {$where}", $params)['cnt'];
    
    // 查询列表，关联查询最近使用者
    $list = $db->fetchAll(
        "SELECT rc.*, 
                (SELECT u.username FROM recharge_card_logs rcl 
                 LEFT JOIN users u ON rcl.user_id = u.id 
                 WHERE rcl.card_id = rc.id ORDER BY rcl.created_at DESC LIMIT 1) as used_by_username
         FROM recharge_cards rc 
         WHERE {$where} 
         ORDER BY rc.id DESC 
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

function getOne() {
    $id = intval($_GET['id'] ?? 0);
    if ($id <= 0) jsonError('ID无效');
    
    $db = new Database();
    $item = $db->fetchOne("SELECT * FROM recharge_cards WHERE id = ?", [$id]);
    if (!$item) jsonError('卡密不存在');
    
    jsonSuccess('获取成功', $item);
}

function create() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $cardNo = strtoupper(clean_input($input['card_no'] ?? ''));
    $cardType = intval($input['card_type'] ?? 1);
    $useType = intval($input['use_type'] ?? 1);
    $maxUses = intval($input['max_uses'] ?? 1);
    $balance = floatval($input['balance'] ?? 0);
    $points = intval($input['points'] ?? 0);
    $expireAt = clean_input($input['expire_at'] ?? '');
    $status = intval($input['status'] ?? 0);
    $remark = clean_input($input['remark'] ?? '');
    
    if (empty($cardNo)) $cardNo = generateCardNo();
    
    // 一次性卡密固定为1次
    if ($useType == 1) {
        $maxUses = 1;
    } elseif ($maxUses < 1) {
        $maxUses = 1;
    }
    
    $db = new Database();
    if ($db->fetchOne("SELECT id FROM recharge_cards WHERE card_no = ?", [$cardNo])) {
        jsonError('卡密号已存在');
    }
    
    $db->query(
        "INSERT INTO recharge_cards (card_no, card_type, use_type, max_uses, balance, points, expire_at, status, remark, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [$cardNo, $cardType, $useType, $maxUses, $balance, $points, $expireAt ?: null, $status, $remark ?: null, $_SESSION['admin_id'] ?? null]
    );
    
    jsonSuccess('创建成功');
}

function update() {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? 0);
    if ($id <= 0) jsonError('ID无效');
    
    $db = new Database();
    $item = $db->fetchOne("SELECT * FROM recharge_cards WHERE id = ?", [$id]);
    if (!$item) jsonError('卡密不存在');
    if ($item['status'] == 1) jsonError('已使用完的卡密不能修改');
    
    $cardType = intval($input['card_type'] ?? 1);
    $useType = intval($input['use_type'] ?? 1);
    $maxUses = intval($input['max_uses'] ?? 1);
    $balance = floatval($input['balance'] ?? 0);
    $points = intval($input['points'] ?? 0);
    $expireAt = clean_input($input['expire_at'] ?? '');
    $status = intval($input['status'] ?? 0);
    $remark = clean_input($input['remark'] ?? '');
    
    // 一次性卡密固定为1次
    if ($useType == 1) {
        $maxUses = 1;
    } elseif ($maxUses < 1) {
        $maxUses = 1;
    }
    
    $db->query(
        "UPDATE recharge_cards SET card_type = ?, use_type = ?, max_uses = ?, balance = ?, points = ?, expire_at = ?, status = ?, remark = ? WHERE id = ?",
        [$cardType, $useType, $maxUses, $balance, $points, $expireAt ?: null, $status, $remark ?: null, $id]
    );
    
    jsonSuccess('更新成功');
}

function delete() {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? 0);
    if ($id <= 0) jsonError('ID无效');
    
    $db = new Database();
    $db->query("DELETE FROM recharge_cards WHERE id = ?", [$id]);
    jsonSuccess('删除成功');
}

function batchCreate() {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $count = intval($input['count'] ?? 10);
    $cardType = intval($input['card_type'] ?? 1);
    $useType = intval($input['use_type'] ?? 1);
    $maxUses = intval($input['max_uses'] ?? 1);
    $balance = floatval($input['balance'] ?? 0);
    $points = intval($input['points'] ?? 0);
    $expireAt = clean_input($input['expire_at'] ?? '');
    
    if ($count < 1 || $count > 100) jsonError('数量应在1-100之间');
    
    // 一次性卡密固定为1次
    if ($useType == 1) {
        $maxUses = 1;
    } elseif ($maxUses < 1) {
        $maxUses = 1;
    }
    
    $db = new Database();
    $batchNo = date('YmdHis') . rand(1000, 9999);
    $created = 0;
    
    for ($i = 0; $i < $count; $i++) {
        $cardNo = generateCardNo();
        $attempts = 0;
        while ($db->fetchOne("SELECT id FROM recharge_cards WHERE card_no = ?", [$cardNo]) && $attempts < 10) {
            $cardNo = generateCardNo();
            $attempts++;
        }
        if ($attempts >= 10) continue;
        
        $db->query(
            "INSERT INTO recharge_cards (card_no, card_type, use_type, max_uses, balance, points, expire_at, status, batch_no, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?)",
            [$cardNo, $cardType, $useType, $maxUses, $balance, $points, $expireAt ?: null, $batchNo, $_SESSION['admin_id'] ?? null]
        );
        $created++;
    }
    
    jsonSuccess("成功生成 {$created} 张卡密");
}

function batchStatus() {
    $input = json_decode(file_get_contents('php://input'), true);
    $ids = $input['ids'] ?? [];
    $status = intval($input['status'] ?? 0);
    
    if (empty($ids) || !is_array($ids)) jsonError('请选择要操作的卡密');
    $ids = array_filter(array_map('intval', $ids), function($id) { return $id > 0; });
    if (empty($ids)) jsonError('请选择有效的卡密');
    
    $db = new Database();
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $db->query("UPDATE recharge_cards SET status = ? WHERE id IN ({$placeholders}) AND status != 1", array_merge([$status], $ids));
    
    jsonSuccess('操作成功');
}

function batchDelete() {
    $input = json_decode(file_get_contents('php://input'), true);
    $ids = $input['ids'] ?? [];
    
    if (empty($ids) || !is_array($ids)) jsonError('请选择要删除的卡密');
    $ids = array_filter(array_map('intval', $ids), function($id) { return $id > 0; });
    if (empty($ids)) jsonError('请选择有效的卡密');
    
    $db = new Database();
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $db->query("DELETE FROM recharge_cards WHERE id IN ({$placeholders})", $ids);
    
    jsonSuccess("成功删除 " . count($ids) . " 张卡密");
}

function toggleStatus() {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = intval($input['id'] ?? 0);
    $status = intval($input['status'] ?? 0);
    
    if ($id <= 0) jsonError('ID无效');
    
    $db = new Database();
    $item = $db->fetchOne("SELECT status FROM recharge_cards WHERE id = ?", [$id]);
    if (!$item) jsonError('卡密不存在');
    if ($item['status'] == 1) jsonError('已使用的卡密不能修改状态');
    
    $db->query("UPDATE recharge_cards SET status = ? WHERE id = ?", [$status, $id]);
    
    jsonSuccess($status == 0 ? '已启用' : '已禁用');
}

function generateCardNo() {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $code = '';
    for ($i = 0; $i < 16; $i++) {
        if ($i > 0 && $i % 4 === 0) $code .= '-';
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
        "SELECT rcl.*, u.username 
         FROM recharge_card_logs rcl 
         LEFT JOIN users u ON rcl.user_id = u.id 
         WHERE rcl.card_id = ? 
         ORDER BY rcl.created_at DESC 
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
