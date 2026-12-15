<?php
require_once 'Database.php';

class UsuarisDAO {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function crear($alies, $correu, $contrasenya, $rol = 'soci') {
        $sql = "INSERT INTO usuaris (alies, correu, contrasenya, rol) VALUES (:alies, :correu, :contrasenya, :rol)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':alies' => $alies,
            ':correu' => $correu,
            ':contrasenya' => $contrasenya,
            ':rol' => $rol
        ]);
    }

    public function buscarPerCorreuOAlies($dada) {
        $sql = "SELECT * FROM usuaris WHERE correu = :correu OR alies = :alies LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':correu' => strtolower($dada),
            ':alies' => strtoupper($dada)
        ]);
        return $stmt->fetch();
    }
}
?>