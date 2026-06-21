<?php
require_once 'models/Zasob.php';
require_once 'models/Rezerwacja.php';

class ZasobController {
    private $db;
    private $zasobModel;
    private $rezerwacjaModel;

    public function __construct($db) {
        $this->db = $db;
        // Inicjowanie modeli od razu w konstruktorze
        $this->zasobModel = new Zasob($this->db);
        $this->rezerwacjaModel = new Rezerwacja($this->db);
    }

    // GŁÓWNA FUNKCJA - Działa teraz jak spis treści i zarządca widoku
    public function index() {
        $this->sprawdzUprawnieniaAdmina();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->obsluzAkcjePost();
        }

        // Pobieranie filtrów z paska adresu URL
        $szukajTekst = trim(isset($_GET['szukaj_tekst']) ? $_GET['szukaj_tekst'] : '');
        $szukajId = trim(isset($_GET['szukaj_id']) ? $_GET['szukaj_id'] : '');
        $szukajData = trim(isset($_GET['szukaj_data']) ? $_GET['szukaj_data'] : '');
        $sort = isset($_GET['sort']) ? $_GET['sort'] : 'data_od';
        $dir = isset($_GET['dir']) ? $_GET['dir'] : 'ASC';

        if (isset($_GET['eksport']) && $_GET['eksport'] === 'csv') {
            $this->generujEksportCsv($szukajTekst, $szukajId, $szukajData, $sort, $dir);
        }

        // Przygotowanie danych do edycji, jeśli kliknięto przycisk "Edytuj"
        $zasobDoEdycji = null;
        $aktywneUdogodnienia = [];
        if (isset($_GET['edytuj'])) {
            $idEdycji = intval($_GET['edytuj']);
            $zasobDoEdycji = $this->zasobModel->pobierzJeden($idEdycji);
            $aktywneUdogodnienia = $this->zasobModel->pobierzUdogodnieniaZasobu($idEdycji);
        }

        // Pobieranie wszystkich danych potrzebnych do narysowania tabel w widoku
        $listaUdogodnien = $this->zasobModel->pobierzWszystkieUdogodnienia();
        $wynik = $this->zasobModel->pobierzWszystkie();
        $wszystkieRezerwacje = $this->rezerwacjaModel->pobierzWszystkie(true, null, $szukajTekst, $szukajId, $szukajData, $sort, $dir);
        $statystyki = $this->rezerwacjaModel->pobierzStatystyki();

        // Załadowanie pliku HTML z przekazanymi powyżej zmiennymi
        require_once 'views/zasoby/index.php';
    }

    private function sprawdzUprawnieniaAdmina() {
        $czyAdmin = (isset($_SESSION['user_rola']) && $_SESSION['user_rola'] === 'admin');
        if (!$czyAdmin) {
            header("Location: index.php?strona=rezerwacje");
            exit;
        }
    }

    private function obsluzAkcjePost() {
        $akcja = isset($_POST['akcja']) ? $_POST['akcja'] : '';
        $wybraneUdogodnienia = isset($_POST['udogodnienia']) ? $_POST['udogodnienia'] : [];
        $id = isset($_POST['id']) ? $_POST['id'] : null;

        switch ($akcja) {
            case 'dodaj':
            case 'edytuj':
                $nazwa = trim($_POST['nazwa'] ?? '');
                $opis = trim($_POST['opis'] ?? '');
                $cena = $_POST['cena'] ?? 0;

                // Walidacja po stronie serwera
                $bledy = [];
                if (empty($nazwa) || strlen($nazwa) < 3) {
                    $bledy[] = "Nazwa pokoju musi mieć co najmniej 3 znaki.";
                }
                if (empty($opis) || strlen($opis) < 10) {
                    $bledy[] = "Opis pokoju jest zbyt krótki (minimum 10 znaków).";
                }
                if (!is_numeric($cena) || $cena <= 0) {
                    $bledy[] = "Cena musi być poprawną liczbą większą od zera.";
                }

                if (count($bledy) > 0) {
                    $_SESSION['flash_blad'] = implode("<br>", $bledy);
                } else {
                    if ($akcja === 'dodaj') {
                        $this->zasobModel->dodaj($nazwa, $opis, $cena, $wybraneUdogodnienia);
                        $_SESSION['flash_sukces'] = "Pomyślnie dodano nowy pokój wraz z udogodnieniami.";
                    } else {
                        $this->zasobModel->edytuj($id, $nazwa, $opis, $cena, $wybraneUdogodnienia);
                        $_SESSION['flash_sukces'] = "Zaktualizowano dane pokoju i udogodnienia.";
                    }
                }
                break;
            case 'usun':
                $this->zasobModel->usun($id);
                $_SESSION['flash_sukces'] = "Pokój został usunięty z bazy.";
                break;
            case 'oplac_rezerwacje':
                $this->rezerwacjaModel->oznaczJakoOplacone($id);
                $_SESSION['flash_sukces'] = "Wpłata za rezerwację została zatwierdzona manualnie.";
                break;
        }

        header("Location: index.php?strona=zasoby");
        exit;
    }

    private function generujEksportCsv($szukajTekst, $szukajId, $szukajData, $sort, $dir) {
        $rezerwacjeCSV = $this->rezerwacjaModel->pobierzWszystkie(true, null, $szukajTekst, $szukajId, $szukajData, $sort, $dir);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=raport_rezerwacji_' . date('Y-m-d') . '.csv');
        echo "\xEF\xBB\xBF";

        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID Rezerwacji', 'Email Goscia', 'Pokoj', 'Data Zameldowania', 'Data Wymeldowania', 'Laczny Koszt (PLN)', 'Wplacono (PLN)', 'Status'], ';');

        while ($row = $rezerwacjeCSV->fetch(PDO::FETCH_ASSOC)) {
            $status = ($row['kwota_wplacona'] >= $row['kwota']) ? 'Oplacone' : (($row['kwota_wplacona'] > 0) ? 'Zadatek' : 'Nieoplacone');
            fputcsv($output, [
                $row['id'], $row['uzytkownik_email'], $row['zasob_nazwa'],
                $row['data_od'], $row['data_do'], number_format($row['kwota'], 2, '.', ''),
                number_format($row['kwota_wplacona'], 2, '.', ''), $status
            ], ';');
        }
        fclose($output);
        exit;
    }
}
?>