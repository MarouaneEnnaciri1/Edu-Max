<?php
session_start();
include('config.php');

// Vérifier si l'utilisateur est connecté et s'il est admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header('Location: admin-login.php');
    exit();
}

$message = '';
$message_type = '';

// ===== CRÉER UNE TABLE UTILISATEURS SI ELLE N'EXISTE PAS =====
try {
    $createTableSQL = "CREATE TABLE IF NOT EXISTS `utilisateurs` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `nom` VARCHAR(100) NOT NULL,
        `email` VARCHAR(100) NOT NULL,
        `mot_de_passe` VARCHAR(255) NOT NULL,
        `type_utilisateur` ENUM('etudiant', 'professeur', 'admin') NOT NULL DEFAULT 'etudiant',
        `date_creation` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `date_modification` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        `statut` ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
        UNIQUE KEY `email_unique` (`email`),
        KEY `type_utilisateur` (`type_utilisateur`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    $conx->exec($createTableSQL);
} catch (PDOException $e) {
    error_log("Table creation info: " . $e->getMessage());
}

// ===== TRAITER L'AJOUT D'UTILISATEUR =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'add_user') {
        $nom = trim($_POST['nom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $type = $_POST['type_utilisateur'] ?? 'etudiant';

        // Validation
        $errors = [];
        
        if (empty($nom)) {
            $errors[] = 'Le nom est obligatoire';
        }
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email invalide';
        }
        
        if (empty($password)) {
            $errors[] = 'Le mot de passe est obligatoire';
        }
        
        if (strlen($password) < 6) {
            $errors[] = 'Le mot de passe doit contenir au moins 6 caractères';
        }
        
        if ($password !== $confirm_password) {
            $errors[] = 'Les mots de passe ne correspondent pas';
        }
        
        if (!in_array($type, ['etudiant', 'professeur', 'admin'])) {
            $errors[] = 'Type d\'utilisateur invalide';
        }

        // Vérifier si l'email existe déjà
        $check_email = $conx->prepare("SELECT id FROM utilisateurs WHERE email = :email");
        $check_email->execute([':email' => $email]);
        if ($check_email->rowCount() > 0) {
            $errors[] = 'Cet email est déjà utilisé';
        }

        if (empty($errors)) {
            try {
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $insert = $conx->prepare("
                    INSERT INTO utilisateurs (nom, email, mot_de_passe, type_utilisateur, statut) 
                    VALUES (:nom, :email, :mot_de_passe, :type_utilisateur, 'actif')
                ");
                
                $insert->execute([
                    ':nom' => $nom,
                    ':email' => $email,
                    ':mot_de_passe' => $hashed_password,
                    ':type_utilisateur' => $type
                ]);
                
                $message = "Utilisateur '$nom' créé avec succès!";
                $message_type = 'success';
            } catch (PDOException $e) {
                $message = "Erreur lors de la création: " . $e->getMessage();
                $message_type = 'error';
            }
        } else {
            $message = implode('<br>', $errors);
            $message_type = 'error';
        }
    }
    
    // Traiter la suppression
    if ($_POST['action'] == 'delete_user') {
        $user_id = (int)$_POST['user_id'];
        try {
            $delete = $conx->prepare("DELETE FROM utilisateurs WHERE id = :id AND type_utilisateur != 'admin'");
            $delete->execute([':id' => $user_id]);
            $message = "Utilisateur supprimé avec succès!";
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = "Erreur lors de la suppression: " . $e->getMessage();
            $message_type = 'error';
        }
    }
    
    // Traiter le changement de statut
    if ($_POST['action'] == 'update_status') {
        $user_id = (int)$_POST['user_id'];
        $statut = $_POST['statut'];
        try {
            $update = $conx->prepare("UPDATE utilisateurs SET statut = :statut WHERE id = :id");
            $update->execute([':statut' => $statut, ':id' => $user_id]);
            $message = "Statut mis à jour!";
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = "Erreur: " . $e->getMessage();
            $message_type = 'error';
        }
    }
}

// Récupérer tous les utilisateurs
$users = $conx->query("SELECT * FROM utilisateurs ORDER BY date_creation DESC")->fetchAll(PDO::FETCH_ASSOC);

// Compter les utilisateurs
$total_users = count($users);
$students = array_filter($users, fn($u) => $u['type_utilisateur'] == 'etudiant');
$professors = array_filter($users, fn($u) => $u['type_utilisateur'] == 'professeur');
$admins = array_filter($users, fn($u) => $u['type_utilisateur'] == 'admin');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs - EduMax Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .sidebar {
            background: linear-gradient(135deg, #1a2942 0%, #2c3e50 100%);
            color: white;
            min-height: 100vh;
            padding: 20px;
            position: fixed;
            width: 260px;
            left: 0;
            top: 0;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar-brand {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 30px;
            text-align: center;
            padding: 20px 0;
            border-bottom: 2px solid rgba(255,255,255,0.2);
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-menu li {
            margin-bottom: 10px;
        }

        .sidebar-menu a {
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            padding: 12px 15px;
            display: block;
            border-radius: 5px;
            transition: all 0.3s;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: #FF6B6B;
            color: white;
        }

        .main-content {
            margin-left: 260px;
            padding: 30px;
        }

        .navbar-custom {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            padding: 20px 30px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar-custom h1 {
            margin: 0;
            color: #333;
            font-weight: 700;
        }

        .card-header-custom {
            background: linear-gradient(135deg, #FF6B6B 0%, #FF8E72 100%);
            color: white;
            padding: 20px 25px;
            border-radius: 8px 8px 0 0;
            margin-bottom: 0;
        }

        .card-header-custom h2 {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
        }

        .dashboard-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #FF6B6B;
            text-align: center;
        }

        .stat-card i {
            font-size: 32px;
            color: #FF6B6B;
            margin-bottom: 10px;
        }

        .stat-card h3 {
            font-size: 28px;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-card p {
            color: #666;
            margin: 0;
        }

        .form-group label {
            font-weight: 600;
            color: #333;
        }

        .form-control {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 10px 15px;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            border-color: #FF6B6B;
            box-shadow: 0 0 0 0.2rem rgba(255, 107, 107, 0.25);
        }

        .btn-submit {
            background: linear-gradient(135deg, #FF6B6B 0%, #FF8E72 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 5px;
            font-weight: 600;
            transition: all 0.3s;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 107, 107, 0.5);
            color: white;
            text-decoration: none;
        }

        .alert-message {
            border-radius: 8px;
            margin-bottom: 20px;
            padding: 15px;
            border: none;
        }

        .badge-status {
            padding: 8px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 12px;
        }

        .badge-actif {
            background: #d4edda;
            color: #155724;
        }

        .badge-inactif {
            background: #fff3cd;
            color: #856404;
        }

        .badge-suspendu {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-etudiant {
            background: #cce5ff;
            color: #004085;
        }

        .badge-professeur {
            background: #e2e3e5;
            color: #383d41;
        }

        .badge-admin {
            background: #f5c2c2;
            color: #721c24;
        }

        .table-custom {
            width: 100%;
            border-collapse: collapse;
        }

        .table-custom thead {
            background: #f8f9fa;
            border-bottom: 2px solid #ddd;
        }

        .table-custom th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #333;
        }

        .table-custom td {
            padding: 15px;
            border-bottom: 1px solid #ddd;
            color: #666;
        }

        .table-custom tbody tr:hover {
            background: #f9f9f9;
        }

        .btn-action {
            padding: 6px 12px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s;
            margin-right: 5px;
        }

        .btn-delete {
            background: #FF6B6B;
            color: white;
        }

        .btn-delete:hover {
            background: #e55555;
            color: white;
            text-decoration: none;
        }

        .btn-status {
            background: #4A90E2;
            color: white;
        }

        .btn-status:hover {
            background: #357ABD;
            color: white;
            text-decoration: none;
        }

        .form-row-custom {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-row-custom .form-group {
            margin: 0;
        }

        footer {
            background: linear-gradient(135deg, #1a2942 0%, #2c3e50 100%);
            color: white;
            padding: 30px;
            text-align: center;
            margin-top: 40px;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                min-height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .form-row-custom {
                grid-template-columns: 1fr;
            }
        }

        .tabs-container {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #ddd;
        }

        .tab-btn {
            padding: 10px 20px;
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            font-weight: 600;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }

        .tab-btn.active {
            color: #FF6B6B;
            border-bottom-color: #FF6B6B;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-graduation-cap"></i> EduMax
        </div>
        <ul class="sidebar-menu">
            <li><a href="admin-dashboard.php"><i class="fas fa-chart-line"></i> Tableau de bord</a></li>
            <li><a href="manage-users.php" class="active"><i class="fas fa-users"></i> Utilisateurs</a></li>
            <li><a href="admin-dashboard.php?logout"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Navbar -->
        <div class="navbar-custom">
            <h1><i class="fas fa-users"></i> Gestion des Utilisateurs</h1>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="alert alert-message alert-<?php echo $message_type == 'success' ? 'success' : 'danger'; ?>">
                <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="dashboard-grid">
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <h3><?php echo $total_users; ?></h3>
                <p>Utilisateurs</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-graduation-cap"></i>
                <h3><?php echo count($students); ?></h3>
                <p>Étudiants</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-chalkboard-user"></i>
                <h3><?php echo count($professors); ?></h3>
                <p>Professeurs</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-shield-alt"></i>
                <h3><?php echo count($admins); ?></h3>
                <p>Administrateurs</p>
            </div>
        </div>

        <!-- Add User Form -->
        <div class="dashboard-card">
            <div class="card-header-custom">
                <h2><i class="fas fa-user-plus"></i> Ajouter un Nouvel Utilisateur</h2>
            </div>
            <div style="padding: 30px;">
                <form method="POST" id="addUserForm" novalidate>
                    <input type="hidden" name="action" value="add_user">
                    
                    <!-- Section Informations Personnelles -->
                    <div style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 25px;">
                        <h5 style="color: #FF6B6B; margin-bottom: 15px; font-weight: 700;">
                            <i class="fas fa-user-circle"></i> Informations Personnelles
                        </h5>
                        
                        <div class="form-row-custom">
                            <div class="form-group">
                                <label for="nom"><i class="fas fa-user"></i> Nom Complet</label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="nom"
                                    name="nom" 
                                    placeholder="Ex: Jean Dupont"
                                    required
                                >
                                <small class="form-text text-muted">Entre 3 et 100 caractères</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="email"><i class="fas fa-envelope"></i> Adresse Email</label>
                                <input 
                                    type="email" 
                                    class="form-control" 
                                    id="email"
                                    name="email" 
                                    placeholder="Ex: jean@example.com"
                                    required
                                >
                                <small class="form-text text-muted" id="emailHelp">Email unique et valide</small>
                            </div>
                        </div>
                    </div>

                    <!-- Section Type et Rôle -->
                    <div style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 25px;">
                        <h5 style="color: #FF6B6B; margin-bottom: 15px; font-weight: 700;">
                            <i class="fas fa-shield-alt"></i> Type d'Utilisateur
                        </h5>
                        
                        <div class="form-group">
                            <label for="type_utilisateur"><i class="fas fa-filter"></i> Rôle</label>
                            <select 
                                class="form-control" 
                                id="type_utilisateur"
                                name="type_utilisateur" 
                                required
                                style="padding: 12px 15px;"
                            >
                                <option value="" disabled selected>Sélectionner un type d'utilisateur</option>
                                <option value="etudiant">
                                    <i class="fas fa-graduation-cap"></i> Étudiant
                                </option>
                                <option value="professeur">
                                    <i class="fas fa-chalkboard-user"></i> Professeur
                                </option>
                                <option value="admin">
                                    <i class="fas fa-shield-alt"></i> Administrateur
                                </option>
                            </select>
                            <small class="form-text text-muted">Cette valeur détermine les permissions de l'utilisateur</small>
                        </div>

                        <!-- Descriptions des rôles -->
                        <div style="margin-top: 15px; padding: 12px; background: white; border-left: 3px solid #FF6B6B; border-radius: 4px;" id="roleDescription">
                            <p style="margin: 0; color: #666; font-size: 13px;">
                                Sélectionnez un type d'utilisateur pour voir la description
                            </p>
                        </div>
                    </div>

                    <!-- Section Sécurité -->
                    <div style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 25px;">
                        <h5 style="color: #FF6B6B; margin-bottom: 15px; font-weight: 700;">
                            <i class="fas fa-lock"></i> Sécurité
                        </h5>
                        
                        <div class="form-row-custom">
                            <div class="form-group">
                                <label for="password"><i class="fas fa-key"></i> Mot de Passe</label>
                                <input 
                                    type="password" 
                                    class="form-control" 
                                    id="password"
                                    name="password" 
                                    placeholder="••••••••••"
                                    required 
                                    minlength="6"
                                    onkeyup="checkPasswordStrength()"
                                >
                                <small class="form-text text-muted">Minimum 6 caractères</small>
                                <div id="passwordStrength" style="margin-top: 8px;">
                                    <div style="height: 4px; background: #ddd; border-radius: 2px; overflow: hidden;">
                                        <div id="strengthBar" style="height: 100%; width: 0%; background: #FF6B6B; transition: width 0.3s, background 0.3s;"></div>
                                    </div>
                                    <small id="strengthText" style="color: #FF6B6B; margin-top: 4px; display: block;">Mot de passe faible</small>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password"><i class="fas fa-check-circle"></i> Confirmer le Mot de Passe</label>
                                <input 
                                    type="password" 
                                    class="form-control" 
                                    id="confirm_password"
                                    name="confirm_password" 
                                    placeholder="••••••••••"
                                    required 
                                    minlength="6"
                                    onkeyup="checkPasswordMatch()"
                                >
                                <small class="form-text text-muted">Les deux mots de passe doivent être identiques</small>
                                <div id="passwordMatch" style="margin-top: 8px; display: none; padding: 8px; border-radius: 4px; font-size: 13px; font-weight: 600;"></div>
                            </div>
                        </div>

                        <!-- Critères de sécurité -->
                        <div style="margin-top: 15px; padding: 12px; background: #f0f0f0; border-radius: 4px; font-size: 13px;">
                            <p style="margin: 0 0 8px 0; font-weight: 600; color: #333;">Critères de sécurité:</p>
                            <ul style="margin: 0; padding-left: 20px; color: #666;">
                                <li id="criterion1" style="text-decoration: line-through; color: #999;">Au moins 6 caractères</li>
                                <li id="criterion2" style="text-decoration: line-through; color: #999;">Contient une majuscule</li>
                                <li id="criterion3" style="text-decoration: line-through; color: #999;">Contient un chiffre</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Boutons -->
                    <div style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="reset" class="btn btn-secondary" style="padding: 12px 30px; border-radius: 5px;">
                            <i class="fas fa-redo"></i> Réinitialiser
                        </button>
                        <button 
                            type="submit" 
                            class="btn-submit"
                            id="submitBtn"
                        >
                            <i class="fas fa-plus-circle"></i> Créer l'Utilisateur
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- JavaScript for Form Validation -->
        <script>
            const roleDescriptions = {
                'etudiant': '👨‍🎓 Les étudiants peuvent s\'inscrire aux cours, consulter leur progression et accéder à leurs ressources pédagogiques.',
                'professeur': '👨‍🏫 Les professeurs peuvent créer et gérer leurs cours, suivre la progression des étudiants et accéder au tableau de bord pédagogique.',
                'admin': '👩‍💼 Les administrateurs ont accès à toutes les fonctionnalités du système, y compris la gestion des utilisateurs et du contenu.'
            };

            // Mettre à jour la description du rôle
            document.getElementById('type_utilisateur').addEventListener('change', function() {
                const roleDesc = document.getElementById('roleDescription');
                const role = this.value;
                if (role && roleDescriptions[role]) {
                    roleDesc.innerHTML = `<p style="margin: 0; color: #333; font-size: 13px;"><strong>Rôle:</strong> ${roleDescriptions[role]}</p>`;
                    roleDesc.style.background = '#e8f4f8';
                    roleDesc.style.borderLeftColor = '#4A90E2';
                }
            });

            // Vérifier la force du mot de passe
            function checkPasswordStrength() {
                const pwd = document.getElementById('password').value;
                const strengthBar = document.getElementById('strengthBar');
                const strengthText = document.getElementById('strengthText');
                const criterion1 = document.getElementById('criterion1');
                const criterion2 = document.getElementById('criterion2');
                const criterion3 = document.getElementById('criterion3');

                let strength = 0;
                let text = '';
                let color = '#FF6B6B';

                // Critère 1: Longueur
                if (pwd.length >= 6) {
                    strength += 33;
                    criterion1.style.textDecoration = 'none';
                    criterion1.style.color = '#4CAF50';
                } else {
                    criterion1.style.textDecoration = 'line-through';
                    criterion1.style.color = '#999';
                }

                // Critère 2: Majuscule
                if (/[A-Z]/.test(pwd)) {
                    strength += 33;
                    criterion2.style.textDecoration = 'none';
                    criterion2.style.color = '#4CAF50';
                } else {
                    criterion2.style.textDecoration = 'line-through';
                    criterion2.style.color = '#999';
                }

                // Critère 3: Chiffre
                if (/[0-9]/.test(pwd)) {
                    strength += 34;
                    criterion3.style.textDecoration = 'none';
                    criterion3.style.color = '#4CAF50';
                } else {
                    criterion3.style.textDecoration = 'line-through';
                    criterion3.style.color = '#999';
                }

                strengthBar.style.width = strength + '%';

                if (pwd.length === 0) {
                    text = 'Mot de passe faible';
                    color = '#999';
                } else if (strength < 50) {
                    text = 'Mot de passe faible';
                    color = '#FF6B6B';
                } else if (strength < 80) {
                    text = 'Mot de passe moyen';
                    color = '#FFC107';
                } else {
                    text = 'Mot de passe fort';
                    color = '#4CAF50';
                }

                strengthBar.style.backgroundColor = color;
                strengthText.textContent = text;
                strengthText.style.color = color;

                checkPasswordMatch();
            }

            // Vérifier la correspondance des mots de passe
            function checkPasswordMatch() {
                const pwd = document.getElementById('password').value;
                const confirmPwd = document.getElementById('confirm_password').value;
                const matchDiv = document.getElementById('passwordMatch');

                if (confirmPwd.length > 0) {
                    matchDiv.style.display = 'block';
                    if (pwd === confirmPwd) {
                        matchDiv.textContent = '✓ Les mots de passe correspondent';
                        matchDiv.background = '#d4edda';
                        matchDiv.color = '#155724';
                        matchDiv.style.background = '#d4edda';
                        matchDiv.style.color = '#155724';
                    } else {
                        matchDiv.textContent = '✗ Les mots de passe ne correspondent pas';
                        matchDiv.style.background = '#f8d7da';
                        matchDiv.style.color = '#721c24';
                    }
                } else {
                    matchDiv.style.display = 'none';
                }
            }

            // Validation du formulaire
            document.getElementById('addUserForm').addEventListener('submit', function(e) {
                const nom = document.getElementById('nom').value.trim();
                const email = document.getElementById('email').value.trim();
                const pwd = document.getElementById('password').value;
                const confirmPwd = document.getElementById('confirm_password').value;
                const type = document.getElementById('type_utilisateur').value;

                if (!nom || !email || !pwd || !confirmPwd || !type) {
                    e.preventDefault();
                    alert('Tous les champs sont obligatoires');
                    return;
                }

                if (pwd !== confirmPwd) {
                    e.preventDefault();
                    alert('Les mots de passe ne correspondent pas');
                    return;
                }

                if (pwd.length < 6) {
                    e.preventDefault();
                    alert('Le mot de passe doit contenir au moins 6 caractères');
                    return;
                }
            });
        </script>

        <!-- Users Table -->
        <div class="dashboard-card">
            <div class="card-header-custom">
                <h2><i class="fas fa-list"></i> Liste des Utilisateurs (<?php echo $total_users; ?>)</h2>
            </div>
            <div style="padding: 20px; overflow-x: auto;">
                <?php if (count($users) > 0): ?>
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nom</th>
                                <th>Email</th>
                                <th>Type</th>
                                <th>Statut</th>
                                <th>Créé le</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><strong><?php echo $user['id']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($user['nom']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="badge-status badge-<?php echo $user['type_utilisateur']; ?>">
                                            <?php echo ucfirst($user['type_utilisateur']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge-status badge-<?php echo $user['statut']; ?>">
                                            <?php echo ucfirst($user['statut']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($user['date_creation'])); ?></td>
                                    <td>
                                        <?php if ($user['type_utilisateur'] != 'admin'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <select name="statut" class="form-control form-control-sm" style="width: 120px; display: inline-width; padding: 4px;" onchange="this.form.submit();">
                                                    <option value="actif" <?php echo $user['statut'] == 'actif' ? 'selected' : ''; ?>>Actif</option>
                                                    <option value="inactif" <?php echo $user['statut'] == 'inactif' ? 'selected' : ''; ?>>Inactif</option>
                                                    <option value="suspendu" <?php echo $user['statut'] == 'suspendu' ? 'selected' : ''; ?>>Suspendu</option>
                                                </select>
                                            </form>
                                            
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="delete_user">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="btn-action btn-delete" onclick="return confirm('Êtes-vous sûr?');">
                                                    <i class="fas fa-trash"></i> Supprimer
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted">Administrateur</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: #666;">
                        <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 20px; color: #ddd;"></i>
                        <p>Aucun utilisateur trouvé</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; 2026 EduMax. Tous droits réservés. | Plateforme d'apprentissage en ligne</p>
    </footer>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <script>
        // Auto-hide alerts après 5 secondes
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert-message');
            alerts.forEach(alert => {
                alert.style.display = 'none';
            });
        }, 5000);
    </script>
</body>
</html>
