<?php
require_once 'Database.php';

class InscripcionsDAO {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function inscriure($usuari_id, $activitat_id) {
        $sql = "INSERT INTO inscripcions (usuari_id, activitat_id) VALUES (:usuari_id, :activitat_id)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':usuari_id' => $usuari_id,
            ':activitat_id' => $activitat_id
        ]);
    }

    public function cancellar($inscripcio_id, $usuari_id) {
        $sql = "DELETE FROM inscripcions WHERE id = :id AND usuari_id = :usuari_id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':id' => $inscripcio_id,
            ':usuari_id' => $usuari_id
        ]);
    }

    public function jaEstaInscrit($usuari_id, $activitat_id) {
        $sql = "SELECT id FROM inscripcions WHERE usuari_id = :usuari_id AND activitat_id = :activitat_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':usuari_id' => $usuari_id,
            ':activitat_id' => $activitat_id
        ]);
        return $stmt->fetch() ? true : false;
    }

    public function llistarPerUsuari($usuari_id) {
        $sql = "SELECT i.id AS inscripcio_id, i.data_inscripcio, a.nom_activitat, a.horari, a.sala 
                FROM inscripcions i 
                INNER JOIN activitats a ON i.activitat_id = a.id 
                WHERE i.usuari_id = :usuari_id 
                ORDER BY i.data_inscripcio DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':usuari_id' => $usuari_id]);
        return $stmt->fetchAll();
    }

    public function llistarInscritsPerActivitat($activitat_id) {
        $sql = "SELECT u.alies, u.correu, i.data_inscripcio 
                FROM inscripcions i 
                INNER JOIN usuaris u ON i.usuari_id = u.id 
                WHERE i.activitat_id = :activitat_id 
                ORDER BY i.data_inscripcio ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':activitat_id' => $activitat_id]);
        return $stmt->fetchAll();
    }
}
?>