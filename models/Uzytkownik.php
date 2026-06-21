<?php
class Uzytkownik {
    private $conn;
    private $table_name = "uzytkownicy";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function zarejestruj($email, $haslo) {
        $query = "INSERT INTO " . $this->table_name . " (email, haslo) VALUES (:email, :haslo)";
        $stmt = $this->conn->prepare($query);

        $email = htmlspecialchars(strip_tags(trim($email)));
        $hashHasla = password_hash($haslo, PASSWORD_DEFAULT);

        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':haslo', $hashHasla);

        try {
            if ($stmt->execute()) return true;
        } catch (PDOException $e) {
            return false;
        }
        return false;
    }

    public function zaloguj($email, $haslo) {
        $query = "SELECT id, email, haslo, rola, motyw FROM " . $this->table_name . " WHERE email = :email LIMIT 1";
        $stmt = $this->conn->prepare($query);

        $email = htmlspecialchars(strip_tags(trim($email)));
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        $uzytkownik = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($uzytkownik && password_verify($haslo, $uzytkownik['haslo'])) {
            return $uzytkownik;
        }
        return false;
    }

    public function zapiszPreferencje($id, $motyw) {
        $query = "UPDATE " . $this->table_name . " SET motyw = :motyw WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':motyw', $motyw);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}