<?php
class Zasob {
    private $conn;
    private $table_name = "zasoby";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function pobierzWszystkie() {
        // Pobieranie pokoi wraz ze zgrupowanymi nazwami udogodnień
        $query = "SELECT z.*, GROUP_CONCAT(u.nazwa SEPARATOR ', ') as udogodnienia_tekst 
                  FROM " . $this->table_name . " z 
                  LEFT JOIN zasob_udogodnienie zu ON z.id = zu.zasob_id 
                  LEFT JOIN udogodnienia u ON zu.udogodnienie_id = u.id 
                  GROUP BY z.id 
                  ORDER BY z.cena ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function pobierzJeden($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function pobierzUdogodnieniaZasobu($id) {
        $query = "SELECT udogodnienie_id FROM zasob_udogodnienie WHERE zasob_id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function pobierzWszystkieUdogodnienia() {
        $stmt = $this->conn->prepare("SELECT * FROM udogodnienia ORDER BY nazwa ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function dodaj($nazwa, $opis, $cena, $udogodnienia = []) {
        $query = "INSERT INTO " . $this->table_name . " (nazwa, opis, cena) VALUES (:nazwa, :opis, :cena)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':nazwa', $nazwa);
        $stmt->bindParam(':opis', $opis);
        $stmt->bindParam(':cena', $cena);
        $wynik = $stmt->execute();

        if ($wynik) {
            $zasobId = $this->conn->lastInsertId();
            if (!empty($udogodnienia)) {
                $stmtU = $this->conn->prepare("INSERT INTO zasob_udogodnienie (zasob_id, udogodnienie_id) VALUES (?, ?)");
                foreach ($udogodnienia as $uid) {
                    $stmtU->execute([$zasobId, $uid]);
                }
            }
        }
        return $wynik;
    }

    public function edytuj($id, $nazwa, $opis, $cena, $udogodnienia = []) {
        $query = "UPDATE " . $this->table_name . " SET nazwa = :nazwa, opis = :opis, cena = :cena WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':nazwa', $nazwa);
        $stmt->bindParam(':opis', $opis);
        $stmt->bindParam(':cena', $cena);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $wynik = $stmt->execute();

        if ($wynik) {
            // Czyszczenie starych udogodnień i wgrywanie nowych
            $this->conn->prepare("DELETE FROM zasob_udogodnienie WHERE zasob_id = ?")->execute([$id]);
            if (!empty($udogodnienia)) {
                $stmtU = $this->conn->prepare("INSERT INTO zasob_udogodnienie (zasob_id, udogodnienie_id) VALUES (?, ?)");
                foreach ($udogodnienia as $uid) {
                    $stmtU->execute([$id, $uid]);
                }
            }
        }
        return $wynik;
    }

    public function usun($id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
?>