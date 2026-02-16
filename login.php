<?php
session_start();
include('config.php');

// Créer les tables s'ils n'existent pas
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
} catch (PDOException $e) {
    // Silently continue if table already exists
    error_log("Table creation info: " . $e->getMessage());
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $action = $_POST['action'] ?? '';
    $user_type = $_POST['user_type'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $name = $_POST['name'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Inscription
    if ($action == 'register') {
        if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
            $error = "Tous les champs sont obligatoires.";
        } elseif ($password !== $confirm_password) {
            $error = "Les mots de passe ne correspondent pas.";
        } elseif (strlen($password) < 6) {
            $error = "Le mot de passe doit contenir au moins 6 caractères.";
        } else {
            // Vérifier si l'email existe déjà
            $check_sql = "SELECT * FROM utilisateurs WHERE email = :email";
            $check = $conx->prepare($check_sql);
            $check->execute([':email' => $email]);
            
            if ($check->rowCount() > 0) {
                $error = "Cet email est déjà utilisé.";
            } else {
                // Créer le nouvel utilisateur
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $sql = "INSERT INTO utilisateurs (nom, email, mot_de_passe, type_utilisateur, date_creation) 
                        VALUES (:nom, :email, :mot_de_passe, :type, NOW())";
                $insert = $conx->prepare($sql);
                $result = $insert->execute([
                    ':nom' => $name,
                    ':email' => $email,
                    ':mot_de_passe' => $hashed_password,
                    ':type' => $user_type
                ]);
                
                if ($result) {
                    $success = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
                } else {
                    $error = "Erreur lors de l'inscription.";
                }
            }
        }
    }
    
    // Connexion
    if ($action == 'login') {
        if (empty($email) || empty($password)) {
            $error = "L'email et le mot de passe sont obligatoires.";
        } else {
            $sql = "SELECT * FROM utilisateurs WHERE email = :email AND type_utilisateur = :type";
            $stmt = $conx->prepare($sql);
            $stmt->execute([
                ':email' => $email,
                ':type' => $user_type
            ]);
            
            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($password, $user['mot_de_passe'])) {
                    // Connexion réussie
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['nom'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_type'] = $user['type_utilisateur'];
                    
                    // Vérifier s'il y a un cours en attente d'ajout au panier
                    if (isset($_SESSION['pending_cart']) && $user_type == 'etudiant') {
                        $pending = $_SESSION['pending_cart'];
                        unset($_SESSION['pending_cart']);
                        
                        // Créer la table paniers si elle n'existe pas
                        try {
                            $createPanierSQL = "CREATE TABLE IF NOT EXISTS `paniers` (
                                `id` INT AUTO_INCREMENT PRIMARY KEY,
                                `etudiant_id` INT NOT NULL,
                                `titre_cours` VARCHAR(255) NOT NULL,
                                `prix` DECIMAL(10, 2) NOT NULL,
                                `professeur` VARCHAR(100),
                                `date_ajout` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                                KEY `etudiant_id` (`etudiant_id`)
                            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
                            
                            $conx->exec($createPanierSQL);
                            
                            // Ajouter le cours au panier
                            $addCart = $conx->prepare("
                                INSERT INTO paniers (etudiant_id, titre_cours, prix, professeur) 
                                VALUES (:etudiant_id, :titre, :prix, :professeur)
                            ");
                            
                            $addCart->execute([
                                ':etudiant_id' => $user['id'],
                                ':titre' => $pending['titre'],
                                ':prix' => $pending['prix'],
                                ':professeur' => $pending['professeur']
                            ]);
                            
                            $_SESSION['success_message'] = "Cours ajouté au panier automatiquement!";
                            header('Location: dashboard-etudiant.php?page=panier');
                            exit;
                        } catch (Exception $e) {
                            error_log("Error adding cart from pending: " . $e->getMessage());
                        }
                    }
                    
                    // Redirection normale selon le type d'utilisateur
                    if ($user_type == 'professeur') {
                        header('Location: dashboard-prof.php');
                    } else {
                        header('Location: dashboard-etudiant.php');
                    }
                    exit();
                } else {
                    $error = "Mot de passe incorrect.";
                }
            } else {
                $error = "Aucun compte trouvé avec cet email.";
            }
        }
    }
}

// Récupérer le type d'utilisateur depuis l'URL si disponible
$user_type = $_GET['type'] ?? 'etudiant';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - EduMax</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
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

        .login-container {
            width: 100%;
            max-width: 500px;
            padding: 20px;
        }

        .login-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }

        .login-header {
            background: linear-gradient(135deg, #33A478 0%, #2d8659 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .login-header h1 {
            margin-bottom: 10px;
            font-size: 28px;
        }

        .login-header p {
            margin: 0;
            opacity: 0.9;
        }

        .login-body {
            padding: 40px;
        }

        /* Tab Navigation */
        .user-type-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid #e0e0e0;
        }

        .user-type-tabs button {
            flex: 1;
            padding: 12px;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 600;
            color: #999;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }

        .user-type-tabs button.active {
            color: #33A478;
            border-bottom-color: #33A478;
        }

        .form-container {
            display: none;
        }

        .form-container.active {
            display: block;
        }

        /* Form Styles */
        .form-group label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }

        .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 12px;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            border-color: #33A478;
            box-shadow: 0 0 0 0.2rem rgba(51, 164, 120, 0.25);
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #33A478 0%, #2d8659 100%);
            border: none;
            color: white;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(51, 164, 120, 0.4);
            color: white;
            text-decoration: none;
        }

        .alert {
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .toggle-form {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }

        .toggle-form a {
            color: #33A478;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }

        .toggle-form a:hover {
            text-decoration: underline;
        }

        .back-home {
            text-align: center;
            margin-top: 20px;
        }

        .back-home a {
            color: #33A478;
            text-decoration: none;
            font-weight: 600;
        }

        .back-home a:hover {
            text-decoration: underline;
        }

        .icon-input {
            position: relative;
        }

        .icon-input i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #33A478;
        }

        .icon-input input {
            padding-left: 40px !important;
        }

        .form-section {
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .login-container {
                padding: 10px;
            }

            .login-body {
                padding: 30px 20px;
            }

            .login-header h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1><i class="fas fa-graduation-cap"></i> EduMax</h1>
                <p>Plateforme d'apprentissage en ligne</p>
            </div>

            <div class="login-body">
                <!-- Messages d'erreur et succès -->
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>

                <!-- Tabs pour choisir le type d'utilisateur -->
                <div class="user-type-tabs">
                    <button type="button" class="tab-btn active" onclick="switchType('etudiant')">
                        <i class="fas fa-user-graduate"></i> Étudiant
                    </button>
                    <button type="button" class="tab-btn" onclick="switchType('professeur')">
                        <i class="fas fa-chalkboard-teacher"></i> Professeur
                    </button>
                </div>

                <!-- Formulaire de Connexion -->
                <div id="login-etudiant" class="form-container active">
                    <h3 style="margin-bottom: 25px; color: #333;">
                        <i class="fas fa-sign-in-alt"></i> Connexion Étudiant
                    </h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="login">
                        <input type="hidden" name="user_type" value="etudiant">

                        <div class="form-section">
                            <label for="email-etudiant">Email</label>
                            <div class="icon-input">
                                <i class="fas fa-envelope"></i>
                                <input type="email" id="email-etudiant" name="email" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-section">
                            <label for="password-etudiant">Mot de passe</label>
                            <div class="icon-input">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="password-etudiant" name="password" class="form-control" required>
                            </div>
                        </div>

                        <button type="submit" class="btn-login">
                            <i class="fas fa-sign-in-alt"></i> Se connecter
                        </button>
                    </form>

                    <div class="toggle-form">
                        Pas encore de compte ? 
                        <a onclick="toggleLoginRegister('register-etudiant')">S'inscrire</a>
                    </div>
                </div>

                <!-- Formulaire d'Inscription Étudiant -->
                <div id="register-etudiant" class="form-container">
                    <h3 style="margin-bottom: 25px; color: #333;">
                        <i class="fas fa-user-plus"></i> Inscription Étudiant
                    </h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="register">
                        <input type="hidden" name="user_type" value="etudiant">

                        <div class="form-section">
                            <label for="name-etudiant">Nom complet</label>
                            <div class="icon-input">
                                <i class="fas fa-user"></i>
                                <input type="text" id="name-etudiant" name="name" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-section">
                            <label for="email-register-etudiant">Email</label>
                            <div class="icon-input">
                                <i class="fas fa-envelope"></i>
                                <input type="email" id="email-register-etudiant" name="email" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-section">
                            <label for="password-register-etudiant">Mot de passe</label>
                            <div class="icon-input">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="password-register-etudiant" name="password" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-section">
                            <label for="confirm-password-etudiant">Confirmer le mot de passe</label>
                            <div class="icon-input">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="confirm-password-etudiant" name="confirm_password" class="form-control" required>
                            </div>
                        </div>

                        <button type="submit" class="btn-login">
                            <i class="fas fa-user-plus"></i> S'inscrire
                        </button>
                    </form>

                    <div class="toggle-form">
                        Vous avez déjà un compte ? 
                        <a onclick="toggleLoginRegister('login-etudiant')">Se connecter</a>
                    </div>
                </div>

                <!-- Formulaire de Connexion Professeur -->
                <div id="login-professeur" class="form-container">
                    <h3 style="margin-bottom: 25px; color: #333;">
                        <i class="fas fa-sign-in-alt"></i> Connexion Professeur
                    </h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="login">
                        <input type="hidden" name="user_type" value="professeur">

                        <div class="form-section">
                            <label for="email-professeur">Email</label>
                            <div class="icon-input">
                                <i class="fas fa-envelope"></i>
                                <input type="email" id="email-professeur" name="email" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-section">
                            <label for="password-professeur">Mot de passe</label>
                            <div class="icon-input">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="password-professeur" name="password" class="form-control" required>
                            </div>
                        </div>

                        <button type="submit" class="btn-login">
                            <i class="fas fa-sign-in-alt"></i> Se connecter
                        </button>
                    </form>

                    <div class="toggle-form">
                        Pas encore de compte ? 
                        <a onclick="toggleLoginRegister('register-professeur')">S'inscrire</a>
                    </div>
                </div>

                <!-- Formulaire d'Inscription Professeur -->
                <div id="register-professeur" class="form-container">
                    <h3 style="margin-bottom: 25px; color: #333;">
                        <i class="fas fa-user-plus"></i> Inscription Professeur
                    </h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="register">
                        <input type="hidden" name="user_type" value="professeur">

                        <div class="form-section">
                            <label for="name-professeur">Nom complet</label>
                            <div class="icon-input">
                                <i class="fas fa-user"></i>
                                <input type="text" id="name-professeur" name="name" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-section">
                            <label for="email-register-professeur">Email</label>
                            <div class="icon-input">
                                <i class="fas fa-envelope"></i>
                                <input type="email" id="email-register-professeur" name="email" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-section">
                            <label for="password-register-professeur">Mot de passe</label>
                            <div class="icon-input">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="password-register-professeur" name="password" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-section">
                            <label for="confirm-password-professeur">Confirmer le mot de passe</label>
                            <div class="icon-input">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="confirm-password-professeur" name="confirm_password" class="form-control" required>
                            </div>
                        </div>

                        <button type="submit" class="btn-login">
                            <i class="fas fa-user-plus"></i> S'inscrire
                        </button>
                    </form>

                    <div class="toggle-form">
                        Vous avez déjà un compte ? 
                        <a onclick="toggleLoginRegister('login-professeur')">Se connecter</a>
                    </div>
                </div>

                <!-- Lien retour à l'accueil -->
                <div class="back-home">
                    <a href="index.php">
                        <i class="fas fa-home"></i> Retour à l'accueil
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.3/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <script>
        function switchType(type) {
            // Masquer tous les formulaires
            document.querySelectorAll('.form-container').forEach(el => {
                el.classList.remove('active');
            });

            // Retirer la classe active de tous les boutons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });

            // Afficher le formulaire de connexion du type sélectionné
            document.getElementById('login-' + type).classList.add('active');

            // Ajouter la classe active au bouton cliqué
            event.target.closest('.tab-btn').classList.add('active');
        }

        function toggleLoginRegister(formId) {
            const form = document.getElementById(formId);
            const type = formId.includes('etudiant') ? 'etudiant' : 'professeur';
            
            // Masquer tous les formulaires du même type
            document.getElementById('login-' + type).classList.remove('active');
            document.getElementById('register-' + type).classList.remove('active');

            // Afficher le formulaire demandé
            form.classList.add('active');
        }
    </script>
</body>
</html>
