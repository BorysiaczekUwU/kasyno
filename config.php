<?php
// Ustawienia bazy danych
define('DB_SERVER', '127.0.0.1');
define('DB_USERNAME', 'casino_user');
define('DB_PASSWORD', 'casino_pass');
define('DB_NAME', 'casino');

// Utworzenie połączenia
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD);

// Sprawdzenie połączenia i utworzenie bazy danych, jeśli nie istnieje
if ($conn->connect_error) {
    die("Błąd połączenia z bazą danych: " . $conn->connect_error);
}

// Tworzenie bazy danych, jeśli nie istnieje
$conn->query("CREATE DATABASE IF NOT EXISTS " . DB_NAME);

// Wybór bazy danych
$conn->select_db(DB_NAME);

// Utworzenie tabeli users, jeśli nie istnieje
$createTableSql = "
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    balance DECIMAL(10, 2) NOT NULL DEFAULT 200.00,
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_daily_bonus DATE DEFAULT NULL
);";
if (!$conn->query($createTableSql)) {
    die("Błąd podczas tworzenia tabeli 'users': " . $conn->error);
}

// Ustawienie kodowania znaków
$conn->set_charset("utf8mb4");

// Start sesji
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
