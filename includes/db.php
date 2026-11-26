<?php
try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=akhk_directory;charset=utf8mb4",
        "akhk_app",
        "Akdn@2026",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (Exception $e) {
    die("Database connection failed");
}

