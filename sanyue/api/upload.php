<?php
/**
 * 文件上传 API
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

// 检查是否有文件上传
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $errorMessages = [
        UPLOAD_ERR_INI_SIZE => '文件大小超过服务器限制',
        UPLOAD_ERR_FORM_SIZE => '文件大小超过表单限制',
        UPLOAD_ERR_PARTIAL => '文件只有部分被上传',
        UPLOAD_ERR_NO_FILE => '没有文件被上传',
        UPLOAD_ERR_NO_TMP_DIR => '找不到临时文件夹',
        UPLOAD_ERR_CANT_WRITE => '文件写入失败',
        UPLOAD_ERR_EXTENSION => '文件上传被扩展阻止',
    ];
    $error = $_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE;
    jsonError($errorMessages[$error] ?? '上传失败');
}

$file = $_FILES['file'];
$type = $_POST['type'] ?? 'default';

// 配置
$config = [
    'max_size' => 10 * 1024 * 1024, // 10MB
    'allowed_types' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'],
    'upload_dir' => __DIR__ . '/../uploads',
    'upload_url' => '/sanyue/uploads',
];

// 验证文件大小
if ($file['size'] > $config['max_size']) {
    jsonError('文件大小不能超过 ' . ($config['max_size'] / 1024 / 1024) . 'MB');
}

// 获取文件扩展名
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

// 验证文件类型
if (!in_array($ext, $config['allowed_types'])) {
    jsonError('不支持的文件类型，允许：' . implode(', ', $config['allowed_types']));
}

// 验证MIME类型
$allowedMimes = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
    'svg' => 'image/svg+xml',
    'ico' => 'image/x-icon',
];

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

// SVG和ICO的MIME类型可能不准确，特殊处理
if (!in_array($ext, ['svg', 'ico'])) {
    if (!isset($allowedMimes[$ext]) || $mimeType !== $allowedMimes[$ext]) {
        jsonError('文件类型不匹配');
    }
}

// 创建上传目录
$yearMonth = date('Y/m');
$uploadPath = $config['upload_dir'] . '/' . $yearMonth;

if (!is_dir($uploadPath)) {
    if (!mkdir($uploadPath, 0755, true)) {
        jsonError('创建上传目录失败');
    }
}

// 生成文件名
$newFileName = date('d') . '_' . uniqid() . '.' . $ext;
$targetPath = $uploadPath . '/' . $newFileName;
$fileUrl = $config['upload_url'] . '/' . $yearMonth . '/' . $newFileName;

// 移动文件
if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
    jsonError('保存文件失败');
}

// 返回结果
jsonSuccess('上传成功', [
    'url' => $fileUrl,
    'name' => $file['name'],
    'size' => $file['size'],
    'type' => $mimeType,
]);

function jsonSuccess($message, $data = []) {
    echo json_encode(['success' => true, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonError($message, $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}
