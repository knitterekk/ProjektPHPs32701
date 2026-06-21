<?php
class Database {
    private $host = "localhost";
    private $db_name = "rezerwacje_app";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4", $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Inicjalizacja bazy (OOP)
            require_once __DIR__ . '/../models/DatabaseSetup.php';
            DatabaseSetup::init($this->conn);
        } catch(PDOException $exception) {
            echo "Błąd połączenia z bazą danych: " . $exception->getMessage();
        }
        return $this->conn;
    }
}
?>