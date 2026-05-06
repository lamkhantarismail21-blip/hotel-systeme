<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "stockdb";

$conn = new mysqli($host, $user, $pass, $db);

// check connexion
if ($conn->connect_error) {
    die("❌ Erreur connexion: " . $conn->connect_error);
}

// charset (مهم بزاف)
$conn->set_charset("utf8");
?>