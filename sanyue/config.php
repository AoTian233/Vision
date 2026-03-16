<?php
/**
 * 后端配置文件
 */

// 基础路径配置（这些需要保留在文件中）
define('ADMIN_PATH', '/sanyue');

// 系统设置类 - 从数据库读取配置
class Settings {
    private static $cache = null;
    private static $db = null;

    /**
     * 获取设置值
     * @param string $key 键名，格式：group.key 或 key
     * @param mixed $default 默认值
     * @return mixed
     */
    public static function get($key, $default = null) {
        self::loadAll();
        
        // 支持 group.key 格式
        if (strpos($key, '.') !== false) {
            list($group, $name) = explode('.', $key, 2);
            return self::$cache[$group][$name] ?? $default;
        }
        
        // 在所有分组中查找
        foreach (self::$cache as $group => $items) {
            if (isset($items[$key])) {
                return $items[$key];
            }
        }
        
        return $default;
    }

    /**
     * 获取某个分组的所有设置
     * @param string $group 分组名
     * @return array
     */
    public static function group($group) {
        self::loadAll();
        return self::$cache[$group] ?? [];
    }

    /**
     * 设置值
     * @param string $key 键名
     * @param mixed $value 值
     * @param string $group 分组
     * @return bool
     */
    public static function set($key, $value, $group = 'basic') {
        self::initDb();
        
        $exists = self::$db->fetchOne(
            "SELECT id FROM settings WHERE `group` = ? AND `key` = ?",
            [$group, $key]
        );
        
        if ($exists) {
            self::$db->query(
                "UPDATE settings SET `value` = ? WHERE `group` = ? AND `key` = ?",
                [$value, $group, $key]
            );
        } else {
            self::$db->query(
                "INSERT INTO settings (`group`, `key`, `value`) VALUES (?, ?, ?)",
                [$group, $key, $value]
            );
        }
        
        // 清除缓存
        self::$cache = null;
        
        return true;
    }

    /**
     * 批量设置
     * @param array $data 数据 ['key' => 'value']
     * @param string $group 分组
     * @return bool
     */
    public static function setMany($data, $group = 'basic') {
        foreach ($data as $key => $value) {
            self::set($key, $value, $group);
        }
        return true;
    }

    /**
     * 加载所有设置到缓存
     */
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
                
                // 根据类型转换值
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
            // 表不存在或其他错误，使用空缓存
            self::$cache = [];
        }
    }

    /**
     * 初始化数据库连接
     */
    private static function initDb() {
        if (self::$db === null) {
            self::$db = new Database();
        }
    }

    /**
     * 清除缓存
     */
    public static function clearCache() {
        self::$cache = null;
    }
}

// 兼容旧代码的常量（从数据库读取）
function define_settings_constants() {
    if (!defined('ADMIN_TITLE')) {
        try {
            define('ADMIN_TITLE', Settings::get('site_name', '后台管理系统'));
        } catch (Exception $e) {
            define('ADMIN_TITLE', '后台管理系统');
        }
    }
    if (!defined('ADMIN_URL')) {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        define('ADMIN_URL', $protocol . '://' . $host . ADMIN_PATH);
    }
}
