<?php
/**
 * 数据库连接类
 */

class Database {
    private $conn;

    public function __construct() {
        try {
            $this->conn = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            throw new Exception("数据库连接失败: " . $e->getMessage());
        }
    }

    public function getConnection() {
        return $this->conn;
    }

    public function query($sql, $params = []) {
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    public function fetchOne($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }

    public function lastInsertId() {
        return $this->conn->lastInsertId();
    }

    /**
     * 插入数据
     * @param string $table 表名
     * @param array $data 数据数组 ['column' => 'value']
     * @return int|false 返回插入的ID或false
     */
    public function insert($table, $data) {
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        
        $sql = "INSERT INTO `{$table}` (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', $placeholders) . ")";
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute(array_values($data));
            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * 获取最后一次错误信息
     */
    public function getLastError() {
        return $this->lastError ?? null;
    }

    private $lastError = null;

    /**
     * 更新数据
     * @param string $table 表名
     * @param array $data 数据数组 ['column' => 'value']
     * @param string $where WHERE条件
     * @param array $whereParams WHERE参数
     * @return int|false 返回影响的行数或false
     */
    public function update($table, $data, $where = '', $whereParams = []) {
        $setParts = [];
        foreach (array_keys($data) as $column) {
            $setParts[] = "`{$column}` = ?";
        }
        
        $sql = "UPDATE `{$table}` SET " . implode(', ', $setParts);
        if ($where) {
            $sql .= " WHERE " . $where;
        }
        
        $params = array_merge(array_values($data), $whereParams);
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * 删除数据
     * @param string $table 表名
     * @param string $where WHERE条件
     * @param array $params WHERE参数
     * @return int|false 返回影响的行数或false
     */
    public function delete($table, $where = '', $params = []) {
        $sql = "DELETE FROM `{$table}`";
        if ($where) {
            $sql .= " WHERE " . $where;
        }
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            return false;
        }
    }
}
