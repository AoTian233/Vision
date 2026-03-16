<?php
/**
 * 网站入口 - 跳转到用户端
 */

// 检查是否已安装
$lockFile = __DIR__ . '/core/install.lock';
if (!file_exists($lockFile)) {
    // 未安装，跳转到安装程序
    header('Location: install.php');
    exit;
}

// 已安装，跳转到用户端
header('Location: user/');
exit;
