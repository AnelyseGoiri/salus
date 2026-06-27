<?php
$host = "localhost";
$user = "root";
$pass = ""; // Coloque a senha do seu banco de dados local se houver
$db   = "salus";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro ao conectar ao banco salus: " . $e->getMessage());
}