<?php
session_start();
header('Content-Type: application/json');

require_once 'UsuarisDAO.php';
require_once 'ActivitatsDAO.php';
require_once 'InscripcionsDAO.php';

$accio = $_GET['accio'] ?? '';
$dades = json_decode(file_get_contents('php://input'), true);

$usuarisDao = new UsuarisDAO();
$activitatsDao = new ActivitatsDAO();
$inscripcionsDao = new InscripcionsDAO();

// 1. REGISTRE D'USUARI
if ($accio == 'registre') {
    $alies = strtoupper(trim($dades['alies'] ?? ''));
    $correu = strtolower(trim($dades['correu'] ?? ''));
    $contrasenya = $dades['contrasenya'] ?? '';
    $rol = ($dades['rol'] ?? 'soci') === 'admin' ? 'admin' : 'soci';

    $regex_correu = "/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/";
    $regex_alies = "/^[A-Z0-9_]{3,20}$/";

    if (!preg_match($regex_alies, $alies)) {
        echo json_encode(["ok" => false, "missatge" => "L'àlies ha de tenir entre 3 i 20 lletres o números"]);
        exit;
    }
    if (!preg_match($regex_correu, $correu)) {
        echo json_encode(["ok" => false, "missatge" => "El format del correu electrònic no és vàlid"]);
        exit;
    }
    if (strlen($contrasenya) < 5) {
        echo json_encode(["ok" => false, "missatge" => "La contrasenya ha de tenir almenys 5 caràcters"]);
        exit;
    }

    if ($usuarisDao->buscarPerCorreuOAlies($correu) || $usuarisDao->buscarPerCorreuOAlies($alies)) {
        echo json_encode(["ok" => false, "missatge" => "Aquest correu o àlies ja està registrat"]);
        exit;
    }

    $pass_xifrada = password_hash($contrasenya, PASSWORD_DEFAULT);
    if ($usuarisDao->crear($alies, $correu, $pass_xifrada, $rol)) {
        echo json_encode(["ok" => true, "missatge" => "Compte creat correctament. Ja pots iniciar sessió"]);
    } else {
        echo json_encode(["ok" => false, "missatge" => "Error en registrar l'usuari"]);
    }
    exit;
}

// 2. INICI DE SESSIÓ (LOGIN)
if ($accio == 'login') {
    $usuari_input = trim($dades['usuari'] ?? '');
    $contrasenya = $dades['contrasenya'] ?? '';

    $usuari = $usuarisDao->buscarPerCorreuOAlies($usuari_input);
    if ($usuari && password_verify($contrasenya, $usuari['contrasenya'])) {
        $_SESSION['usuari_id'] = $usuari['id'];
        $_SESSION['alies'] = $usuari['alies'];
        $_SESSION['rol'] = $usuari['rol'];
        echo json_encode(["ok" => true, "alies" => $usuari['alies'], "rol" => $usuari['rol']]);
    } else {
        echo json_encode(["ok" => false, "missatge" => "Usuari o contrasenya incorrectes"]);
    }
    exit;
}

// 3. COMPROVAR SESSIÓ ACTIVA
if ($accio == 'sessio') {
    if (isset($_SESSION['usuari_id'])) {
        echo json_encode(["logat" => true, "alies" => $_SESSION['alies'], "rol" => $_SESSION['rol']]);
    } else {
        echo json_encode(["logat" => false]);
    }
    exit;
}

// 4. TANCAR SESSIÓ (LOGOUT)
if ($accio == 'logout') {
    session_unset();
    session_destroy();
    echo json_encode(["ok" => true]);
    exit;
}

// CONTROL D'AUTORITZACIÓ: Cal tenir sessió iniciada per a la resta d'accions
if (!isset($_SESSION['usuari_id'])) {
    echo json_encode(["ok" => false, "missatge" => "No autoritzat. Inicia sessió primer"]);
    exit;
}

$usuari_id = $_SESSION['usuari_id'];
$rol_actual = $_SESSION['rol'];

// 5. LLISTAR ACTIVITATS
if ($accio == 'llistar_activitats') {
    $llista = $activitatsDao->llistarTotes();
    echo json_encode(["ok" => true, "activitats" => $llista]);
    exit;
}

// 6. CREAR ACTIVITAT (Només admin)
if ($accio == 'crear_activitat') {
    if ($rol_actual !== 'admin') {
        echo json_encode(["ok" => false, "missatge" => "Només els administradors poden crear activitats"]);
        exit;
    }
    $nom = htmlspecialchars(trim($dades['nom_activitat'] ?? ''), ENT_QUOTES, 'UTF-8');
    $horari = htmlspecialchars(trim($dades['horari'] ?? ''), ENT_QUOTES, 'UTF-8');
    $places = intval($dades['places_maximes'] ?? 0);
    $sala = htmlspecialchars(trim($dades['sala'] ?? ''), ENT_QUOTES, 'UTF-8');

    if (empty($nom) || empty($horari) || empty($sala) || $places <= 0) {
        echo json_encode(["ok" => false, "missatge" => "Tots els camps són obligatoris i les places han de ser més grans que 0"]);
        exit;
    }

    $activitatsDao->crear($nom, $horari, $places, $sala);
    echo json_encode(["ok" => true, "missatge" => "Activitat creada correctament"]);
    exit;
}

// 7. MODIFICAR ACTIVITAT (Només admin)
if ($accio == 'modificar_activitat') {
    if ($rol_actual !== 'admin') {
        echo json_encode(["ok" => false, "missatge" => "Només els administradors poden modificar activitats"]);
        exit;
    }
    $id = intval($dades['id'] ?? 0);
    $nom = htmlspecialchars(trim($dades['nom_activitat'] ?? ''), ENT_QUOTES, 'UTF-8');
    $horari = htmlspecialchars(trim($dades['horari'] ?? ''), ENT_QUOTES, 'UTF-8');
    $places = intval($dades['places_maximes'] ?? 0);
    $sala = htmlspecialchars(trim($dades['sala'] ?? ''), ENT_QUOTES, 'UTF-8');

    if ($id <= 0 || empty($nom) || empty($horari) || empty($sala) || $places <= 0) {
        echo json_encode(["ok" => false, "missatge" => "Dades no vàlides per modificar l'activitat"]);
        exit;
    }

    $activitatsDao->modificar($id, $nom, $horari, $places, $sala);
    echo json_encode(["ok" => true, "missatge" => "Activitat modificada correctament"]);
    exit;
}

// 8. ELIMINAR ACTIVITAT (Només admin)
if ($accio == 'eliminar_activitat') {
    if ($rol_actual !== 'admin') {
        echo json_encode(["ok" => false, "missatge" => "Només els administradors poden eliminar activitats"]);
        exit;
    }
    $id = intval($dades['id'] ?? 0);
    $activitatsDao->eliminar($id);
    echo json_encode(["ok" => true, "missatge" => "Activitat eliminada correctament"]);
    exit;
}

// 9. INSCRIURE'S A UNA ACTIVITAT (Amb regla de negoci de control d'aforament)
if ($accio == 'inscriure') {
    $activitat_id = intval($dades['activitat_id'] ?? 0);
    $activitat = $activitatsDao->obtenirPerId($activitat_id);

    if (!$activitat) {
        echo json_encode(["ok" => false, "missatge" => "L'activitat no existeix"]);
        exit;
    }
    if ($inscripcionsDao->jaEstaInscrit($usuari_id, $activitat_id)) {
        echo json_encode(["ok" => false, "missatge" => "Ja estàs inscrit en aquesta activitat"]);
        exit;
    }
    if (intval($activitat['places_ocupades']) >= intval($activitat['places_maximes'])) {
        echo json_encode(["ok" => false, "missatge" => "Aforament complet: no queden places disponibles per a aquesta activitat"]);
        exit;
    }

    $inscripcionsDao->inscriure($usuari_id, $activitat_id);
    echo json_encode(["ok" => true, "missatge" => "Inscripció confirmada correctament"]);
    exit;
}

// 10. LES MEVES INSCRIPCIONS (Consulta relacionada)
if ($accio == 'les_meves_inscripcions') {
    $inscripcions = $inscripcionsDao->llistarPerUsuari($usuari_id);
    echo json_encode(["ok" => true, "inscripcions" => $inscripcions]);
    exit;
}

// 11. CANCEL·LAR INSCRIPCIÓ
if ($accio == 'cancellar_inscripcio') {
    $inscripcio_id = intval($dades['inscripcio_id'] ?? 0);
    $inscripcionsDao->cancellar($inscripcio_id, $usuari_id);
    echo json_encode(["ok" => true, "missatge" => "Inscripció cancel·lada correctament"]);
    exit;
}

// 12. VEURE INSCRITS D'UNA ACTIVITAT (Consulta relacionada per a admin)
if ($accio == 'veure_inscrits') {
    $activitat_id = intval($_GET['activitat_id'] ?? 0);
    $inscrits = $inscripcionsDao->llistarInscritsPerActivitat($activitat_id);
    echo json_encode(["ok" => true, "inscrits" => $inscrits]);
    exit;
}
?>