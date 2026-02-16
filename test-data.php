<?php
// TEST DATA GENERATOR FOR EDUMAX
// Ce script génère des données de test pour tester les fonctionnalités

session_start();
include('config.php');

// Tableaux
$createTableSQL = "CREATE TABLE IF NOT EXISTS `utilisateurs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `mot_de_passe` VARCHAR(255) NOT NULL,
    `type_utilisateur` ENUM('etudiant', 'professeur') NOT NULL DEFAULT 'etudiant',
    `date_creation` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `date_modification` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `statut` ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
    UNIQUE KEY `email_unique` (`email`),
    KEY `type_utilisateur` (`type_utilisateur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

$createCoursTable = "CREATE TABLE IF NOT EXISTS `cours` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `titre` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `professeur_id` INT NOT NULL,
    `categorie` VARCHAR(100),
    `prix` DECIMAL(10, 2) DEFAULT 0,
    `niveau` ENUM('débutant', 'intermédiaire', 'avancé') DEFAULT 'débutant',
    `duree` INT COMMENT 'Durée en heures',
    `image` VARCHAR(255),
    `date_creation` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `professeur_id` (`professeur_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

$createInscriptionCoursTable = "CREATE TABLE IF NOT EXISTS `inscriptions_cours` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `etudiant_id` INT NOT NULL,
    `cours_id` INT NOT NULL,
    `date_inscription` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `progression` INT DEFAULT 0 COMMENT 'Progression en pourcentage',
    `statut` ENUM('en_cours', 'terminé', 'suspendu') DEFAULT 'en_cours',
    UNIQUE KEY `unique_inscription` (`etudiant_id`, `cours_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

try {
    $conx->exec($createTableSQL);
    $conx->exec($createCoursTable);
    $conx->exec($createInscriptionCoursTable);
    echo "✅ Tables créées avec succès!<br>";
} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage() . "<br>";
}

// Vérifier si des données de test existent déjà
$check = $conx->query("SELECT COUNT(*) as count FROM cours")->fetch(PDO::FETCH_ASSOC);

if ($check['count'] == 0) {
    // Créer un professeur de test
    $prof_email = 'prof@edumax.com';
    $prof_check = $conx->prepare("SELECT * FROM utilisateurs WHERE email = ? AND type_utilisateur = 'professeur'");
    $prof_check->execute([$prof_email]);
    
    if ($prof_check->rowCount() == 0) {
        $insert_prof = $conx->prepare("
            INSERT INTO utilisateurs (nom, email, mot_de_passe, type_utilisateur)
            VALUES (?, ?, ?, 'professeur')
        ");
        $insert_prof->execute(['Professeur Test', $prof_email, password_hash('password123', PASSWORD_DEFAULT)]);
        $prof_id = $conx->lastInsertId();
    } else {
        $prof = $prof_check->fetch(PDO::FETCH_ASSOC);
        $prof_id = $prof['id'];
    }
    
    // Ajouter des cours de test
    $courses = [
        [
            'titre' => 'Design Graphique pour Débutants',
            'description' => 'Apprenez les principes fondamentaux du design graphique avec les meilleurs outils du marché.',
            'categorie' => 'Design Graphique',
            'niveau' => 'débutant',
            'prix' => 19.99,
            'duree' => 20
        ],
        [
            'titre' => 'Développement Web Avancé',
            'description' => 'Maîtrisez le développement web avec HTML5, CSS3, JavaScript et les frameworks modernes.',
            'categorie' => 'Développement Web',
            'niveau' => 'avancé',
            'prix' => 49.99,
            'duree' => 40
        ],
        [
            'titre' => 'Marketing Digital: Stratégies Efficaces',
            'description' => 'Apprenez les stratégies de marketing digital pour développer votre présence en ligne.',
            'categorie' => 'Marketing',
            'niveau' => 'intermédiaire',
            'prix' => 29.99,
            'duree' => 25
        ],
        [
            'titre' => 'Photographie Professionnelle',
            'description' => 'Deveniez photographe professionnel avec les techniques et l\'équipement approprié.',
            'categorie' => 'Photographie',
            'niveau' => 'intermédiaire',
            'prix' => 39.99,
            'duree' => 30
        ]
    ];
    
    foreach ($courses as $course) {
        $insert_course = $conx->prepare("
            INSERT INTO cours (titre, description, professeur_id, categorie, prix, niveau, duree)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $insert_course->execute([
            $course['titre'],
            $course['description'],
            $prof_id,
            $course['categorie'],
            $course['prix'],
            $course['niveau'],
            $course['duree']
        ]);
    }
    
    echo "✅ Données de test ajoutées avec succès!<br>";
    echo "Vous pouvez maintenant:<br>";
    echo "- Vous connecter en tant qu'étudiant pour découvrir les cours<br>";
    echo "- Vous connecter en tant que professeur avec l'email: <strong>prof@edumax.com</strong> / mot de passe: <strong>password123</strong><br>";
} else {
    echo "ℹ️ Les données de test existent déjà.<br>";
}

echo "<hr>";
echo "<p><a href='index.php' class='btn btn-primary'>Retour à l'accueil</a> | <a href='login.php' class='btn btn-success'>Aller au login</a></p>";
?>
