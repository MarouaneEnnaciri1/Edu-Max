<?php
include('config.php');

$message = '';
$message_type = '';

// ===== CRÉER UNE TABLE CONTACT SI ELLE N'EXISTE PAS =====
try {
    $createContactSQL = "CREATE TABLE IF NOT EXISTS `contacts` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `nom` VARCHAR(100) NOT NULL,
        `email` VARCHAR(100) NOT NULL,
        `telephone` VARCHAR(20),
        `sujet` VARCHAR(200) NOT NULL,
        `message` LONGTEXT NOT NULL,
        `statut` ENUM('nouveau', 'lu', 'traite') DEFAULT 'nouveau',
        `date_creation` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `date_modification` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY `statut` (`statut`),
        KEY `date_creation` (`date_creation`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    $conx->exec($createContactSQL);
} catch (PDOException $e) {
    error_log("Contact table creation info: " . $e->getMessage());
}

// ===== TRAITER L'AJOUT DE CONTACT =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'send_contact') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $sujet = trim($_POST['sujet'] ?? '');
    $message_contact = trim($_POST['message'] ?? '');

    // Validation
    $errors = [];
    
    if (empty($nom)) {
        $errors[] = 'Le nom est obligatoire';
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email invalide';
    }
    
    if (empty($sujet)) {
        $errors[] = 'Le sujet est obligatoire';
    }
    
    if (empty($message_contact)) {
        $errors[] = 'Le message est obligatoire';
    }

    if (empty($errors)) {
        try {
            $insert = $conx->prepare("
                INSERT INTO contacts (nom, email, telephone, sujet, message, statut) 
                VALUES (:nom, :email, :telephone, :sujet, :message, 'nouveau')
            ");
            
            $insert->execute([
                ':nom' => $nom,
                ':email' => $email,
                ':telephone' => $telephone,
                ':sujet' => $sujet,
                ':message' => $message_contact
            ]);
            
            $message = "Merci! Votre message a été reçu. Nous vous répondrons bientôt.";
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = "Erreur lors de l'envoi: " . $e->getMessage();
            $message_type = 'error';
        }
    } else {
        $message = implode('<br>', $errors);
        $message_type = 'error';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nous Contacter - EduMax</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            padding: 40px 20px;
        }

        .contact-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .contact-header {
            background: linear-gradient(135deg, #FF6B6B 0%, #FF8E72 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }

        .contact-header h1 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .contact-header p {
            font-size: 16px;
            opacity: 0.9;
            margin: 0;
        }

        .contact-body {
            padding: 40px;
        }

        .alert-custom {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid;
            font-size: 14px;
        }

        .alert-success-custom {
            background: #d4edda;
            color: #155724;
            border-left-color: #28a745;
        }

        .alert-error-custom {
            background: #f8d7da;
            color: #721c24;
            border-left-color: #dc3545;
        }

        .form-section {
            margin-bottom: 30px;
        }

        .form-section-title {
            font-size: 16px;
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-section-title i {
            color: #FF6B6B;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            display: block;
            font-size: 14px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #FF6B6B;
            box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 140px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 576px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .required-text {
            color: #FF6B6B;
            font-weight: 600;
        }

        .btn-submit {
            background: linear-gradient(135deg, #FF6B6B 0%, #FF8E72 100%);
            color: white;
            border: none;
            padding: 14px 40px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
            width: 100%;
            margin-top: 10px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 107, 107, 0.4);
            color: white;
            text-decoration: none;
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .contact-info {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            margin-top: 40px;
            padding-top: 30px;
            border-top: 2px solid #f0f0f0;
        }

        .info-item {
            text-align: center;
        }

        .info-item i {
            font-size: 28px;
            color: #FF6B6B;
            margin-bottom: 10px;
        }

        .info-item h4 {
            font-size: 14px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }

        .info-item p {
            font-size: 13px;
            color: #666;
            margin: 0;
        }

        @media (max-width: 576px) {
            .contact-info {
                grid-template-columns: 1fr;
            }
            
            .contact-header {
                padding: 30px 20px;
            }
            
            .contact-body {
                padding: 25px;
            }
        }
    </style>
</head>
<body>
    <div class="contact-container">
        <!-- Header -->
        <div class="contact-header">
            <h1><i class="fas fa-envelope"></i> Nous Contacter</h1>
            <p>Nous serions heureux d'entendre parler de vous. Envoyez-nous votre message!</p>
        </div>

        <!-- Body -->
        <div class="contact-body">
            <!-- Message d'alerte -->
            <?php if (!empty($message)): ?>
            <div class="alert-custom alert-<?php echo ($message_type == 'success' ? 'success' : 'error'); ?>-custom">
                <i class="fas fa-<?php echo ($message_type == 'success' ? 'check-circle' : 'exclamation-circle'); ?>"></i>
                <?php echo $message; ?>
            </div>
            <?php endif; ?>

            <form action="" method="POST">
                <input type="hidden" name="action" value="send_contact">

                <!-- Section 1: Informations Personnelles -->
                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-user"></i> Informations personnelles
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nom">Nom complet <span class="required-text">*</span></label>
                            <input type="text" name="nom" required placeholder="Jean Dupont" value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="email">Adresse email <span class="required-text">*</span></label>
                            <input type="email" name="email" required placeholder="votre.email@exemple.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="telephone">Téléphone (optionnel)</label>
                        <input type="tel" name="telephone" placeholder="+33 6 12 34 56 78" value="<?php echo htmlspecialchars($_POST['telephone'] ?? ''); ?>">
                    </div>
                </div>

                <!-- Section 2: Votre Message -->
                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-comment"></i> Votre message
                    </div>
                    <div class="form-group">
                        <label for="sujet">Sujet <span class="required-text">*</span></label>
                        <input type="text" name="sujet" required placeholder="Sujet de votre message" value="<?php echo htmlspecialchars($_POST['sujet'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="message">Message <span class="required-text">*</span></label>
                        <textarea name="message" required placeholder="Écrivez votre message ici..."><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                    </div>
                </div>

                <!-- Bouton Submit -->
                <button type="submit" class="btn-submit">
                    <i class="fas fa-paper-plane"></i> Envoyer le message
                </button>
            </form>

            <!-- Informations de contact additionnelles -->
            <div class="contact-info">
                <div class="info-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <h4>Localisation</h4>
                    <p>France</p>
                </div>
                <div class="info-item">
                    <i class="fas fa-envelope"></i>
                    <h4>Email</h4>
                    <p>info@edumax.fr</p>
                </div>
                <div class="info-item">
                    <i class="fas fa-clock"></i>
                    <h4>Réponse</h4>
                    <p>24-48 heures</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
