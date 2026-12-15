<?php
class Database {
    private $host = "sql312.infinityfree.com";
    private $db_name = "if0_43084732_fitclub";
    private $username = "if0_43084732";
    private $password = "wordpress121212";
    private $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            $this->conn = new PDO($dsn, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return null;
        }
        return $this->conn;
    }
}
?>