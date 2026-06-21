<?php
class Rezerwacja {
    private $conn;
    private $table_name = "rezerwacje";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function dodaj($zasob_id, $uzytkownik_id, $data_od, $data_do, $plik_sciezka = null, $kwota = 0.00) {
        $query = "INSERT INTO " . $this->table_name . " 
                  (zasob_id, uzytkownik_id, data_od, data_do, plik_sciezka, kwota) 
                  VALUES (:zasob_id, :uzytkownik_id, :data_od, :data_do, :plik_sciezka, :kwota)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':zasob_id', $zasob_id, PDO::PARAM_INT);
        $stmt->bindParam(':uzytkownik_id', $uzytkownik_id, PDO::PARAM_INT);
        $stmt->bindParam(':data_od', $data_od);
        $stmt->bindParam(':data_do', $data_do);
        $stmt->bindParam(':plik_sciezka', $plik_sciezka);
        $stmt->bindParam(':kwota', $kwota);
        return $stmt->execute();
    }

    public function edytujDaty($id, $uzytk_id, $zasob_id, $data_od, $data_do, $kwota) {
        $query = "UPDATE " . $this->table_name . " 
                  SET zasob_id = :zasob_id, 
                      data_od = :data_od, 
                      data_do = :data_do, 
                      kwota = :kwota, 
                      status_platnosci = CASE 
                          WHEN kwota_wplacona >= :kwota THEN 'oplacone' 
                          WHEN kwota_wplacona >= (:kwota * 0.3) THEN 'depozyt' 
                          ELSE 'nieoplacone' 
                      END 
                  WHERE id = :id AND uzytkownik_id = :uzytk_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':zasob_id', $zasob_id, PDO::PARAM_INT);
        $stmt->bindParam(':data_od', $data_od);
        $stmt->bindParam(':data_do', $data_do);
        $stmt->bindParam(':kwota', $kwota);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':uzytk_id', $uzytk_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function wyczyscPrzedawnione() {
        $query = "DELETE FROM " . $this->table_name . " 
                  WHERE status_platnosci = 'nieoplacone' 
                  AND data_utworzenia < (NOW() - INTERVAL 48 HOUR)";
        return $this->conn->prepare($query)->execute();
    }

    public function oplacDepozyt($id, $uzytk_id, $doplata) {
        $query = "UPDATE " . $this->table_name . " 
                  SET kwota_wplacona = kwota_wplacona + :doplata, 
                      status_platnosci = CASE 
                          WHEN (kwota_wplacona + :doplata) >= kwota THEN 'oplacone' 
                          ELSE 'depozyt' 
                      END 
                  WHERE id = :id AND uzytkownik_id = :uzytk_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':doplata', $doplata);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->bindParam(':uzytk_id', $uzytk_id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function czyZajety($zasob_id, $data_od, $data_do) {
        $query = "SELECT id FROM " . $this->table_name . " 
                  WHERE zasob_id = :zasob_id AND data_od < :data_do AND data_do > :data_od LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':zasob_id', $zasob_id, PDO::PARAM_INT);
        $stmt->bindParam(':data_od', $data_od);
        $stmt->bindParam(':data_do', $data_do);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function czyZajetyEdycja($zasob_id, $data_od, $data_do, $pomin_id) {
        $query = "SELECT id FROM " . $this->table_name . " 
                  WHERE zasob_id = :zasob_id AND data_od < :data_do AND data_do > :data_od AND id != :pomin_id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':zasob_id', $zasob_id, PDO::PARAM_INT);
        $stmt->bindParam(':data_od', $data_od);
        $stmt->bindParam(':data_do', $data_do);
        $stmt->bindParam(':pomin_id', $pomin_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function pobierzWszystkie($czyAdmin, $uzytk_id, $szukajTekst = '', $szukajId = '', $szukajData = '', $sortujPo = 'data_od', $kierunek = 'ASC', $limit = null, $offset = null) {
        $query = "SELECT r.id, r.uzytkownik_id, r.data_od, r.data_do, r.status_platnosci, 
                         r.plik_sciezka, r.kwota, r.kwota_wplacona, r.data_utworzenia, 
                         r.opinia_wystawiona, z.nazwa as zasob_nazwa, z.id as zasob_id, u.email as uzytkownik_email 
                  FROM " . $this->table_name . " r 
                  JOIN zasoby z ON r.zasob_id = z.id 
                  JOIN uzytkownicy u ON r.uzytkownik_id = u.id ";

        $warunki = [];
        if (!$czyAdmin) {
            $warunki[] = "r.uzytkownik_id = :uzytk_id";
        }
        if (!empty($szukajTekst)) {
            $warunki[] = "(z.nazwa LIKE :szukaj_tekst OR u.email LIKE :szukaj_tekst)";
        }
        if (!empty($szukajId)) {
            $warunki[] = "r.id = :szukaj_id";
        }
        if (!empty($szukajData)) {
            $warunki[] = "(DATE(r.data_od) = :szukaj_data OR DATE(r.data_do) = :szukaj_data)";
        }
        if (count($warunki) > 0) {
            $query .= " WHERE " . implode(" AND ", $warunki);
        }

        $mapowanieSortowania = [
            'id' => 'r.id',
            'data_od' => 'r.data_od',
            'data_do' => 'r.data_do',
            'status_platnosci' => 'r.status_platnosci',
            'zasob_nazwa' => 'z.nazwa',
            'uzytkownik_email' => 'u.email',
            'kwota' => 'r.kwota'
        ];

        $sortujPo = isset($mapowanieSortowania[$sortujPo]) ? $mapowanieSortowania[$sortujPo] : 'r.data_od';
        $kierunek = ($kierunek === 'DESC') ? 'DESC' : 'ASC';
        $query .= " ORDER BY " . $sortujPo . " " . $kierunek;

        if ($limit !== null && $offset !== null) {
            $query .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $this->conn->prepare($query);

        if (!$czyAdmin) {
            $stmt->bindParam(':uzytk_id', $uzytk_id, PDO::PARAM_INT);
        }
        if (!empty($szukajTekst)) {
            $s = "%$szukajTekst%";
            $stmt->bindParam(':szukaj_tekst', $s);
        }
        if (!empty($szukajId)) {
            $stmt->bindParam(':szukaj_id', $szukajId, PDO::PARAM_INT);
        }
        if (!empty($szukajData)) {
            $stmt->bindParam(':szukaj_data', $szukajData);
        }
        if ($limit !== null && $offset !== null) {
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt;
    }

    public function policzWszystkie($czyAdmin, $uzytk_id, $szukajTekst = '', $szukajId = '', $szukajData = '') {
        $query = "SELECT COUNT(*) as razem FROM " . $this->table_name . " r 
                  JOIN zasoby z ON r.zasob_id = z.id 
                  JOIN uzytkownicy u ON r.uzytkownik_id = u.id";

        $warunki = [];
        if (!$czyAdmin) {
            $warunki[] = "r.uzytkownik_id = :uzytk_id";
        }
        if (!empty($szukajTekst)) {
            $warunki[] = "(z.nazwa LIKE :szukaj_tekst OR u.email LIKE :szukaj_tekst)";
        }
        if (!empty($szukajId)) {
            $warunki[] = "r.id = :szukaj_id";
        }
        if (!empty($szukajData)) {
            $warunki[] = "(DATE(r.data_od) = :szukaj_data OR DATE(r.data_do) = :szukaj_data)";
        }
        if (count($warunki) > 0) {
            $query .= " WHERE " . implode(" AND ", $warunki);
        }

        $stmt = $this->conn->prepare($query);

        if (!$czyAdmin) {
            $stmt->bindParam(':uzytk_id', $uzytk_id, PDO::PARAM_INT);
        }
        if (!empty($szukajTekst)) {
            $s = "%$szukajTekst%";
            $stmt->bindParam(':szukaj_tekst', $s);
        }
        if (!empty($szukajId)) {
            $stmt->bindParam(':szukaj_id', $szukajId, PDO::PARAM_INT);
        }
        if (!empty($szukajData)) {
            $stmt->bindParam(':szukaj_data', $szukajData);
        }

        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC)['razem'];
    }

    public function pobierzJeden($id) {
        $stmt = $this->conn->prepare("SELECT * FROM " . $this->table_name . " WHERE id = :id LIMIT 1");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function usun($id) {
        $stmt = $this->conn->prepare("DELETE FROM " . $this->table_name . " WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function oznaczJakoOplacone($id) {
        $stmt = $this->conn->prepare("UPDATE " . $this->table_name . " SET status_platnosci = 'oplacone', kwota_wplacona = kwota WHERE id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function pobierzStatystyki() {
        $query = "SELECT COUNT(*) as lacznie, 
                         SUM(CASE WHEN kwota_wplacona >= kwota AND kwota > 0 THEN 1 ELSE 0 END) as oplacone, 
                         SUM(CASE WHEN kwota_wplacona < (kwota * 0.3) OR kwota_wplacona = 0 THEN 1 ELSE 0 END) as nieoplacone, 
                         SUM(kwota_wplacona) as suma_przychodow 
                  FROM " . $this->table_name;
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function pobierzZajeteTerminy() {
        $stmt = $this->conn->prepare("SELECT id as rezerwacja_id, zasob_id, data_od, data_do FROM " . $this->table_name);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function aktualizujPlik($id, $plik_sciezka) {
        $stmt = $this->conn->prepare("UPDATE " . $this->table_name . " SET plik_sciezka = :plik_sciezka WHERE id = :id");
        $stmt->bindParam(':plik_sciezka', $plik_sciezka);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public function dodajDoKolejki($zasob_id, $uzytkownik_id, $data_od, $data_do) {
        $query = "INSERT INTO kolejki (zasob_id, uzytkownik_id, data_od, data_do) 
                  VALUES (:zasob_id, :uzytkownik_id, :data_od, :data_do)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':zasob_id', $zasob_id, PDO::PARAM_INT);
        $stmt->bindParam(':uzytkownik_id', $uzytkownik_id, PDO::PARAM_INT);
        $stmt->bindParam(':data_od', $data_od);
        $stmt->bindParam(':data_do', $data_do);
        return $stmt->execute();
    }

    public function pobierzKolejke($uzytk_id = null) {
        $query = "SELECT k.*, z.nazwa as zasob_nazwa FROM kolejki k JOIN zasoby z ON k.zasob_id = z.id ";
        if ($uzytk_id) {
            $query .= "WHERE k.uzytkownik_id = :uid ";
        }
        $query .= "ORDER BY k.data_zgloszenia ASC";
        $stmt = $this->conn->prepare($query);
        if ($uzytk_id) {
            $stmt->bindParam(':uid', $uzytk_id, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt;
    }

    public function usunZKolejki($id, $uzytk_id = null, $czyAdmin = false) {
        $query = "DELETE FROM kolejki WHERE id = :id";
        if (!$czyAdmin) {
            $query .= " AND uzytkownik_id = :uid";
        }
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        if (!$czyAdmin) {
            $stmt->bindParam(':uid', $uzytk_id, PDO::PARAM_INT);
        }
        return $stmt->execute();
    }
}
?>