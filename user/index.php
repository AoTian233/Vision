<?php
/**
 * 用户端首页 - 重定向到登录或仪表盘
 */
session_start();

if (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true) {
    header('Location: /user/dashboard.php');
} else {
    header('Location: /user/login.php');
}
exit;
