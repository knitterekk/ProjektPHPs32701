<?php
require_once 'models/Rezerwacja.php';
require_once 'models/Zasob.php';

class RezerwacjaController {
    private $db;
    private $rezerwacjaModel;
    private $zasobModel;
    private $uzytk_id;
    private $czyAdmin;

    public function __construct($db) {
        $this->db = $db;
        $this->rezerwacjaModel = new Rezerwacja($this->db);
        $this->zasobModel = new Zasob($this->db);
        $this->uzytk_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
        $this->czyAdmin = (isset($_SESSION['user_rola']) && $_SESSION['user_rola'] === 'admin');
    }

    // GŁÓWNA FUNKCJA - Zbiera parametry i renderuje widok
    public function index() {
        $this->rezerwacjaModel->wyczyscPrzedawnione();

        // Zmienne domyślne dla formularza
        $blad = null;
        $zachowaneDane = ['zasob_id' => '', 'data_od' => '', 'data_do' => ''];
        $rezerwacjaDoEdycji = null;

        // 1. Obsługa akcji formularzy (POST)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $wynikPost = $this->obsluzAkcjePost();

            // Jeśli zapis się udał (funkcja zwróciła true), odświeżamy stronę
            if ($wynikPost === true) {
                header("Location: index.php?strona=rezerwacje");
                exit;
            } else {
                // Jeśli był błąd walidacji, wyciągamy błędy do wyświetlenia
                $blad = $wynikPost['blad'];
                $zachowaneDane = isset($wynikPost['zachowaneDane']) ? $wynikPost['zachowaneDane'] : $zachowaneDane;
            }
        }

        // 2. Pobieranie parametrów z paska URL (Filtry i Paginacja)
        $szukajTekst = trim(isset($_GET['szukaj_tekst']) ? $_GET['szukaj_tekst'] : '');
        $szukajId = trim(isset($_GET['szukaj_id']) ? $_GET['szukaj_id'] : '');
        $szukajData = trim(isset($_GET['szukaj_data']) ? $_GET['szukaj_data'] : '');
        $sort = isset($_GET['sort']) ? $_GET['sort'] : 'data_od';
        $dir = isset($_GET['dir']) ? $_GET['dir'] : 'ASC';
        $limit = 5;
        $p = max(1, intval(isset($_GET['p']) ? $_GET['p'] : 1));
        $offset = ($p - 1) * $limit;

        // 3. Eksport do CSV
        if (isset($_GET['eksport']) && $_GET['eksport'] === 'csv') {
            $this->generujEksportCsv($szukajTekst, $szukajId, $szukajData, $sort, $dir);
        }

        // 4. Załadowanie danych do edytora
        if (isset($_GET['edytuj'])) {
            $rez = $this->rezerwacjaModel->pobierzJeden($_GET['edytuj']);
            if ($rez && $rez['uzytkownik_id'] == $this->uzytk_id) {
                $rezerwacjaDoEdycji = $rez;
                $zachowaneDane = [
                    'zasob_id' => $rez['zasob_id'],
                    'data_od' => date('Y-m-d', strtotime($rez['data_od'])),
                    'data_do' => date('Y-m-d', strtotime($rez['data_do']))
                ];
            }
        }

        // 5. Pobranie danych do tabel i formularza HTML
        $powiadomieniaKolejki = $this->pobierzZwolnioneMiejscaZKolejki();
        $rezerwacje = $this->rezerwacjaModel->pobierzWszystkie(false, $this->uzytk_id, $szukajTekst, $szukajId, $szukajData, $sort, $dir, $limit, $offset);
        $total = $this->rezerwacjaModel->policzWszystkie(false, $this->uzytk_id, $szukajTekst, $szukajId, $szukajData);
        $liczbaStron = ceil($total / $limit);
        $kolejka = $this->rezerwacjaModel->pobierzKolejke($this->uzytk_id);
        $zajeteDaty = json_encode($this->rezerwacjaModel->pobierzZajeteTerminy());

        $zasobyQuery = $this->db->query("SELECT z.*, IFNULL(AVG(o.ocena), 0) as srednia_ocen, GROUP_CONCAT(u.nazwa SEPARATOR ', ') as udogodnienia_tekst FROM zasoby z LEFT JOIN zasob_udogodnienie zu ON z.id = zu.zasob_id LEFT JOIN udogodnienia u ON zu.udogodnienie_id = u.id LEFT JOIN opinie o ON z.id = o.zasob_id GROUP BY z.id");
        $zasobyList = $zasobyQuery->fetchAll(PDO::FETCH_ASSOC);


        // Przekazanie właściwości klasy do zwykłych zmiennych dla widoku HTML
        $czyAdmin = $this->czyAdmin;
        $uzytk_id = $this->uzytk_id;

        // Wygenerowanie widoku
        require_once 'views/rezerwacje/index.php';
    }

    // --- PRYWATNE FUNKCJE POMOCNICZE (Modularyzacja Kodu) ---

    private function obsluzAkcjePost() {
        $akcja = isset($_POST['akcja']) ? $_POST['akcja'] : 'dodaj';
        $id = isset($_POST['id']) ? $_POST['id'] : null;

        switch ($akcja) {
            case 'usun':
                return $this->usunRezerwacje($id);
            case 'oplac_depozyt':
                return $this->przetworzPlatnosc($id, 0.3); // Wymaga 30% kwoty
            case 'oplac_calosc':
                return $this->przetworzPlatnosc($id, 1.0); // Wymaga 100% kwoty
            case 'dodaj_opinie':
                return $this->zapiszOpinie($id);
            case 'usun_z_kolejki':
                if ($id) $this->rezerwacjaModel->usunZKolejki($id, $this->uzytk_id, $this->czyAdmin);
                return true;
            case 'zapisz_kolejka':
                return $this->zapiszDoKolejki();
            case 'wgraj_plik':
                return $this->wgrajZalacznik($id);
            case 'dodaj':
            case 'edytuj':
                return $this->przetworzFormularzRezerwacji($akcja, $id);
            default:
                return true;
        }
    }

    private function przetworzFormularzRezerwacji($akcja, $id_edycji) {
        $zasob_id = isset($_POST['zasob_id']) ? $_POST['zasob_id'] : null;
        $data_od_raw = isset($_POST['data_od']) ? $_POST['data_od'] : '';
        $data_do_raw = isset($_POST['data_do']) ? $_POST['data_do'] : '';
        $kod_rabatowy = trim(isset($_POST['kod_rabatowy']) ? $_POST['kod_rabatowy'] : '');

        $zachowane = ['zasob_id' => $zasob_id, 'data_od' => $data_od_raw, 'data_do' => $data_do_raw];

        if (!$zasob_id || empty($data_od_raw) || empty($data_do_raw)) {
            return ['blad' => "Wypełnij cały formularz.", 'zachowaneDane' => $zachowane];
        }

        $data_od_baza = date('Y-m-d', strtotime($data_od_raw)) . ' 15:00:00';
        $data_do_baza = date('Y-m-d', strtotime($data_do_raw)) . ' 11:00:00';

        if (strtotime(date('Y-m-d', strtotime($data_od_raw))) < strtotime(date('Y-m-d'))) {
            return ['blad' => "Nie możesz zarezerwować terminu w przeszłości!", 'zachowaneDane' => $zachowane];
        }
        if (strtotime(date('Y-m-d', strtotime($data_do_raw))) <= strtotime(date('Y-m-d', strtotime($data_od_raw)))) {
            return ['blad' => "Data wymeldowania musi być późniejsza niż data zameldowania!", 'zachowaneDane' => $zachowane];
        }

        // Sprawdzanie konfliktów terminów
        $konflikt = ($akcja === 'edytuj' && $id_edycji)
            ? $this->rezerwacjaModel->czyZajetyEdycja($zasob_id, $data_od_baza, $data_do_baza, $id_edycji)
            : $this->rezerwacjaModel->czyZajety($zasob_id, $data_od_baza, $data_do_baza);

        if ($konflikt) {
            return ['blad' => "Niestety, wybrany termin jest już częściowo lub w całości zajęty!", 'zachowaneDane' => $zachowane];
        }

        // Obliczanie zniżki i kosztów
        $znizka_procent = 0;
        if (!empty($kod_rabatowy)) {
            $promo = $this->db->prepare("SELECT znizka_procent FROM promocje WHERE kod = ?");
            $promo->execute([$kod_rabatowy]);
            $p = $promo->fetch(PDO::FETCH_ASSOC);
            if ($p) {
                $znizka_procent = $p['znizka_procent'];
            } else {
                return ['blad' => "Błędny kod rabatowy.", 'zachowaneDane' => $zachowane];
            }
        }

        $z = $this->zasobModel->pobierzJeden($zasob_id);
        $liczbaDob = (strtotime($data_do_baza) - strtotime($data_od_baza)) / 86400;
        $kwota = ($z['cena'] * $liczbaDob) * (1 - ($znizka_procent / 100));

        if ($akcja === 'edytuj' && $id_edycji) {
            $this->rezerwacjaModel->edytujDaty($id_edycji, $this->uzytk_id, $zasob_id, $data_od_baza, $data_do_baza, $kwota);
            $_SESSION['flash_sukces'] = "Zmieniono daty pobytu.";
        } else {
            // Kod zapisywania pliku przy dodawaniu
            $sciezka = null;
            if (isset($_FILES['zalacznik']) && $_FILES['zalacznik']['error'] === UPLOAD_ERR_OK) {
                $s = 'uploads/' . time() . '_' . basename($_FILES['zalacznik']['name']);
                if (move_uploaded_file($_FILES['zalacznik']['tmp_name'], $s)) {
                    $sciezka = $s;
                }
            }
            $this->rezerwacjaModel->dodaj($zasob_id, $this->uzytk_id, $data_od_baza, $data_do_baza, $sciezka, $kwota);
            $_SESSION['flash_sukces'] = "Pokój został zarezerwowany pomyślnie!";
        }
        return true;
    }

    private function zapiszDoKolejki() {
        $zasob_id = isset($_POST['zasob_id']) ? $_POST['zasob_id'] : null;
        $data_od_raw = isset($_POST['data_od']) ? $_POST['data_od'] : '';
        $data_do_raw = isset($_POST['data_do']) ? $_POST['data_do'] : '';
        $zachowane = ['zasob_id' => $zasob_id, 'data_od' => $data_od_raw, 'data_do' => $data_do_raw];

        if (!$zasob_id || empty($data_od_raw) || empty($data_do_raw)) {
            return ['blad' => "Wypełnij cały formularz.", 'zachowaneDane' => $zachowane];
        }

        if (strtotime(date('Y-m-d', strtotime($data_od_raw))) < strtotime(date('Y-m-d'))) {
            return ['blad' => "Nie możesz zapisać się do kolejki w przeszłości!", 'zachowaneDane' => $zachowane];
        }
        if (strtotime(date('Y-m-d', strtotime($data_do_raw))) <= strtotime(date('Y-m-d', strtotime($data_od_raw)))) {
            return ['blad' => "Data wymeldowania musi być późniejsza niż data zameldowania!", 'zachowaneDane' => $zachowane];
        }

        $data_od = date('Y-m-d', strtotime($data_od_raw)) . ' 15:00:00';
        $data_do = date('Y-m-d', strtotime($data_do_raw)) . ' 11:00:00';

        $this->rezerwacjaModel->dodajDoKolejki($zasob_id, $this->uzytk_id, $data_od, $data_do);
        $_SESSION['flash_sukces'] = "Zapisano na listę rezerwową.";
        return true;
    }

    private function usunRezerwacje($id) {
        if (!$id) return true;
        $rez = $this->rezerwacjaModel->pobierzJeden($id);
        if ($rez && ($this->czyAdmin || $rez['uzytkownik_id'] == $this->uzytk_id)) {
            if (!empty($rez['plik_sciezka']) && file_exists($rez['plik_sciezka'])) {
                unlink($rez['plik_sciezka']);
            }
            $this->rezerwacjaModel->usun($id);
            $_SESSION['flash_sukces'] = "Rezerwacja anulowana.";
        }
        return true;
    }

    private function przetworzPlatnosc($id, $procentOczekiwany) {
        if (!$id) return true;
        $rez = $this->rezerwacjaModel->pobierzJeden($id);
        if ($rez && $rez['uzytkownik_id'] == $this->uzytk_id) {
            $brakuje = ($rez['kwota'] * $procentOczekiwany) - $rez['kwota_wplacona'];
            if ($brakuje > 0) {
                $this->rezerwacjaModel->oplacDepozyt($id, $this->uzytk_id, $brakuje);
            }
        }
        return true;
    }

    private function zapiszOpinie($id) {
        $ocena = intval(isset($_POST['ocena']) ? $_POST['ocena'] : 5);
        $komentarz = trim(isset($_POST['komentarz']) ? $_POST['komentarz'] : '');
        if ($id && $ocena >= 1 && $ocena <= 5) {
            $rez = $this->rezerwacjaModel->pobierzJeden($id);
            if ($rez && $rez['uzytkownik_id'] == $this->uzytk_id && $rez['opinia_wystawiona'] == 0) {
                $st = $this->db->prepare("INSERT INTO opinie (zasob_id, uzytkownik_id, ocena, komentarz) VALUES (?, ?, ?, ?)");
                $st->execute([$rez['zasob_id'], $this->uzytk_id, $ocena, $komentarz]);
                $this->db->prepare("UPDATE rezerwacje SET opinia_wystawiona = 1 WHERE id = ?")->execute([$id]);
                $_SESSION['flash_sukces'] = "Opinia została zapisana.";
            }
        }
        return true;
    }

    private function wgrajZalacznik($id) {
        if ($id && isset($_FILES['nowy_zalacznik']) && $_FILES['nowy_zalacznik']['error'] === UPLOAD_ERR_OK) {
            $rez = $this->rezerwacjaModel->pobierzJeden($id);
            if ($rez && $rez['uzytkownik_id'] == $this->uzytk_id) {
                $sciezka = 'uploads/' . time() . '_' . basename($_FILES['nowy_zalacznik']['name']);
                if (move_uploaded_file($_FILES['nowy_zalacznik']['tmp_name'], $sciezka)) {
                    if (!empty($rez['plik_sciezka']) && file_exists($rez['plik_sciezka'])) {
                        unlink($rez['plik_sciezka']);
                    }
                    $this->rezerwacjaModel->aktualizujPlik($id, $sciezka);
                }
            }
        }
        return true;
    }

    private function pobierzZwolnioneMiejscaZKolejki() {
        $powiadomienia = [];
        $mojaKolejka = $this->rezerwacjaModel->pobierzKolejke($this->uzytk_id)->fetchAll(PDO::FETCH_ASSOC);
        foreach($mojaKolejka as $wpis) {
            if (!$this->rezerwacjaModel->czyZajety($wpis['zasob_id'], $wpis['data_od'], $wpis['data_do'])) {
                $powiadomienia[] = $wpis;
            }
        }
        return $powiadomienia;
    }

    private function generujEksportCsv($szukajTekst, $szukajId, $szukajData, $sort, $dir) {
        $eksportWynik = $this->rezerwacjaModel->pobierzWszystkie(false, $this->uzytk_id, $szukajTekst, $szukajId, $szukajData, $sort, $dir);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=moje_rezerwacje_' . date('Y-m-d') . '.csv');
        echo "\xEF\xBB\xBF";

        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID Rezerwacji', 'Pokoj', 'Data Zameldowania', 'Data Wymeldowania', 'Kwota Calkowita (PLN)', 'Wplacono (PLN)', 'Status'], ';');
        while ($row = $eksportWynik->fetch(PDO::FETCH_ASSOC)) {
            $status = ($row['kwota_wplacona'] >= $row['kwota']) ? 'Oplacone' : (($row['kwota_wplacona'] > 0) ? 'Zadatek' : 'Nieoplacone');
            fputcsv($output, [$row['id'], $row['zasob_nazwa'], $row['data_od'], $row['data_do'], number_format($row['kwota'], 2, '.', ''), number_format($row['kwota_wplacona'], 2, '.', ''), $status], ';');
        }
        fclose($output);
        exit;
    }
}
?>