<?php
/**
 * 小红书作品 API
 */
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../core/config.php';
require_once __DIR__ . '/../../../core/db.php';

// 检查登录
if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => '请先登录']);
    exit;
}

$db = new Database();
$userId = $_SESSION['user_id'];
$action = $_GET['a'] ?? '';

switch ($action) {
    case 'list':
        // 获取作品列表
        $works = $db->fetchAll(
            "SELECT * FROM xhs_works WHERE user_id = ? ORDER BY created_at DESC",
            [$userId]
        );
        echo json_encode(['success' => true, 'data' => $works]);
        break;
        
    case 'get':
        // 获取单个作品
        $id = intval($_GET['id'] ?? 0);
        $work = $db->fetchOne(
            "SELECT * FROM xhs_works WHERE id = ? AND user_id = ?",
            [$id, $userId]
        );
        if ($work) {
            echo json_encode(['success' => true, 'data' => $work]);
        } else {
            echo json_encode(['success' => false, 'message' => '作品不存在']);
        }
        break;
        
    case 'create':
        // 创建作品（第一步）
        $input = json_decode(file_get_contents('php://input'), true);
        
        $imageCount = intval($input['image_count'] ?? 4);
        $imageRatio = trim($input['image_ratio'] ?? '3:4');
        $imageQuality = trim($input['image_quality'] ?? '1k');
        $refImages = $input['ref_images'] ?? [];
        $description = trim($input['description'] ?? '');
        
        if (empty($description)) {
            echo json_encode(['success' => false, 'message' => '请输入创作需求描述']);
            exit;
        }
        
        // 验证参数
        if ($imageCount < 1 || $imageCount > 9) $imageCount = 4;
        
        $allowedRatios = ['1:1', '3:4', '4:3', '9:16'];
        if (!in_array($imageRatio, $allowedRatios)) $imageRatio = '3:4';
        
        $allowedQualities = ['1k', '2k'];
        if (!in_array($imageQuality, $allowedQualities)) $imageQuality = '1k';
        
        // 初始化分镜数组
        $storyboards = array_fill(0, $imageCount, '');
        
        $result = $db->insert('xhs_works', [
            'user_id' => $userId,
            'title' => '',
            'description' => $description,
            'content' => '',
            'image_count' => $imageCount,
            'image_ratio' => $imageRatio,
            'image_quality' => $imageQuality,
            'ref_images' => json_encode($refImages),
            'images' => '[]',
            'topics' => '[]',
            'storyboards' => json_encode($storyboards),
            'step' => 1,
            'status' => 'draft',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => '创建成功', 'data' => ['id' => $result]]);
        } else {
            $error = $db->getLastError();
            echo json_encode(['success' => false, 'message' => '创建失败：' . ($error ?: '未知错误，请确认 xhs_works 表已创建')]);
        }
        break;

    case 'update_step1':
        // 更新第一步数据
        $input = json_decode(file_get_contents('php://input'), true);
        
        $id = intval($input['id'] ?? 0);
        $imageCount = intval($input['image_count'] ?? 4);
        $imageRatio = trim($input['image_ratio'] ?? '3:4');
        $imageQuality = trim($input['image_quality'] ?? '1k');
        $refImages = $input['ref_images'] ?? [];
        $description = trim($input['description'] ?? '');
        
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => '参数错误']);
            exit;
        }
        
        if (empty($description)) {
            echo json_encode(['success' => false, 'message' => '请输入创作需求描述']);
            exit;
        }
        
        // 检查作品是否属于当前用户
        $work = $db->fetchOne(
            "SELECT * FROM xhs_works WHERE id = ? AND user_id = ?",
            [$id, $userId]
        );
        
        if (!$work) {
            echo json_encode(['success' => false, 'message' => '作品不存在']);
            exit;
        }
        
        // 验证参数
        if ($imageCount < 1 || $imageCount > 9) $imageCount = 4;
        
        $allowedRatios = ['1:1', '3:4', '4:3', '9:16'];
        if (!in_array($imageRatio, $allowedRatios)) $imageRatio = '3:4';
        
        $allowedQualities = ['1k', '2k'];
        if (!in_array($imageQuality, $allowedQualities)) $imageQuality = '1k';
        
        // 如果图片数量变化，调整分镜数组
        $storyboards = json_decode($work['storyboards'] ?: '[]', true);
        while (count($storyboards) < $imageCount) {
            $storyboards[] = '';
        }
        $storyboards = array_slice($storyboards, 0, $imageCount);
        
        $result = $db->update('xhs_works', [
            'description' => $description,
            'image_count' => $imageCount,
            'image_ratio' => $imageRatio,
            'image_quality' => $imageQuality,
            'ref_images' => json_encode($refImages),
            'storyboards' => json_encode($storyboards),
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$id]);
        
        if ($result !== false) {
            echo json_encode(['success' => true, 'message' => '更新成功']);
        } else {
            echo json_encode(['success' => false, 'message' => '更新失败']);
        }
        break;
        
    case 'update_step2':
        // 更新第二步数据（创作方案）
        $input = json_decode(file_get_contents('php://input'), true);
        
        $id = intval($input['id'] ?? 0);
        $title = trim($input['title'] ?? '');
        $content = trim($input['content'] ?? '');
        $topics = $input['topics'] ?? [];
        $storyboards = $input['storyboards'] ?? [];
        
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => '参数错误']);
            exit;
        }
        
        if (empty($title)) {
            echo json_encode(['success' => false, 'message' => '请输入标题']);
            exit;
        }
        
        if (empty($content)) {
            echo json_encode(['success' => false, 'message' => '请输入文案内容']);
            exit;
        }
        
        // 检查作品是否属于当前用户
        $work = $db->fetchOne(
            "SELECT id FROM xhs_works WHERE id = ? AND user_id = ?",
            [$id, $userId]
        );
        
        if (!$work) {
            echo json_encode(['success' => false, 'message' => '作品不存在']);
            exit;
        }
        
        // 限制标题长度
        $title = mb_substr($title, 0, 20);
        // 限制内容长度
        $content = mb_substr($content, 0, 1000);
        
        $result = $db->update('xhs_works', [
            'title' => $title,
            'content' => $content,
            'topics' => json_encode($topics),
            'storyboards' => json_encode($storyboards),
            'step' => 2,
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$id]);
        
        if ($result !== false) {
            echo json_encode(['success' => true, 'message' => '保存成功']);
        } else {
            echo json_encode(['success' => false, 'message' => '保存失败']);
        }
        break;
    
    case 'complete':
        // 完成作品（第三步）
        $input = json_decode(file_get_contents('php://input'), true);
        
        $id = intval($input['id'] ?? 0);
        $images = $input['images'] ?? [];
        $storyboards = $input['storyboards'] ?? [];
        
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => '参数错误']);
            exit;
        }
        
        // 检查作品是否属于当前用户
        $work = $db->fetchOne(
            "SELECT id FROM xhs_works WHERE id = ? AND user_id = ?",
            [$id, $userId]
        );
        
        if (!$work) {
            echo json_encode(['success' => false, 'message' => '作品不存在']);
            exit;
        }
        
        $result = $db->update('xhs_works', [
            'images' => json_encode($images),
            'storyboards' => json_encode($storyboards),
            'step' => 3,
            'status' => 'completed',
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$id]);
        
        if ($result !== false) {
            echo json_encode(['success' => true, 'message' => '作品已完成']);
        } else {
            echo json_encode(['success' => false, 'message' => '保存失败']);
        }
        break;
        
    case 'delete':
        // 删除作品
        $input = json_decode(file_get_contents('php://input'), true);
        $id = intval($input['id'] ?? 0);
        
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => '参数错误']);
            exit;
        }
        
        // 检查作品是否属于当前用户
        $work = $db->fetchOne(
            "SELECT id FROM xhs_works WHERE id = ? AND user_id = ?",
            [$id, $userId]
        );
        
        if (!$work) {
            echo json_encode(['success' => false, 'message' => '作品不存在']);
            exit;
        }
        
        $result = $db->delete('xhs_works', 'id = ?', [$id]);
        
        if ($result) {
            echo json_encode(['success' => true, 'message' => '删除成功']);
        } else {
            echo json_encode(['success' => false, 'message' => '删除失败']);
        }
        break;
        
    case 'upload':
        // 上传图片
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => '上传失败']);
            exit;
        }
        
        $file = $_FILES['file'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        
        if (!in_array($file['type'], $allowedTypes)) {
            echo json_encode(['success' => false, 'message' => '不支持的图片格式']);
            exit;
        }
        
        if ($file['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => '图片大小不能超过5MB']);
            exit;
        }
        
        // 生成文件名
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $type = $_POST['type'] ?? 'work';
        $filename = 'xhs_' . $type . '_' . $userId . '_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
        
        // 使用用户专属目录
        $uploadDir = __DIR__ . '/../../uploads/xiaohongshu/users/' . $userId . '/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $targetPath = $uploadDir . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            $url = '/user/uploads/xiaohongshu/users/' . $userId . '/' . $filename;
            echo json_encode(['success' => true, 'data' => ['url' => $url]]);
        } else {
            echo json_encode(['success' => false, 'message' => '保存文件失败']);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => '未知操作']);
}
