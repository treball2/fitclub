<?php
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('Content-Type: application/json; charset=utf-8');

require_once 'UsuarisDAO.php';
require_once 'ActivitatsDAO.php';
require_once 'InscripcionsDAO.php';

/**
 * Envia una resposta JSON amb el codi HTTP indicat i atura l'execució.
 */
function respondre(int $codiHttp, array $payload): void
{
    http_response_code($codiHttp);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Comprova que la petició utilitzi un dels mètodes HTTP permesos.
 */
function exigirMetode(array $metodesPermesos): void
{
    $metodeActual = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($metodeActual, $metodesPermesos, true)) {
        respondre(405, [
            'ok' => false,
            'missatge' => 'Mètode HTTP no permès per a aquesta acció',
        ]);
    }
}

/**
 * Valida una data estrictament en format YYYY-MM-DD.
 */
function validarData(string $data): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $data);
    return $dt !== false && $dt->format('Y-m-d') === $data;
}

/**
 * Valida una hora en format HH:MM o HH:MM:SS i la normalitza a HH:MM:SS.
 */
function normalitzarHora(string $hora): ?string
{
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $hora, $m)) {
        return null;
    }
    $segons = $m[3] ?? '00';
    return sprintf('%s:%s:%s', $m[1], $m[2], $segons);
}

$accio = trim((string)($_GET['accio'] ?? ''));
$dades = json_decode(file_get_contents('php://input'), true);
if (!is_array($dades)) {
    $dades = [];
}

try {
    $usuarisDao = new UsuarisDAO();
    $activitatsDao = new ActivitatsDAO();
    $inscripcionsDao = new InscripcionsDAO();

    // 1. REGISTRE D'USUARI (Públic - sempre rol 'soci')
    if ($accio === 'registre') {
        exigirMetode(['POST']);

        $alies = strtoupper(trim((string)($dades['alies'] ?? '')));
        $correu = strtolower(trim((string)($dades['correu'] ?? '')));
        $contrasenya = (string)($dades['contrasenya'] ?? '');
        $rol = 'soci'; // Seguretat: mai confiar en el rol enviat pel client

        $regex_correu = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';
        $regex_alies = '/^[A-Z0-9_]{3,20}$/';

        if (!preg_match($regex_alies, $alies)) {
            respondre(400, ['ok' => false, 'missatge' => "L'àlies ha de tenir entre 3 i 20 lletres, números o guió baix"]);
        }
        if (!preg_match($regex_correu, $correu)) {
            respondre(400, ['ok' => false, 'missatge' => 'El format del correu electrònic no és vàlid']);
        }
        if (strlen($contrasenya) < 8) {
            respondre(400, ['ok' => false, 'missatge' => 'La contrasenya ha de tenir almenys 8 caràcters']);
        }

        if ($usuarisDao->buscarPerCorreuOAlies($correu) || $usuarisDao->buscarPerCorreuOAlies($alies)) {
            respondre(409, ['ok' => false, 'missatge' => 'Aquest correu o àlies ja està registrat']);
        }

        $pass_xifrada = password_hash($contrasenya, PASSWORD_DEFAULT);
        if ($usuarisDao->crear($alies, $correu, $pass_xifrada, $rol)) {
            respondre(201, ['ok' => true, 'missatge' => 'Compte creat correctament. Ja pots iniciar sessió']);
        }
        respondre(500, ['ok' => false, 'missatge' => "Error en registrar l'usuari"]);
    }

    // 2. INICI DE SESSIÓ (LOGIN)
    if ($accio === 'login') {
        exigirMetode(['POST']);

        $usuari_input = trim((string)($dades['usuari'] ?? ''));
        $contrasenya = (string)($dades['contrasenya'] ?? '');

        if ($usuari_input === '' || $contrasenya === '') {
            respondre(400, ['ok' => false, 'missatge' => 'Cal introduir usuari i contrasenya']);
        }

        $usuari = $usuarisDao->buscarPerCorreuOAlies($usuari_input);
        if ($usuari && password_verify($contrasenya, $usuari['contrasenya'])) {
            session_regenerate_id(true);
            $_SESSION['usuari_id'] = (int)$usuari['id'];
            $_SESSION['alies'] = $usuari['alies'];
            $_SESSION['rol'] = $usuari['rol'];

            respondre(200, [
                'ok' => true,
                'id' => (int)$usuari['id'],
                'alies' => $usuari['alies'],
                'rol' => $usuari['rol'],
            ]);
        }
        respondre(401, ['ok' => false, 'missatge' => 'Usuari o contrasenya incorrectes']);
    }

    // 3. COMPROVAR SESSIÓ ACTIVA
    if ($accio === 'sessio') {
        exigirMetode(['GET']);

        if (isset($_SESSION['usuari_id'])) {
            respondre(200, [
                'ok' => true,
                'logat' => true,
                'id' => (int)$_SESSION['usuari_id'],
                'alies' => $_SESSION['alies'],
                'rol' => $_SESSION['rol'],
            ]);
        }
        respondre(200, ['ok' => true, 'logat' => false]);
    }

    // 4. TANCAR SESSIÓ (LOGOUT)
    if ($accio === 'logout') {
        exigirMetode(['POST']);

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        respondre(200, ['ok' => true, 'missatge' => 'Sessió tancada correctament']);
    }

    // CONTROL D'AUTORITZACIÓ: Cal tenir sessió iniciada per a la resta d'accions
    if (!isset($_SESSION['usuari_id'])) {
        respondre(401, ['ok' => false, 'missatge' => 'No autoritzat. Inicia sessió primer']);
    }

    $usuari_id = (int)$_SESSION['usuari_id'];
    $rol_actual = (string)($_SESSION['rol'] ?? 'soci');

    // 5. LLISTAR ACTIVITATS (Filtre opcional per data: ?data=YYYY-MM-DD)
    if ($accio === 'llistar_activitats') {
        exigirMetode(['GET']);

        $data_filtre = trim((string)($_GET['data'] ?? ''));
        if ($data_filtre !== '' && !validarData($data_filtre)) {
            respondre(400, ['ok' => false, 'missatge' => 'El format de la data ha de ser YYYY-MM-DD']);
        }

        $llista = $activitatsDao->llistarTotes($usuari_id, $data_filtre !== '' ? $data_filtre : null);
        respondre(200, ['ok' => true, 'activitats' => $llista]);
    }

    // 5b. OBTENIR UNA ACTIVITAT CONCRETA
    if ($accio === 'obtenir_activitat') {
        exigirMetode(['GET']);

        $id = intval($_GET['id'] ?? 0);
        if ($id <= 0) {
            respondre(400, ['ok' => false, 'missatge' => "ID d'activitat no vàlid"]);
        }

        $activitat = $activitatsDao->obtenirPerId($id, $usuari_id);
        if (!$activitat) {
            respondre(404, ['ok' => false, 'missatge' => "L'activitat no existeix"]);
        }
        respondre(200, ['ok' => true, 'activitat' => $activitat]);
    }

    // 6. CREAR ACTIVITAT (Només admin)
    if ($accio === 'crear_activitat') {
        exigirMetode(['POST']);

        if ($rol_actual !== 'admin') {
            respondre(403, ['ok' => false, 'missatge' => 'Només els administradors poden crear activitats']);
        }

        $nom = trim((string)($dades['nom_activitat'] ?? ''));
        $data = trim((string)($dades['data_activitat'] ?? ''));
        $hora_inici_raw = trim((string)($dades['hora_inici'] ?? ''));
        $hora_fi_raw = trim((string)($dades['hora_fi'] ?? ''));
        $places = intval($dades['places_maximes'] ?? 0);
        $sala = trim((string)($dades['sala'] ?? ''));

        $hora_inici = normalitzarHora($hora_inici_raw);
        $hora_fi = $hora_fi_raw !== '' ? normalitzarHora($hora_fi_raw) : null;

        if ($nom === '' || $sala === '' || $places <= 0) {
            respondre(400, ['ok' => false, 'missatge' => 'Nom, sala i places (> 0) són obligatoris']);
        }
        if (!validarData($data)) {
            respondre(400, ['ok' => false, 'missatge' => 'La data ha de tenir el format YYYY-MM-DD']);
        }
        if ($hora_inici === null) {
            respondre(400, ['ok' => false, 'missatge' => "L'hora d'inici ha de tenir el format HH:MM"]);
        }
        if ($hora_fi_raw !== '' && ($hora_fi === null || $hora_fi <= $hora_inici)) {
            respondre(400, ['ok' => false, 'missatge' => "L'hora de fi ha de ser vàlida i posterior a l'hora d'inici"]);
        }

        $nou_id = $activitatsDao->crear($nom, $data, $hora_inici, $hora_fi, $places, $sala);
        if ($nou_id) {
            respondre(201, ['ok' => true, 'id' => (int)$nou_id, 'missatge' => 'Activitat creada correctament']);
        }
        respondre(500, ['ok' => false, 'missatge' => "Error en crear l'activitat"]);
    }

    // 7. MODIFICAR ACTIVITAT (Només admin)
    if ($accio === 'modificar_activitat') {
        exigirMetode(['POST', 'PUT']);

        if ($rol_actual !== 'admin') {
            respondre(403, ['ok' => false, 'missatge' => 'Només els administradors poden modificar activitats']);
        }

        $id = intval($dades['id'] ?? 0);
        $nom = trim((string)($dades['nom_activitat'] ?? ''));
        $data = trim((string)($dades['data_activitat'] ?? ''));
        $hora_inici_raw = trim((string)($dades['hora_inici'] ?? ''));
        $hora_fi_raw = trim((string)($dades['hora_fi'] ?? ''));
        $places = intval($dades['places_maximes'] ?? 0);
        $sala = trim((string)($dades['sala'] ?? ''));

        $hora_inici = normalitzarHora($hora_inici_raw);
        $hora_fi = $hora_fi_raw !== '' ? normalitzarHora($hora_fi_raw) : null;

        if ($id <= 0 || $nom === '' || $sala === '' || $places <= 0) {
            respondre(400, ['ok' => false, 'missatge' => "Dades no vàlides per modificar l'activitat"]);
        }
        if (!validarData($data)) {
            respondre(400, ['ok' => false, 'missatge' => 'La data ha de tenir el format YYYY-MM-DD']);
        }
        if ($hora_inici === null) {
            respondre(400, ['ok' => false, 'missatge' => "L'hora d'inici ha de tenir el format HH:MM"]);
        }
        if ($hora_fi_raw !== '' && ($hora_fi === null || $hora_fi <= $hora_inici)) {
            respondre(400, ['ok' => false, 'missatge' => "L'hora de fi ha de ser vàlida i posterior a l'hora d'inici"]);
        }

        $actual = $activitatsDao->obtenirPerId($id);
        if (!$actual) {
            respondre(404, ['ok' => false, 'missatge' => "L'activitat no existeix"]);
        }
        if ($places < intval($actual['places_ocupades'])) {
            respondre(409, [
                'ok' => false,
                'missatge' => "No pots reduir les places màximes per sota de les ja ocupades ({$actual['places_ocupades']})",
            ]);
        }

        if ($activitatsDao->modificar($id, $nom, $data, $hora_inici, $hora_fi, $places, $sala)) {
            respondre(200, ['ok' => true, 'missatge' => 'Activitat modificada correctament']);
        }
        respondre(500, ['ok' => false, 'missatge' => "Error en modificar l'activitat"]);
    }

    // 8. ELIMINAR ACTIVITAT (Només admin)
    if ($accio === 'eliminar_activitat') {
        exigirMetode(['POST', 'DELETE']);

        if ($rol_actual !== 'admin') {
            respondre(403, ['ok' => false, 'missatge' => 'Només els administradors poden eliminar activitats']);
        }

        $id = intval($dades['id'] ?? ($_GET['id'] ?? 0));
        if ($id <= 0) {
            respondre(400, ['ok' => false, 'missatge' => "ID d'activitat no vàlid"]);
        }

        if (!$activitatsDao->obtenirPerId($id)) {
            respondre(404, ['ok' => false, 'missatge' => "L'activitat no existeix"]);
        }

        if ($activitatsDao->eliminar($id)) {
            respondre(200, ['ok' => true, 'missatge' => 'Activitat eliminada correctament']);
        }
        respondre(500, ['ok' => false, 'missatge' => "Error en eliminar l'activitat"]);
    }

    // 9. INSCRIURE'S A UNA ACTIVITAT (Regla de negoci d'aforament)
    if ($accio === 'inscriure') {
        exigirMetode(['POST']);

        $activitat_id = intval($dades['activitat_id'] ?? 0);
        if ($activitat_id <= 0) {
            respondre(400, ['ok' => false, 'missatge' => "ID d'activitat no vàlid"]);
        }

        $activitat = $activitatsDao->obtenirPerId($activitat_id);
        if (!$activitat) {
            respondre(404, ['ok' => false, 'missatge' => "L'activitat no existeix"]);
        }
        if ($inscripcionsDao->jaEstaInscrit($usuari_id, $activitat_id)) {
            respondre(409, ['ok' => false, 'missatge' => 'Ja estàs inscrit en aquesta activitat']);
        }
        if (intval($activitat['places_ocupades']) >= intval($activitat['places_maximes'])) {
            respondre(409, ['ok' => false, 'missatge' => 'Aforament complet: no queden places disponibles per a aquesta activitat']);
        }

        $inscripcio_id = $inscripcionsDao->inscriure($usuari_id, $activitat_id);
        if ($inscripcio_id) {
            respondre(201, [
                'ok' => true,
                'inscripcio_id' => (int)$inscripcio_id,
                'missatge' => 'Inscripció confirmada correctament',
            ]);
        }
        respondre(500, ['ok' => false, 'missatge' => 'Error en confirmar la inscripció']);
    }

    // 10. LES MEVES INSCRIPCIONS (Consulta relacionada de l'usuari logat)
    if ($accio === 'les_meves_inscripcions') {
        exigirMetode(['GET']);

        $inscripcions = $inscripcionsDao->llistarPerUsuari($usuari_id);
        respondre(200, ['ok' => true, 'inscripcions' => $inscripcions]);
    }

    // 11. CANCEL·LAR INSCRIPCIÓ (Accepta inscripcio_id o activitat_id)
    if ($accio === 'cancellar_inscripcio') {
        exigirMetode(['POST', 'DELETE']);

        $inscripcio_id = intval($dades['inscripcio_id'] ?? ($_GET['inscripcio_id'] ?? 0));
        $activitat_id = intval($dades['activitat_id'] ?? ($_GET['activitat_id'] ?? 0));

        if ($inscripcio_id > 0) {
            $cancellada = $inscripcionsDao->cancellar($inscripcio_id, $usuari_id);
        } elseif ($activitat_id > 0) {
            $cancellada = $inscripcionsDao->cancellarPerUsuariIActivitat($usuari_id, $activitat_id);
        } else {
            respondre(400, ['ok' => false, 'missatge' => "Cal indicar inscripcio_id o activitat_id"]);
        }

        if ($cancellada) {
            respondre(200, ['ok' => true, 'missatge' => 'Inscripció cancel·lada correctament']);
        }
        respondre(404, ['ok' => false, 'missatge' => "No s'ha trobat cap inscripció pròpia per cancel·lar"]);
    }

    // 12. VEURE INSCRITS D'UNA ACTIVITAT (Només admin)
    if ($accio === 'veure_inscrits') {
        exigirMetode(['GET']);

        if ($rol_actual !== 'admin') {
            respondre(403, ['ok' => false, 'missatge' => 'Només els administradors poden consultar els inscrits']);
        }

        $activitat_id = intval($_GET['activitat_id'] ?? 0);
        if ($activitat_id <= 0) {
            respondre(400, ['ok' => false, 'missatge' => "ID d'activitat no vàlid"]);
        }

        if (!$activitatsDao->obtenirPerId($activitat_id)) {
            respondre(404, ['ok' => false, 'missatge' => "L'activitat no existeix"]);
        }

        $inscrits = $inscripcionsDao->llistarInscritsPerActivitat($activitat_id);
        respondre(200, ['ok' => true, 'inscrits' => $inscrits]);
    }

    respondre(400, ['ok' => false, 'missatge' => 'Acció no vàlida']);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        respondre(409, ['ok' => false, 'missatge' => 'Conflicte de dades: el registre ja existeix o incompleix una restricció']);
    }
    error_log('FitClub PDOException: ' . $e->getMessage());
    respondre(500, ['ok' => false, 'missatge' => 'Error intern de la base de dades']);
} catch (Throwable $e) {
    error_log('FitClub Error: ' . $e->getMessage());
    respondre(500, ['ok' => false, 'missatge' => 'Error intern del servidor']);
}
