<?php
session_start();
include('config.php');

// Récupérer les paramètres du cours
$titre = isset($_POST['titre']) ? htmlspecialchars($_POST['titre']) : '';
$prix = isset($_POST['prix']) ? floatval($_POST['prix']) : 0;
$professeur = isset($_POST['professeur']) ? htmlspecialchars($_POST['professeur']) : 'Instructeur';

// Vérifier que les paramètres sont valides
if (empty($titre) || $prix <= 0) {
    header('Location: index.php');
    exit;
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    // Mémoriser le cours dans la session pour après la connexion
    $_SESSION['pending_cart'] = [
        'titre' => $titre,
        'prix' => $prix,
        'professeur' => $professeur
    ];
    
    // Rediriger vers la connexion
    header('Location: login.php?type=etudiant');
    exit;
}

// L'utilisateur est connecté, ajouter au panier
$user_id = $_SESSION['user_id'];

// Créer la table si elle n'existe pas
try {
    $checkTableSQL = "CREATE TABLE IF NOT EXISTS `paniers` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `etudiant_id` INT NOT NULL,
        `cours_id` INT,
        `titre_cours` VARCHAR(255),
        `prix` DECIMAL(10, 2),
        `professeur` VARCHAR(100),
        `date_ajout` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY `etudiant_id` (`etudiant_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    $conx->exec($checkTableSQL);
    
    // Ajouter les colonnes manquantes si elles n'existent pas (pour la migration)
    try {
        $conx->exec("ALTER TABLE paniers ADD COLUMN titre_cours VARCHAR(255) AFTER cours_id;");
    } catch (Exception $e) { /* Colonne existe déjà */ }
    try {
        $conx->exec("ALTER TABLE paniers ADD COLUMN prix DECIMAL(10, 2) AFTER titre_cours;");
    } catch (Exception $e) { /* Colonne existe déjà */ }
    try {
        $conx->exec("ALTER TABLE paniers ADD COLUMN professeur VARCHAR(100) AFTER prix;");
    } catch (Exception $e) { /* Colonne existe déjà */ }
} catch (PDOException $e) {
    error_log("Panier table error: " . $e->getMessage());
}

// Ajouter le cours au panier
try {
    $insert = $conx->prepare("
        INSERT INTO paniers (etudiant_id, titre_cours, prix, professeur) 
        VALUES (:etudiant_id, :titre, :prix, :professeur)
    ");
    
    $result = $insert->execute([
        ':etudiant_id' => $user_id,
        ':titre' => $titre,
        ':prix' => $prix,
        ':professeur' => $professeur
    ]);
    
    if ($result) {
        $_SESSION['success_message'] = "Cours ajouté au panier avec succès!";
        header('Location: dashboard-etudiant.php?page=panier');
        exit;
    } else {
        throw new Exception("Impossible d'ajouter au panier");
    }
} catch (Exception $e) {
    error_log("Error adding to cart: " . $e->getMessage());
    $_SESSION['error_message'] = "Erreur: " . $e->getMessage() . " Veuillez réessayer ou contacter le support.";
    header('Location: index.php');
    exit;
}
?>
