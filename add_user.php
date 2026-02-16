<?php
// Inclure la configuration de la base de données
include('config.php');  // Assurez-vous que le fichier config.php existe et contient la connexion à la base de données

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupérer les données du formulaire
    $nom = $_POST['nom'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $subject = $_POST['subject'];
    $type = $_POST['type'];
    $newsletter = $_POST['newsletter'];
    $message = $_POST['message'];

    // Préparer la requête SQL pour insérer les données dans la table "users"
    $sql = "INSERT INTO users (nom, email, phone, subject, type, newsletter, message) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    try {
        // Préparer la requête SQL
        $stmt = $conx->prepare($sql);
        
        // Exécuter la requête avec les valeurs du formulaire
        $stmt->execute([$nom, $email, $phone, $subject, $type, $newsletter, $message]);

        // Rediriger vers index.php après l'ajout réussi
        header("Location: index.php");
        exit(); // Assurez-vous d'utiliser exit() après header() pour arrêter l'exécution du script
    } catch (PDOException $e) {
        // Afficher l'erreur en cas de problème avec la base de données
        echo "Erreur: " . $e->getMessage();
    }
}
?>
