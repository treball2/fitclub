<?php
require_once 'Database.php';

class UsuarisDAO
{
    private $conn;

    public function __construct()
    {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function crear(string $alies, string $correu, string $contrasenya, string $rol = 'soci'): bool
    {
        if (!in_array($rol, ['soci', 'admin'], true)) {
            throw new InvalidArgumentException("Rol no vàlid: només s'admet 'soci' o 'admin'");
        }

        $sql = "INSERT INTO usuaris (alies, correu, contrasenya, rol)
                VALUES (:alies, :correu, :contrasenya, :rol)";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':alies' => strtoupper(trim($alies)),
            ':correu' => strtolower(trim($correu)),
            ':contrasenya' => $contrasenya,
            ':rol' => $rol,
        ]);
    }

    public function buscarPerCorreuOAlies(string $dada): ?array
    {
        $dadaNeta = trim($dada);
        if ($dadaNeta === '') {
            return null;
        }

        $sql = "SELECT id, alies, correu, contrasenya, rol
                FROM usuaris
                WHERE correu = :correu OR alies = :alies
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':correu' => strtolower($dadaNeta),
            ':alies' => strtoupper($dadaNeta),
        ]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            return null;
        }

        $fila['id'] = (int)$fila['id'];
        return $fila;
    }

    public function obtenirPerId(int $id): ?array
    {
        $sql = "SELECT id, alies, correu, rol
                FROM usuaris
                WHERE id = :id
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            return null;
        }

        $fila['id'] = (int)$fila['id'];
        return $fila;
    }

    public function existeix(string $alies, string $correu): bool
    {
        $sql = "SELECT id
                FROM usuaris
                WHERE alies = :alies OR correu = :correu
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':alies' => strtoupper(trim($alies)),
            ':correu' => strtolower(trim($correu)),
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
    }
}