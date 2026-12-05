<?php
// Salin menjadi config.php lalu isi. config.php tidak di-commit.
// Pakai user baca-saja (lihat sql/user_baca.sql).
$pdo = new PDO(
    'pgsql:host=localhost;port=5432;dbname=dw_kelompok_8',
    'dw_baca',
    'ganti-kata-sandi',
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);