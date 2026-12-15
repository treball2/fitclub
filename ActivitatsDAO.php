<?php
require_once 'Database.php';

class ActivitatsDAO {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function llistarTotes() {
        $sql = "SELECT a.*, COUNT(i.id) AS places_ocupades 
                FROM activitats a 
                LEFT JOIN inscripcions i ON a.id = i.activitat_id 
                GROUP BY a.id 
                ORDER BY a.id ASC";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll();
    }

    public function obtenirPerId($id) {
        $sql = "SELECT a.*, COUNT(i.id) AS places_ocupades 
                FROM activitats a 
                LEFT JOIN inscripcions i ON a.id = i.activitat_id 
                WHERE a.id = :id 
                GROUP BY a.id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function crear($nom, $horari, $places, $sala) {
        $sql = "INSERT INTO activitats (nom_activitat, horari, places_maximes, sala) 
                VALUES (:nom, :horari, :places, :sala)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':nom' => $nom,
            ':horari' => $horari,
            ':places' => $places,
            ':sala' => $sala
        ]);
    }

    public function modificar($id, $nom, $horari, $places, $sala) {
        $sql = "UPDATE activitats 
                SET nom_activitat = :nom, horari = :horari, places_maximes = :places, sala = :sala 
                WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':nom' => $nom,
            ':horari' => $horari,
            ':places' => $places,
            ':sala' => $sala,
            ':id' => $id
        ]);
    }

    public function eliminar($id) {
        $sql = "DELETE FROM activitats WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}
?>