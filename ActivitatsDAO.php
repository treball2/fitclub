<?php
require_once 'Database.php';

class ActivitatsDAO
{
    private $conn;

    public function __construct()
    {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    /**
     * Formata una fila de la BD amb tipus numèrics, places lliures i estat d'inscripció.
     */
    private function formatarFila(array $fila): array
    {
        $placesMaximes = (int)$fila['places_maximes'];
        $placesOcupades = (int)$fila['places_ocupades'];
        $inscripcioId = $fila['inscripcio_id'] !== null ? (int)$fila['inscripcio_id'] : null;

        return [
            'id' => (int)$fila['id'],
            'nom_activitat' => $fila['nom_activitat'],
            'data_activitat' => $fila['data_activitat'],
            'hora_inici' => $fila['hora_inici'],
            'hora_fi' => $fila['hora_fi'],
            'places_maximes' => $placesMaximes,
            'sala' => $fila['sala'],
            'places_ocupades' => $placesOcupades,
            'places_lliures' => max(0, $placesMaximes - $placesOcupades),
            'inscrit' => $inscripcioId !== null,
            'inscripcio_id' => $inscripcioId,
        ];
    }

    public function llistarTotes(?int $usuariId = null, ?string $dataFiltre = null): array
    {
        $params = [':usuari_id' => $usuariId ?? 0];
        $where = '';

        if ($dataFiltre !== null && $dataFiltre !== '') {
            $where = 'WHERE a.data_activitat = :data_filtre';
            $params[':data_filtre'] = $dataFiltre;
        }

        $sql = "SELECT
                    a.id,
                    a.nom_activitat,
                    a.data_activitat,
                    a.hora_inici,
                    a.hora_fi,
                    a.places_maximes,
                    a.sala,
                    COUNT(i.id) AS places_ocupades,
                    MAX(CASE WHEN i.usuari_id = :usuari_id THEN i.id ELSE NULL END) AS inscripcio_id
                FROM activitats a
                LEFT JOIN inscripcions i ON a.id = i.activitat_id
                {$where}
                GROUP BY a.id, a.nom_activitat, a.data_activitat, a.hora_inici, a.hora_fi, a.places_maximes, a.sala
                ORDER BY a.data_activitat ASC, a.hora_inici ASC, a.id ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $files = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map([$this, 'formatarFila'], $files);
    }

    public function obtenirPerId(int $id, ?int $usuariId = null): ?array
    {
        $sql = "SELECT
                    a.id,
                    a.nom_activitat,
                    a.data_activitat,
                    a.hora_inici,
                    a.hora_fi,
                    a.places_maximes,
                    a.sala,
                    COUNT(i.id) AS places_ocupades,
                    MAX(CASE WHEN i.usuari_id = :usuari_id THEN i.id ELSE NULL END) AS inscripcio_id
                FROM activitats a
                LEFT JOIN inscripcions i ON a.id = i.activitat_id
                WHERE a.id = :id
                GROUP BY a.id, a.nom_activitat, a.data_activitat, a.hora_inici, a.hora_fi, a.places_maximes, a.sala";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':id' => $id,
            ':usuari_id' => $usuariId ?? 0,
        ]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->formatarFila($fila) : null;
    }

    public function crear(
        string $nom,
        string $data,
        string $horaInici,
        ?string $horaFi,
        int $places,
        string $sala
    ): ?int {
        $sql = "INSERT INTO activitats (nom_activitat, data_activitat, hora_inici, hora_fi, places_maximes, sala)
                VALUES (:nom, :data_activitat, :hora_inici, :hora_fi, :places, :sala)";
        $stmt = $this->conn->prepare($sql);
        $ok = $stmt->execute([
            ':nom' => $nom,
            ':data_activitat' => $data,
            ':hora_inici' => $horaInici,
            ':hora_fi' => $horaFi,
            ':places' => $places,
            ':sala' => $sala,
        ]);

        if (!$ok) {
            return null;
        }
        $nouId = (int)$this->conn->lastInsertId();
        return $nouId > 0 ? $nouId : null;
    }

    public function modificar(
        int $id,
        string $nom,
        string $data,
        string $horaInici,
        ?string $horaFi,
        int $places,
        string $sala
    ): bool {
        $sql = "UPDATE activitats
                SET nom_activitat = :nom,
                    data_activitat = :data_activitat,
                    hora_inici = :hora_inici,
                    hora_fi = :hora_fi,
                    places_maximes = :places,
                    sala = :sala
                WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':nom' => $nom,
            ':data_activitat' => $data,
            ':hora_inici' => $horaInici,
            ':hora_fi' => $horaFi,
            ':places' => $places,
            ':sala' => $sala,
            ':id' => $id,
        ]);
    }

    public function eliminar(int $id): bool
    {
        $sql = "DELETE FROM activitats WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }
}