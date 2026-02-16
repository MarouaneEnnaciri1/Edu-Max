<?php
include('config.php');

try {
    // Créer la table utilisateurs
    $sql = "CREATE TABLE IF NOT EXISTS `utilisateurs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `nom` VARCHAR(100) NOT NULL,
        `email` VARCHAR(100) UNIQUE NOT NULL,
        `mot_de_passe` VARCHAR(255) NOT NULL,
        `type_utilisateur` ENUM('etudiant', 'professeur') NOT NULL DEFAULT 'etudiant',
        `date_creation` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `date_modification` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        `statut` ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
        KEY `email` (`email`),
        KEY `type_utilisateur` (`type_utilisateur`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    $conx->exec($sql);
    $message = "✅ Table 'utilisateurs' créée ou vérifié avec succès !";

    // Créer une table d'inscription si elle n'existe pas
    $sql_inscription = "CREATE TABLE IF NOT EXISTS `inscription` (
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

    $conx->exec($sql_inscription);
    $message .= "<br>✅ Table 'inscription' créée ou vérifiée avec succès !";

} catch (PDOException $e) {
    $message = "❌ Erreur : " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuration EduMax</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #33A478 0%, #2d8659 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .setup-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            padding: 40px;
            max-width: 600px;
            width: 100%;
            margin: 20px;
        }

        h1 {
            color: #33A478;
            margin-bottom: 30px;
            text-align: center;
        }

        .setup-message {
            font-size: 16px;
            margin-bottom: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #33A478;
        }

        .btn-back {
            background: #33A478;
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
            transition: background 0.3s;
        }

        .btn-back:hover {
            background: #2d8659;
            text-decoration: none;
            color: white;
        }

        .text-center {
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <h1><i class="fas fa-cogs"></i> Configuration EduMax</h1>
        <div class="setup-message">
            <?php echo $message; ?>
        </div>
        <div class="text-center">
            <p>Les tables de base de données ont été créées ou vérifiées avec succès.</p>
            <p>Vous pouvez maintenant accéder à votre application EduMax.</p>
            <a href="index.php" class="btn-back">
                <i class="fas fa-home"></i> Aller à l'accueil
            </a>
        </div>
    </div>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
</body>
</html>
