<?php

$host = "localhost";
$dbName = "glowcare";
$user = "root";
$password = "";

try {

    $dsn = "mysql:host=$host;dbname=$dbName;charset=utf8mb4";

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    $connexion = new PDO($dsn, $user, $password, $options);

} catch (PDOException $e) {

    die("Connexion échouée : " . $e->getMessage());

}