<?php
/**
 * 公共初始化文件
 */

// 设置 session 过期时间：默认 1 天
ini_set('session.gc_maxlifetime', 24 * 3600);
session_set_cookie_params(24 * 3600);
session_start();

require_once __DIR__ . '/../../core/config.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../config.php';

// 初始化设置常量
define_settings_constants();

/**
 * 检查登录状态
 */
function require_login() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: ' . ADMIN_PATH . '/login.php');
        exit;
    }
}
