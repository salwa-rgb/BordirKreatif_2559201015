<?php
$host     = 'localhost';
$user     = 'root';
$password = '';
$database = 'db_bordirkreatif_2559201015';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli($host, $user, $password, $database, 3306);
    $koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    exit('Koneksi database gagal. Pastikan MySQL di XAMPP sudah jalan.');
}