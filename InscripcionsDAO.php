<?php
require_once 'Database.php';

class InscripcionsDAO
{
    private $conn;

    public function __construct()
    {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function inscriure(int $usuariId, int $activitatId): ?int
    {
        $sql = "INSERT INTO inscripcions (usuari_id, activitat_id)
                VALUES (:usuari_id, :activitat_id)";
        $stmt = $this->conn->prepare($sql);
        $ok = $stmt->execute([
            ':usuari_id' => $usuariId,
            ':activitat_id' => $activitatId,
        ]);

        if (!$ok) {
            return null;
        }
        $nouId = (int)$this->conn->lastInsertId();
        return $nouId > 0 ? $nouId : null;
    }

    public function cancellar(int $inscripcioId, int $usuariId): bool
    {
        $sql = "DELETE FROM inscripcions
                WHERE id = :id AND usuari_id = :usuari_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':id' => $inscripcioId,
            ':usuari_id' => $usuariId,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function cancellarPerUsuariIActivitat(int $usuariId, int $activitatId): bool
    {
        $sql = "DELETE FROM inscripcions
                WHERE usuari_id = :usuari_id AND activitat_id = :activitat_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':usuari_id' => $usuariId,
            ':activitat_id' => $activitatId,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function jaEstaInscrit(int $usuariId, int $activitatId): bool
    {
        $sql = "SELECT id
                FROM inscripcions
                WHERE usuari_id = :usuari_id AND activitat_id = :activitat_id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':usuari_id' => $usuariId,
            ':activitat_id' => $activitatId,
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
    }

    public function llistarPerUsuari(int $usuariId): array
    {
        $sql = "SELECT
                    i.id AS inscripcio_id,
                    i.data_inscripcio,
                    a.id AS activitat_id,
                    a.nom_activitat,
                    a.data_activitat,
                    a.hora_inici,
                    a.hora_fi,
                    a.sala
                FROM inscripcions i
                INNER JOIN activitats a ON i.activitat_id = a.id
                WHERE i.usuari_id = :usuari_id
                ORDER BY a.data_activitat ASC, a.hora_inici ASC, i.data_inscripcio DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':usuari_id' => $usuariId]);
        $files = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($files as &$fila) {
            $fila['inscripcio_id'] = (int)$fila['inscripcio_id'];
            $fila['activitat_id'] = (int)$fila['activitat_id'];
        }
        return $files;
    }

    public function llistarInscritsPerActivitat(int $activitatId): array
    {
        $sql = "SELECT
                    i.id AS inscripcio_id,
                    u.id AS usuari_id,
                    u.alies,
                    u.correu,
                    i.data_inscripcio
                FROM inscripcions i
                INNER JOIN usuaris u ON i.usuari_id = u.id
                WHERE i.activitat_id = :activitat_id
                ORDER BY i.data_inscripcio ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':activitat_id' => $activitatId]);
        $files = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($files as &$fila) {
            $fila['inscripcio_id'] = (int)$fila['inscripcio_id'];
            $fila['usuari_id'] = (int)$fila['usuari_id'];
        }
        return $files;
    }
}