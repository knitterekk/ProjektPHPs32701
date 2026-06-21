<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

if (isset($_GET['zmien_jezyk'])) {
    $_SESSION['lang'] = $_GET['zmien_jezyk'];
    $url = strtok($_SERVER["REQUEST_URI"], '?');
    $query = $_GET;
    unset($query['zmien_jezyk']);
    header("Location: " . $url . (http_build_query($query) ? '?' . http_build_query($query) : ''));
    exit;
}

require_once 'config/database.php';
require_once 'controllers/AuthController.php';
require_once 'controllers/ZasobController.php';
require_once 'controllers/RezerwacjaController.php';

try {
    $database = new Database();
    $db = $database->getConnection();

    $strona = isset($_GET['strona']) ? $_GET['strona'] : 'login';

    $obecnyJezyk = isset($_SESSION['lang']) ? $_SESSION['lang'] : 'pl';
    $stmtTlumaczenia = $db->prepare("SELECT klucz, wartosc FROM tlumaczenia WHERE jezyk = ?");
    $stmtTlumaczenia->execute([$obecnyJezyk]);
    $GLOBALS['t'] = [];
    while ($row = $stmtTlumaczenia->fetch(PDO::FETCH_ASSOC)) {
        $GLOBALS['t'][$row['klucz']] = $row['wartosc'];
    }

    if (!isset($_SESSION['user_id']) && $strona !== 'login' && $strona !== 'rejestracja') {
        header("Location: index.php?strona=login");
        exit;
    }

    switch ($strona) {
        case 'login':
            $auth = new AuthController($db);
            $auth->login();
            break;

        case 'rejestracja':
            $auth = new AuthController($db);
            $auth->rejestracja();
            break;

        case 'logout':
            $auth = new AuthController($db);
            $auth->logout();
            break;

        case 'zasoby':
            $zasoby = new ZasobController($db);
            $zasoby->index();
            break;

        case 'rezerwacje':
            $rezerwacje = new RezerwacjaController($db);
            $rezerwacje->index();
            break;

        case 'zmien_motyw':
            $aktualnyMotyw = isset($_SESSION['user_motyw']) ? $_SESSION['user_motyw'] : 'light';
            $nowyMotyw = $aktualnyMotyw === 'light' ? 'dark' : 'light';
            $_SESSION['user_motyw'] = $nowyMotyw;
            if (isset($_SESSION['user_id'])) {
                $stmt = $db->prepare("UPDATE uzytkownicy SET motyw = ? WHERE id = ?");
                $stmt->execute([$nowyMotyw, $_SESSION['user_id']]);
            }
            header("Location: " . (isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php?strona=rezerwacje'));
            exit;

        case 'opinie':
            $czyAdmin = (isset($_SESSION['user_rola']) && $_SESSION['user_rola'] === 'admin');
            $uzytkId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['akcja'])) {
                $idOpinii = intval(isset($_POST['id']) ? $_POST['id'] : 0);
                $stmtCheck = $db->prepare("SELECT uzytkownik_id FROM opinie WHERE id = ?");
                $stmtCheck->execute([$idOpinii]);
                $wlascicielId = $stmtCheck->fetchColumn();

                if ($_POST['akcja'] === 'usun_opinie' && ($czyAdmin || $wlascicielId == $uzytkId)) {
                    $db->prepare("DELETE FROM opinie WHERE id = ?")->execute([$idOpinii]);
                    $_SESSION['flash_sukces'] = "Opinia została pomyślnie usunięta.";
                } elseif ($_POST['akcja'] === 'edytuj_opinie' && $wlascicielId == $uzytkId) {
                    $nowaOcena = intval(isset($_POST['ocena']) ? $_POST['ocena'] : 5);
                    $nowyKomentarz = trim(isset($_POST['komentarz']) ? $_POST['komentarz'] : '');
                    if ($nowaOcena >= 1 && $nowaOcena <= 5 && !empty($nowyKomentarz)) {
                        $db->prepare("UPDATE opinie SET ocena = ?, komentarz = ? WHERE id = ?")->execute([$nowaOcena, $nowyKomentarz, $idOpinii]);
                        $_SESSION['flash_sukces'] = "Opinia została zaktualizowana.";
                    }
                }
                header("Location: index.php?strona=opinie");
                exit;
            }

            $opinieResult = $db->query("SELECT o.*, z.nazwa as pokoj_nazwa, u.email FROM opinie o JOIN zasoby z ON o.zasob_id = z.id JOIN uzytkownicy u ON o.uzytkownik_id = u.id ORDER BY z.nazwa ASC, o.data_dodania DESC");
            require_once 'views/opinie/index.php';
            break;

        default:
            http_response_code(404);
            require_once 'views/errors/404.php';
            exit;
    }
}
catch (Throwable $e) {

}