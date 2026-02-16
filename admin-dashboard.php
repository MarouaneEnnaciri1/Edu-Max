<?php
session_start();
include('config.php');

// Vérifier si l'utilisateur est connecté et s'il est admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header('Location: admin-login.php');
    exit();
}

// Fetch data from 'utilisateurs' table
$sql = $conx->query("SELECT * FROM `utilisateurs` ORDER BY date_creation DESC");
$users = $sql->fetchAll(PDO::FETCH_ASSOC);

// Fetch data from 'inscription' table (contacts from index.php form)
$inscriptions = $conx->query("SELECT * FROM `inscription` ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

// ===== STATISTIQUES DYNAMIQUES =====

// Nombre total d'utilisateurs
$total_users = $conx->query("SELECT COUNT(*) FROM utilisateurs")->fetch()[0];

// Nombre d'étudiants
$total_students = $conx->query("SELECT COUNT(*) FROM utilisateurs WHERE type_utilisateur = 'etudiant'")->fetch()[0];

// Nombre de professeurs
$total_professors = $conx->query("SELECT COUNT(*) FROM utilisateurs WHERE type_utilisateur = 'professeur'")->fetch()[0];

// Nombre total de cours
$total_courses = $conx->query("SELECT COUNT(*) FROM cours")->fetch()[0];

// Données pour le graphique des étudiants par catégorie
$student_by_category = $conx->query("
    SELECT COALESCE(c.categorie, 'Sans catégorie') as categorie, COUNT(ic.id) as total 
    FROM cours c 
    LEFT JOIN inscriptions_cours ic ON c.id = ic.cours_id 
    GROUP BY c.categorie 
    ORDER BY total DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Données pour le graphique des professeurs par catégorie
$professors_by_category = $conx->query("
    SELECT COALESCE(c.categorie, 'Sans catégorie') as categorie, COUNT(DISTINCT c.professeur_id) as total 
    FROM cours c 
    GROUP BY c.categorie 
    ORDER BY total DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Données de progression des étudiants
$student_progress = $conx->query("
    SELECT 
        ROUND(AVG(progression), 2) as moyenne_progression,
        COUNT(*) as total_inscriptions,
        SUM(CASE WHEN progression >= 75 THEN 1 ELSE 0 END) as completion_rate
    FROM inscriptions_cours
")->fetch(PDO::FETCH_ASSOC);

// Cours les plus populaires
$popular_courses = $conx->query("
    SELECT c.titre, COUNT(ic.id) as inscriptions
    FROM cours c
    LEFT JOIN inscriptions_cours ic ON c.id = ic.cours_id
    GROUP BY c.id
    ORDER BY inscriptions DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Activité des 7 derniers jours
$activity_data = $conx->query("
    SELECT DATE(date_inscription) as date, COUNT(*) as inscriptions
    FROM inscriptions_cours
    WHERE date_inscription >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(date_inscription)
    ORDER BY date ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Catégories et nombres pour les graphiques
$categories = [];
$student_counts = [];
$professor_counts = [];
$popular_course_labels = [];
$popular_course_values = [];
$activity_dates = [];
$activity_values = [];

foreach($student_by_category as $item) {
    if (!empty($item['categorie'])) {
        $categories[] = $item['categorie'];
        $student_counts[] = (int)$item['total'];
    }
}

foreach($professors_by_category as $item) {
    if (!empty($item['categorie'])) {
        $professor_counts[] = (int)$item['total'];
    }
}

foreach($popular_courses as $course) {
    $popular_course_labels[] = substr($course['titre'], 0, 20) . (strlen($course['titre']) > 20 ? '...' : '');
    $popular_course_values[] = (int)$course['inscriptions'];
}

foreach($activity_data as $activity) {
    $activity_dates[] = $activity['date'];
    $activity_values[] = (int)$activity['inscriptions'];
}

// S'assurer qu'on a au moins des données
if(empty($categories)) {
    $categories = ['Aucune donnée'];
    $student_counts = [0];
    $professor_counts = [0];
}

if(empty($popular_course_labels)) {
    $popular_course_labels = ['Pas de cours'];
    $popular_course_values = [0];
}

if(empty($activity_dates)) {
    $activity_dates = ['Pas de données'];
    $activity_values = [0];
}

////////////////////////////////////////////////////////////////////////////////////////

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
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'add_user') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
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
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord Admin - EduMax</title>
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

        .sidebar-menu a:hover {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .sidebar-menu a.active {
            background: #FF6B6B;
            color: white;
            border-left: 4px solid white;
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

        .user-profile {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: linear-gradient(135deg, #FF6B6B 0%, #FF8E72 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #FF6B6B;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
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

        .form-group label {
            font-weight: 600;
            color: #333;
            margin-top: 10px;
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

        .btn-primary-custom {
            background: linear-gradient(135deg, #4A90E2 0%, #357ABD 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary-custom:hover {
            color: white;
            text-decoration: none;
            transform: translateY(-2px);
        }

        .btn-danger-custom {
            background: linear-gradient(135deg, #FF6B6B 0%, #FF8E72 100%);
            color: white;
            padding: 8px 16px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-danger-custom:hover {
            color: white;
            text-decoration: none;
            transform: translateY(-2px);
        }

        .compact-form-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 30px;
        }

        .compact-form-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 15px;
            color: #333;
        }

        .form-row-compact {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 120px;
            gap: 10px;
            align-items: flex-end;
        }

        @media (max-width: 992px) {
            .form-row-compact {
                grid-template-columns: 1fr;
            }
        }

        .form-group-compact {
            margin-bottom: 0;
        }

        .form-group-compact label {
            font-size: 13px;
            font-weight: 600;
            color: #555;
            margin-bottom: 5px;
            display: block;
        }

        .form-group-compact input,
        .form-group-compact select {
            font-size: 13px;
            padding: 8px 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            width: 100%;
            transition: border-color 0.3s;
        }

        .form-group-compact input:focus,
        .form-group-compact select:focus {
            border-color: #FF6B6B;
            outline: none;
            box-shadow: 0 0 0 2px rgba(255, 107, 107, 0.1);
        }

        .btn-quick-add {
            background: linear-gradient(135deg, #FF6B6B 0%, #FF8E72 100%);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.3s;
            white-space: nowrap;
        }

        .btn-quick-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
            color: white;
            text-decoration: none;
        }

        .alert-custom {
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 13px;
        }

        .alert-success-custom {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error-custom {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .chart-container {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }

        .chart-container:hover {
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            transform: translateY(-5px);
        }

        .chart-container h3 {
            margin-bottom: 20px;
            color: #333;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-container canvas {
            max-height: 300px;
        }

        footer {
            background: linear-gradient(135deg, #1a2942 0%, #2c3e50 100%);
            color: white;
            padding: 30px;
            text-align: center;
            margin-top: 40px;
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

            .navbar-custom {
                flex-direction: column;
                gap: 20px;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .charts-grid {
                grid-template-columns: 1fr;
            }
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
            <li><a href="index.php" class="active"><i class="fas fa-home"></i> Accueil</a></li>
            <li><a href="admin-dashboard.php"><i class="fas fa-chart-line"></i> Tableau de bord</a></li>
            <li><a href="admin-login.php?logout=1"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Navbar -->
        <div class="navbar-custom">
            <h1><i class="fas fa-tachometer-alt"></i> Tableau de Bord Admin</h1>
            <div class="user-profile">
                <div class="avatar">A</div>
                <div>
                    <strong>Admin</strong><br>
                    <small style="color: #666;">Administrateur</small>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="dashboard-grid">
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <h3><?php echo $total_users; ?></h3>
                <p>Utilisateurs totaux</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-book"></i>
                <h3><?php echo $total_courses; ?></h3>
                <p>Cours disponibles</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-graduation-cap"></i>
                <h3><?php echo $total_students; ?></h3>
                <p>Étudiants inscrits</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-chalkboard-user"></i>
                <h3><?php echo $total_professors; ?></h3>
                <p>Professeurs actifs</p>
            </div>
        </div>
        <!-- Message d'alerte -->
        <?php if (!empty($message)): ?>
        <div class="alert-custom alert-<?php echo ($message_type == 'success' ? 'success' : 'error'); ?>-custom">
            <i class="fas fa-<?php echo ($message_type == 'success' ? 'check-circle' : 'exclamation-circle'); ?>"></i>
            <?php echo $message; ?>
        </div>
        <?php endif; ?>

        <!-- Formulaire Compact de Création Rapide -->
        <div class="compact-form-card">
            <div class="compact-form-title">
                <i class="fas fa-user-plus"></i> Ajouter un nouvel utilisateur (Rapide)
            </div>
            <form action="" method="POST">
                <input type="hidden" name="action" value="add_user">
                <div class="form-row-compact">
                    <div class="form-group-compact">
                        <label for="nom">Nom complet *</label>
                        <input type="text" name="nom" required placeholder="Jean Dupont">
                    </div>
                    <div class="form-group-compact">
                        <label for="email">Email *</label>
                        <input type="email" name="email" required placeholder="user@example.com">
                    </div>
                    <div class="form-group-compact">
                        <label for="password">Mot de passe *</label>
                        <input type="password" name="password" required placeholder="Min. 6 caractères" minlength="6">
                    </div>
                    <div class="form-group-compact">
                        <label for="type_utilisateur">Type *</label>
                        <select name="type_utilisateur" required>
                            <option value="etudiant">Étudiant</option>
                            <option value="professeur">Professeur</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn-quick-add">
                    <i class="fas fa-plus"></i> Créer
                </button>
            </form>
        </div>

        <!-- Users Table -->
        <div class="dashboard-card">
            <div class="card-header-custom">
                <h2><i class="fas fa-list"></i> Liste des utilisateurs (<?php echo count($users); ?>)</h2>
            </div>
            <div style="padding: 20px; overflow-x: auto;">
                <?php if(count($users) > 0): ?>
                <table class="table-custom">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Type</th>
                            <th>Statut</th>
                            <th>Date création</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $user): ?>
                        <tr>
                            <td><strong><?php echo $user['id'] ?></strong></td>
                            <td><?php echo htmlspecialchars($user['nom']) ?></td>
                            <td><?php echo htmlspecialchars($user['email']) ?></td>
                            <td><span class="badge" style="background: #FF6B6B; color: white; padding: 4px 8px; border-radius: 3px;"><?php echo ucfirst($user['type_utilisateur']) ?></span></td>
                            <td>
                                <?php 
                                $color = '#4A90E2';
                                if ($user['statut'] == 'inactif') $color = '#FF8E72';
                                if ($user['statut'] == 'suspendu') $color = '#FF6B6B';
                                ?>
                                <span style="background: <?php echo $color; ?>; color: white; padding: 4px 8px; border-radius: 3px; font-size: 12px;"><?php echo ucfirst($user['statut']) ?></span>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($user['date_creation'])) ?></td>
                            <td>
                                <a href="manage-users.php?id=<?php echo $user['id'] ?>" class="btn-primary-custom" style="font-size: 12px;"><i class="fas fa-edit"></i> Éditer</a>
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

        <!-- Inscriptions/Form Submissions Table -->
        <div class="dashboard-card">
            <div class="card-header-custom">
                <h2><i class="fas fa-clipboard"></i> Inscriptions & Formulaires (<?php echo count($inscriptions); ?>)</h2>
            </div>
            <div style="padding: 20px; overflow-x: auto;">
                <?php if(count($inscriptions) > 0): ?>
                <table class="table-custom">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Téléphone</th>
                            <th>Sujet</th>
                            <th>Type</th>
                            <th>Newsletter</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($inscriptions as $inscription): ?>
                        <tr>
                            <td><strong><?php echo $inscription['id'] ?></strong></td>
                            <td><?php echo htmlspecialchars($inscription['nom']) ?></td>
                            <td><?php echo htmlspecialchars($inscription['email']) ?></td>
                            <td><?php echo htmlspecialchars($inscription['phone'] ?? '-') ?></td>
                            <td><?php echo htmlspecialchars(substr($inscription['subject'], 0, 25)) . (strlen($inscription['subject']) > 25 ? '...' : '') ?></td>
                            <td>
                                <span class="badge" style="background: #4A90E2; color: white; padding: 4px 8px; border-radius: 3px; font-size: 12px;">
                                    <?php echo ucfirst($inscription['type']) ?>
                                </span>
                            </td>
                            <td>
                                <?php echo $inscription['newsletter'] ? '<i class="fas fa-check" style="color: #28a745; font-weight: bold;"></i>' : '<i class="fas fa-times" style="color: #dc3545; font-weight: bold;"></i>' ?>
                            </td>
                            <td>
                                <button class="btn-primary-custom" style="font-size: 12px; padding: 6px 12px;" onclick="showInscriptionDetail(<?php echo htmlspecialchars(json_encode($inscription)); ?>)">
                                    <i class="fas fa-eye"></i> Voir
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 20px; color: #ddd;"></i>
                    <p>Aucune inscription reçue</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Charts Section -->
        <h2 style="margin-top: 40px; margin-bottom: 20px; color: #333; font-weight: 700;"><i class="fas fa-chart-bar"></i> Analytics & Statistiques</h2>
        
        <!-- Key Metrics Cards -->
        <div class="dashboard-grid" style="margin-bottom: 30px;">
            <div class="stat-card">
                <i class="fas fa-trending-up"></i>
                <h3><?php echo round($student_progress['moyenne_progression'] ?? 0, 1); ?>%</h3>
                <p>Progression moyenne</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-check-circle"></i>
                <h3><?php echo $student_progress['completion_rate'] ?? 0; ?></h3>
                <p>Cours complétés (75%+)</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-chart-pie"></i>
                <h3><?php echo $student_progress['total_inscriptions'] ?? 0; ?></h3>
                <p>Inscriptions totales</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-star"></i>
                <h3><?php echo !empty($popular_courses) ? $popular_courses[0]['inscriptions'] : 0; ?></h3>
                <p>Cours le plus populaire</p>
            </div>
        </div>

        <!-- Charts Grid -->
        <div class="charts-grid">
            <div class="chart-container">
                <h3><i class="fas fa-bar-chart"></i> Inscriptions par Catégorie</h3>
                <canvas id="studentUsageChart"></canvas>
            </div>
            <div class="chart-container">
                <h3><i class="fas fa-users-chart"></i> Professeurs par Catégorie</h3>
                <canvas id="professorUsageChart"></canvas>
            </div>
            <div class="chart-container">
                <h3><i class="fas fa-book"></i> Top 5 Cours Populaires</h3>
                <canvas id="popularCoursesChart"></canvas>
            </div>
            <div class="chart-container">
                <h3><i class="fas fa-calendar-alt"></i> Activité - 7 Derniers Jours</h3>
                <canvas id="activityChart"></canvas>
            </div>
            <div class="chart-container">
                <h3><i class="fas fa-doughnut"></i> Distribution par Catégorie</h3>
                <canvas id="categoryDistributionChart"></canvas>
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            // Données dynamiques depuis PHP
            const categories = <?php echo json_encode($categories); ?>;
            const studentCounts = <?php echo json_encode($student_counts); ?>;
            const professorCounts = <?php echo json_encode($professor_counts); ?>;
            const popularCourses = <?php echo json_encode($popular_course_labels); ?>;
            const popularCoursesData = <?php echo json_encode($popular_course_values); ?>;
            const activityDates = <?php echo json_encode($activity_dates); ?>;
            const activityValues = <?php echo json_encode($activity_values); ?>;

            // Couleurs cohérentes
            const colors = [
                'rgba(255, 107, 107, 0.8)',
                'rgba(74, 144, 226, 0.8)',
                'rgba(76, 175, 80, 0.8)',
                'rgba(255, 193, 7, 0.8)',
                'rgba(156, 39, 176, 0.8)',
                'rgba(255, 152, 0, 0.8)',
                'rgba(0, 188, 212, 0.8)'
            ];

            const borderColors = [
                'rgba(255, 107, 107, 1)',
                'rgba(74, 144, 226, 1)',
                'rgba(76, 175, 80, 1)',
                'rgba(255, 193, 7, 1)',
                'rgba(156, 39, 176, 1)',
                'rgba(255, 152, 0, 1)',
                'rgba(0, 188, 212, 1)'
            ];

            // 1. Student Enrollment by Category
            const ctxStudent = document.getElementById('studentUsageChart').getContext('2d');
            new Chart(ctxStudent, {
                type: 'bar',
                data: {
                    labels: categories,
                    datasets: [{
                        label: 'Nombre d\'inscriptions',
                        data: studentCounts,
                        backgroundColor: colors.slice(0, categories.length),
                        borderColor: borderColors.slice(0, categories.length),
                        borderWidth: 2,
                        borderRadius: 5,
                        borderSkipped: false
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: true, position: 'top' },
                        title: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1 } }
                    }
                }
            });

            // 2. Professors by Category
            const ctxProfessor = document.getElementById('professorUsageChart').getContext('2d');
            new Chart(ctxProfessor, {
                type: 'bar',
                data: {
                    labels: categories,
                    datasets: [{
                        label: 'Nombre de professeurs',
                        data: professorCounts,
                        backgroundColor: 'rgba(74, 144, 226, 0.8)',
                        borderColor: 'rgba(74, 144, 226, 1)',
                        borderWidth: 2,
                        borderRadius: 5,
                        borderSkipped: false
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1 } }
                    }
                }
            });

            // 3. Popular Courses
            const ctxPopular = document.getElementById('popularCoursesChart').getContext('2d');
            new Chart(ctxPopular, {
                type: 'horizontalBar' in Chart.defaults ? 'horizontalBar' : 'bar',
                data: {
                    labels: popularCourses.length > 0 ? popularCourses : ['Pas de cours'],
                    datasets: [{
                        label: 'Inscriptions',
                        data: popularCoursesData.length > 0 ? popularCoursesData : [0],
                        backgroundColor: 'rgba(255, 152, 0, 0.8)',
                        borderColor: 'rgba(255, 152, 0, 1)',
                        borderWidth: 2,
                        borderRadius: 5,
                        borderSkipped: false
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: { beginAtZero: true, ticks: { stepSize: 1 } }
                    }
                }
            });

            // 4. Activity - Last 7 Days
            const ctxActivity = document.getElementById('activityChart').getContext('2d');
            new Chart(ctxActivity, {
                type: 'line',
                data: {
                    labels: activityDates.length > 0 ? activityDates : ['Pas de données'],
                    datasets: [{
                        label: 'Inscriptions par jour',
                        data: activityValues.length > 0 ? activityValues : [0],
                        borderColor: '#FF6B6B',
                        backgroundColor: 'rgba(255, 107, 107, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 5,
                        pointBackgroundColor: '#FF6B6B',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1 } }
                    }
                }
            });

            // 5. Category Distribution (Doughnut)
            const ctxDistribution = document.getElementById('categoryDistributionChart').getContext('2d');
            new Chart(ctxDistribution, {
                type: 'doughnut',
                data: {
                    labels: categories.length > 0 ? categories : ['Aucune donnée'],
                    datasets: [{
                        data: studentCounts.length > 0 ? studentCounts : [0],
                        backgroundColor: colors.slice(0, categories.length),
                        borderColor: borderColors.slice(0, categories.length),
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            // Fonction pour afficher le détail de l'inscription
            window.showInscriptionDetail = function(inscription) {
                const message = `
Nom: ${inscription.nom}
Email: ${inscription.email}
Téléphone: ${inscription.phone || '-'}
Sujet: ${inscription.subject}
Type: ${inscription.type}
Newsletter: ${inscription.newsletter ? 'Oui' : 'Non'}

Message:
${inscription.message}
                `;
                alert(message);
            };
        });
    </script>
</body>
</html>
