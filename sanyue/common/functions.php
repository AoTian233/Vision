<?php
/**
 * 后端公共函数库
 */

/**
 * 安全过滤输入
 */
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * 检查管理员登录状态
 */
function check_admin_login() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header('Location: ?c=auth&a=login');
        exit;
    }
}
