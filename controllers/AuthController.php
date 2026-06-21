<?php
class AuthController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function login() {
        $blad = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
            $haslo = isset($_POST['haslo']) ? $_POST['haslo'] : '';

            try {
                $stmt = $this->db->prepare("SELECT * FROM uzytkownicy WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($haslo, $user['haslo'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_rola'] = isset($user['rola']) ? $user['rola'] : 'uzytkownik';
                    $_SESSION['user_motyw'] = isset($user['motyw']) ? $user['motyw'] : 'light';

                    header("Location: index.php?strona=rezerwacje");
                    exit;
                } else {
                    $blad = "Nieprawidłowy email lub hasło.";
                }
            } catch (Exception $e) {
                $blad = "Wystąpił błąd logowania: " . $e->getMessage();
            }
        }
        // Ładowanie widoku logowania
        require_once 'views/auth/login.php';
    }

    public function rejestracja() {
        $blad = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
            $haslo = isset($_POST['haslo']) ? $_POST['haslo'] : '';
            $haslo2 = isset($_POST['haslo2']) ? $_POST['haslo2'] : '';

            if (empty($email) || empty($haslo)) {
                $blad = "Wypełnij wszystkie pola.";
            } elseif ($haslo !== $haslo2) {
                $blad = "Hasła nie są identyczne.";
            } else {
                try {
                    $hash = password_hash($haslo, PASSWORD_BCRYPT);
                    $stmt = $this->db->prepare("INSERT INTO uzytkownicy (email, haslo, rola) VALUES (?, ?, 'uzytkownik')");

                    if ($stmt->execute([$email, $hash])) {
                        $_SESSION['flash_sukces'] = "Konto założone! Możesz się teraz zalogować.";
                        header("Location: index.php?strona=login");
                        exit;
                    } else {
                        $blad = "Wystąpił błąd podczas zapisu do bazy danych.";
                    }
                } catch (Exception $e) {
                    $kod = $e->getCode();
                    if ($kod == 23000 || $kod === '23000') {
                        $blad = "Ten adres e-mail jest już zajęty.";
                    } else {
                        $blad = "Błąd SQL: " . $e->getMessage();
                    }
                }
            }
        }
        require_once 'views/auth/register.php';
    }

    public function logout() {
        session_unset();
        session_destroy();
        header("Location: index.php?strona=login");
        exit;
    }
}
?>