<?php
include('config.php');

echo "<h2>Diagnostic EduMax</h2>";
echo "<hr>";

// Test 1: Connexion à la base de données
echo "<h3>✓ Connexion à la base de données</h3>";
try {
    if ($conx) {
        echo "Connecté à : " . "EduMax" . "<br>";
        echo "Hôte : localhost<br>";
        echo "Driver PDO : " . $conx->getAttribute(PDO::ATTR_DRIVER_NAME) . "<br>";
    }
} catch (Exception $e) {
    echo "Erreur de connexion: " . $e->getMessage();
}

echo "<hr>";

// Test 2: Créer la table utilisateurs
echo "<h3>Création de la table 'utilisateurs'</h3>";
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

try {
    $conx->exec($createTableSQL);
    echo "✅ Table 'utilisateurs' créée ou vérifiée avec succès!<br>";
} catch (PDOException $e) {
    echo "❌ Erreur: " . htmlspecialchars($e->getMessage()) . "<br>";
}

echo "<hr>";

// Test 3: Vérifier que la table existe
echo "<h3>Vérification de la table 'utilisateurs'</h3>";
try {
    $checkTable = $conx->query("SELECT COUNT(*) FROM utilisateurs");
    if ($checkTable) {
        $count = $checkTable->fetchColumn();
        echo "✅ Table trouvée! Nombre de lignes: " . $count . "<br>";
    }
} catch (PDOException $e) {
    echo "❌ Erreur: " . htmlspecialchars($e->getMessage()) . "<br>";
}

echo "<hr>";

// Test 4: Vérifier que la table inscription existe
echo "<h3>Vérification de la table 'inscription'</h3>";
try {
    $checkTable = $conx->query("SELECT COUNT(*) FROM inscription");
    if ($checkTable) {
        $count = $checkTable->fetchColumn();
        echo "✅ Table trouvée! Nombre de lignes: " . $count . "<br>";
    }
} catch (PDOException $e) {
    echo "⚠️ Table n'existe pas, création en cours...<br>";
    
    $createInscriptionSQL = "CREATE TABLE IF NOT EXISTS `inscription` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `nom` VARCHAR(100) NOT NULL,
        `email` VARCHAR(100) NOT NULL,
        `phone` VARCHAR(20),
        `subject` VARCHAR(100),
        `type` VARCHAR(50),
        `newsletter` TINYINT DEFAULT 0,
        `message` TEXT,
        `date_creation` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    try {
        $conx->exec($createInscriptionSQL);
        echo "✅ Table 'inscription' créée avec succès!<br>";
    } catch (PDOException $e) {
        echo "❌ Erreur: " . htmlspecialchars($e->getMessage()) . "<br>";
    }
}

echo "<hr>";

// Test 5: Afficher les tables dans la base de données
echo "<h3>Tables dans la base de données</h3>";
try {
    $tables = $conx->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    if (count($tables) > 0) {
        echo "Tables trouvées:<br>";
        foreach ($tables as $table) {
            echo "- " . htmlspecialchars($table) . "<br>";
        }
    } else {
        echo "Aucune table trouvée.<br>";
    }
} catch (PDOException $e) {
    echo "Erreur: " . htmlspecialchars($e->getMessage()) . "<br>";
}

echo "<hr>";

// Test 6: Statut final
echo "<h3>Résumé</h3>";
echo "<p style='color: green; font-weight: bold;'>✅ Diagnostic terminé. Vous pouvez maintenant utiliser EduMax!</p>";
echo "<p><a href='login.php'>Aller à la page de connexion</a> | <a href='index.php'>Retour à l'accueil</a></p>";
?>
