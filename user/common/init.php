<?php
/**
 * 用户端公共初始化文件
 */

// 设置 session 过期时间：默认 7 天
ini_set('session.gc_maxlifetime', 7 * 24 * 3600);
session_set_cookie_params(7 * 24 * 3600);
session_start();

require_once __DIR__ . '/../../core/config.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../config.php';

// 初始化设置常量
define_user_constants();

/**
 * 检查用户登录状态
 */
function require_login() {
    if (!isset($_SESSION['user_logged_in']) || $_SESSION['user_logged_in'] !== true) {
        header('Location: ' . USER_PATH . '/login.php');
        exit;
    }
}

/**
 * 获取当前登录用户信息
 */
function get_logged_user() {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    $db = new Database();
    return $db->fetchOne("SELECT * FROM users WHERE id = ? AND status = 1", [$_SESSION['user_id']]);
}
