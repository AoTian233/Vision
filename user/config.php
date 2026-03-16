<?php
/**
 * 用户端配置文件
 */

// 基础路径配置
define('USER_PATH', '/user');

// 系统设置类 - 从数据库读取配置
class Settings {
    private static $cache = null;
    private static $db = null;

    public static function get($key, $default = null) {
        self::loadAll();
        
        if (strpos($key, '.') !== false) {
            list($group, $name) = explode('.', $key, 2);
            return self::$cache[$group][$name] ?? $default;
        }
        
        foreach (self::$cache as $group => $items) {
            if (isset($items[$key])) {
                return $items[$key];
            }
        }
        
        return $default;
    }

    public static function group($group) {
        self::loadAll();
        return self::$cache[$group] ?? [];
    }

    private static function loadAll() {
        if (self::$cache !== null) {
            return;
        }
        
        self::initDb();
        self::$cache = [];
        
        try {
            $rows = self::$db->fetchAll("SELECT `group`, `key`, `value`, `type` FROM settings");
            
            foreach ($rows as $row) {
                $value = $row['value'];
                
                switch ($row['type']) {
                    case 'number':
                        $value = is_numeric($value) ? (strpos($value, '.') !== false ? floatval($value) : intval($value)) : 0;
                        break;
                    case 'boolean':
                        $value = in_array($value, ['1', 'true', 'yes', 'on'], true);
                        break;
                    case 'json':
                        $value = json_decode($value, true) ?: [];
                        break;
                }
                
                self::$cache[$row['group']][$row['key']] = $value;
            }
        } catch (Exception $e) {
            self::$cache = [];
        }
    }

    private static function initDb() {
        if (self::$db === null) {
            self::$db = new Database();
        }
    }

    public static function clearCache() {
        self::$cache = null;
    }
}

// 定义常量
function define_user_constants() {
    if (!defined('SITE_NAME')) {
        define('SITE_NAME', Settings::get('site_name', '用户中心'));
    }
    if (!defined('SITE_URL')) {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        define('SITE_URL', $protocol . '://' . $host);
    }
}
