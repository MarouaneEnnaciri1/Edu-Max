<?php
$host = "localhost";
$dbname = "EduMax"; // Vérifie bien le nom ici
$user = "root"; // Par défaut sur XAMPP/WAMP
$pass = ""; // Mot de passe vide sur XAMPP

try {
    $conx = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $conx->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>
