<?php
/**
 * 全局配置文件
 *
 * 使用方法：复制本文件为 config.php 并填写实际配置
 * cp config.example.php config.php
 */

// 数据库配置
define('DB_HOST', 'localhost');
define('DB_NAME', 'vision');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');

// 全局配置
define('SITE_URL', 'http://localhost/');
define('SITE_NAME', '网站名称');

// 时区设置
date_default_timezone_set('Asia/Shanghai');

// 错误报告（生产环境请设为 0）
error_reporting(0);
ini_set('display_errors', 0);
