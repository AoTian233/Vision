<?php
/**
 * 临时邮箱配置 API
 */
require_once '../common/init.php';
header('Content-Type: application/json; charset=utf-8');

// 检查登录
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => '请先登录']);
    exit;
}

$db = new Database();
$action = $_GET['a'] ?? '';

switch ($action) {
    case 'save_settings':
        // 保存设置
        $input = json_decode(file_get_contents('php://input'), true);
        
        $settings = [];
        
        // 价格设置
        if (isset($input['price_1h'])) {
            $settings['price_1h'] = floatval($input['price_1h']);
        }
        if (isset($input['price_24h'])) {
            $settings['price_24h'] = floatval($input['price_24h']);
        }
        if (isset($input['price_3d'])) {
            $settings['price_3d'] = floatval($input['price_3d']);
        }
        if (isset($input['price_forever'])) {
            $settings['price_forever'] = floatval($input['price_forever']);
        }
        
        // API 密钥设置
        if (isset($input['api_secret'])) {
            $settings['api_secret'] = trim($input['api_secret']);
        }
        
        if (empty($settings)) {
            echo json_encode(['success' => false, 'message' => '没有要保存的设置']);
            exit;
        }
        
        try {
            foreach ($settings as $key => $value) {
                $exists = $db->fetchOne("SELECT id FROM tempmail_config WHERE `key` = ?", [$key]);
                if ($exists) {
                    $db->query("UPDATE tempmail_config SET `value` = ? WHERE `key` = ?", [$value, $key]);
                } else {
                    $db->query("INSERT INTO tempmail_config (`key`, `value`) VALUES (?, ?)", [$key, $value]);
                }
            }
            echo json_encode(['success' => true, 'message' => '保存成功']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => '保存失败：' . $e->getMessage()]);
        }
        break;
        
    case 'add_domain':
        // 添加域名后缀
        $input = json_decode(file_get_contents('php://input'), true);
        
        $domain = trim($input['domain'] ?? '');
        
        // 去掉开头的@
        $domain = ltrim($domain, '@');
        
        if (empty($domain)) {
            echo json_encode(['success' => false, 'message' => '请输入域名后缀']);
            exit;
        }
        
        // 验证域名格式
        if (!preg_match('/^[a-zA-Z0-9]([a-zA-Z0-9-]*[a-zA-Z0-9])?(\.[a-zA-Z0-9]([a-zA-Z0-9-]*[a-zA-Z0-9])?)*\.[a-zA-Z]{2,}$/', $domain)) {
            echo json_encode(['success' => false, 'message' => '域名格式不正确']);
            exit;
        }
        
        // 检查是否已存在
        $exists = $db->fetchOne("SELECT id FROM tempmail_domains WHERE domain = ?", [$domain]);
        if ($exists) {
            echo json_encode(['success' => false, 'message' => '该域名后缀已存在']);
            exit;
        }
        
        try {
            $db->query(
                "INSERT INTO tempmail_domains (domain, status, created_at) VALUES (?, 1, NOW())",
                [$domain]
            );
            echo json_encode(['success' => true, 'message' => '添加成功']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => '添加失败：' . $e->getMessage()]);
        }
        break;
        
    case 'toggle_domain':
        // 切换域名状态
        $input = json_decode(file_get_contents('php://input'), true);
        
        $id = intval($input['id'] ?? 0);
        $status = intval($input['status'] ?? 0);
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => '参数错误']);
            exit;
        }
        
        try {
            $db->query("UPDATE tempmail_domains SET status = ? WHERE id = ?", [$status, $id]);
            echo json_encode(['success' => true, 'message' => '操作成功']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => '操作失败：' . $e->getMessage()]);
        }
        break;
        
    case 'delete_domain':
        // 删除域名
        $input = json_decode(file_get_contents('php://input'), true);
        
        $id = intval($input['id'] ?? 0);
        
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => '参数错误']);
            exit;
        }
        
        try {
            $db->query("DELETE FROM tempmail_domains WHERE id = ?", [$id]);
            echo json_encode(['success' => true, 'message' => '删除成功']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => '删除失败：' . $e->getMessage()]);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => '未知操作']);
}
