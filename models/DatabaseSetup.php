<?php
class DatabaseSetup {
    public static function init($db) {
        $queries = [
            "CREATE TABLE IF NOT EXISTS uzytkownicy (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(255) NOT NULL UNIQUE,
                haslo VARCHAR(255) NOT NULL,
                rola ENUM('admin', 'uzytkownik') DEFAULT 'uzytkownik',
                motyw VARCHAR(20) DEFAULT 'light',
                data_utworzenia TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS zasoby (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nazwa VARCHAR(100) NOT NULL,
                opis TEXT,
                cena DECIMAL(10, 2) NOT NULL,
                data_utworzenia TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS udogodnienia (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nazwa VARCHAR(100) NOT NULL,
                data_utworzenia TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS zasob_udogodnienie (
                zasob_id INT,
                udogodnienie_id INT,
                PRIMARY KEY (zasob_id, udogodnienie_id),
                FOREIGN KEY (zasob_id) REFERENCES zasoby(id) ON DELETE CASCADE,
                FOREIGN KEY (udogodnienie_id) REFERENCES udogodnienia(id) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS rezerwacje (
                id INT AUTO_INCREMENT PRIMARY KEY,
                zasob_id INT,
                uzytkownik_id INT,
                data_od DATETIME NOT NULL,
                data_do DATETIME NOT NULL,
                plik_sciezka VARCHAR(255) DEFAULT NULL,
                kwota DECIMAL(10, 2) DEFAULT 0.00,
                kwota_wplacona DECIMAL(10, 2) DEFAULT 0.00,
                status_platnosci ENUM('nieoplacone', 'depozyt', 'oplacone') DEFAULT 'nieoplacone',
                opinia_wystawiona TINYINT(1) DEFAULT 0,
                data_utworzenia TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (zasob_id) REFERENCES zasoby(id) ON DELETE CASCADE,
                FOREIGN KEY (uzytkownik_id) REFERENCES uzytkownicy(id) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS kolejki (
                id INT AUTO_INCREMENT PRIMARY KEY,
                zasob_id INT,
                uzytkownik_id INT,
                data_od DATETIME NOT NULL,
                data_do DATETIME NOT NULL,
                data_zgloszenia TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (zasob_id) REFERENCES zasoby(id) ON DELETE CASCADE,
                FOREIGN KEY (uzytkownik_id) REFERENCES uzytkownicy(id) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS opinie (
                id INT AUTO_INCREMENT PRIMARY KEY,
                zasob_id INT,
                uzytkownik_id INT,
                ocena INT NOT NULL CHECK (ocena >= 1 AND ocena <= 5),
                komentarz TEXT,
                data_dodania TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (zasob_id) REFERENCES zasoby(id) ON DELETE CASCADE,
                FOREIGN KEY (uzytkownik_id) REFERENCES uzytkownicy(id) ON DELETE CASCADE
            )",
            "CREATE TABLE IF NOT EXISTS promocje (
                id INT AUTO_INCREMENT PRIMARY KEY,
                kod VARCHAR(50) NOT NULL UNIQUE,
                znizka_procent INT NOT NULL,
                data_utworzenia TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS tlumaczenia (
                id INT AUTO_INCREMENT PRIMARY KEY,
                jezyk VARCHAR(5) NOT NULL,
                klucz VARCHAR(100) NOT NULL,
                wartosc TEXT NOT NULL,
                UNIQUE KEY (jezyk, klucz)
            ) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        ];

        foreach ($queries as $query) {
            $db->exec($query);
        }


        $db->exec("UPDATE tlumaczenia SET wartosc = '💬 Opinie' WHERE klucz = 'zakladka_opinie' AND jezyk = 'pl'");
        $db->exec("UPDATE tlumaczenia SET wartosc = '💬 Reviews' WHERE klucz = 'zakladka_opinie' AND jezyk = 'en'");
        $db->exec("UPDATE tlumaczenia SET wartosc = '🌓 Motyw' WHERE klucz = 'motyw' AND jezyk = 'pl'");
        $db->exec("UPDATE tlumaczenia SET wartosc = '🌓 Theme' WHERE klucz = 'motyw' AND jezyk = 'en'");

        $stmt = $db->query("SELECT COUNT(*) FROM tlumaczenia");
        if ($stmt->fetchColumn() == 0) {
            self::seedTranslations($db);
        }
    }

    private static function seedTranslations($db) {
        $tlumaczenia = [
            'pl' => [
                'tytul' => 'System Rezerwacji',
                'rezerwuj_pobyt' => 'Zarezerwuj pobyt',
                'wybierz_pokoj' => 'Wybierz pokój z listy',
                'zameldowanie' => 'Data zameldowania (od 15:00)',
                'wymeldowanie' => 'Data wymeldowania (do 11:00)',
                'kod_rab' => 'Kod rabatowy',
                'btn_rezerwuj' => 'Zarezerwuj pokój',
                'moje_pobyty' => 'Moje pobyty',
                'wyloguj' => 'Wyloguj',
                'lista_rez' => 'Twoje zapisy',
                'zakladka_opinie' => '💬 Opinie',
                'zarzadzanie' => 'Zarządzanie',
                'motyw' => '🌓 Motyw'
            ],
            'en' => [
                'tytul' => 'Reservation System',
                'rezerwuj_pobyt' => 'Book a Stay',
                'wybierz_pokoj' => 'Choose a room',
                'zameldowanie' => 'Check-in (from 15:00)',
                'wymeldowanie' => 'Check-out (until 11:00)',
                'kod_rab' => 'Promo code',
                'btn_rezerwuj' => 'Book room',
                'moje_pobyty' => 'My stays',
                'wyloguj' => 'Logout',
                'lista_rez' => 'Waiting list',
                'zakladka_opinie' => '💬 Reviews',
                'zarzadzanie' => 'Management',
                'motyw' => '🌓 Theme'
            ]
        ];

        $stmt = $db->prepare("INSERT INTO tlumaczenia (jezyk, klucz, wartosc) VALUES (?, ?, ?)");
        foreach ($tlumaczenia as $lang => $keys) {
            foreach ($keys as $key => $val) {
                $stmt->execute([$lang, $key, $val]);
            }
        }
    }
}
?>
