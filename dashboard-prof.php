<?php
session_start();
include('config.php');

// Créer les tables s'ils n'existent pas
$createUtilisateursTable = "CREATE TABLE IF NOT EXISTS `utilisateurs` (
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
    $conx->exec($createUtilisateursTable);
    $conx->exec($createCoursTable);
    $conx->exec($createInscriptionCoursTable);
} catch (PDOException $e) {
    error_log("Table creation info: " . $e->getMessage());
}

// Vérifier si l'utilisateur est connecté et s'il est professeur
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'professeur') {
    header('Location: login.php?type=professeur');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];

// Déconnexion
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit();
}

// Modifier le profil
if (isset($_POST['modifier_profil'])) {
    $new_name = trim($_POST['nom'] ?? '');
    $new_email = trim($_POST['email'] ?? '');
    
    if (!empty($new_name) && !empty($new_email)) {
        $updateStmt = $conx->prepare('UPDATE utilisateurs SET nom = :nom, email = :email WHERE id = :id');
        $updateStmt->execute([
            ':nom' => $new_name,
            ':email' => $new_email,
            ':id' => $user_id
        ]);
        $_SESSION['user_name'] = $new_name;
        $_SESSION['user_email'] = $new_email;
        header('Location: ?page=profil&message=profil_updated');
        exit;
    }
}

// Créer un nouveau cours
// Changer le mot de passe
if (isset($_POST['changer_mot_de_passe'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_new_password = $_POST['confirm_new_password'] ?? '';

    if (empty($current_password) || empty($new_password) || empty($confirm_new_password)) {
        header('Location: dashboard-prof.php?page=parametres&message=password_fields_required');
        exit();
    }

    if ($new_password !== $confirm_new_password) {
        header('Location: dashboard-prof.php?page=parametres&message=password_mismatch');
        exit();
    }

    if (strlen($new_password) < 6) {
        header('Location: dashboard-prof.php?page=parametres&message=password_too_short');
        exit();
    }

    $userStmt = $conx->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = :id AND type_utilisateur = 'professeur'");
    $userStmt->execute([':id' => $user_id]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($current_password, $user['mot_de_passe'])) {
        header('Location: dashboard-prof.php?page=parametres&message=current_password_invalid');
        exit();
    }

    $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $updatePassword = $conx->prepare("UPDATE utilisateurs SET mot_de_passe = :mot_de_passe WHERE id = :id");
    $updatePassword->execute([
        ':mot_de_passe' => $new_hashed_password,
        ':id' => $user_id
    ]);

    header('Location: dashboard-prof.php?page=parametres&message=password_updated');
    exit();
}

// Supprimer le compte professeur
if (isset($_POST['supprimer_compte'])) {
    $delete_password = $_POST['delete_password'] ?? '';

    if (empty($delete_password)) {
        header('Location: dashboard-prof.php?page=parametres&message=delete_password_required');
        exit();
    }

    $userStmt = $conx->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = :id AND type_utilisateur = 'professeur'");
    $userStmt->execute([':id' => $user_id]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($delete_password, $user['mot_de_passe'])) {
        header('Location: dashboard-prof.php?page=parametres&message=delete_password_invalid');
        exit();
    }

    try {
        $conx->beginTransaction();

        $deleteInscriptions = $conx->prepare("
            DELETE ic FROM inscriptions_cours ic
            JOIN cours c ON ic.cours_id = c.id
            WHERE c.professeur_id = :professeur_id
        ");
        $deleteInscriptions->execute([':professeur_id' => $user_id]);

        $deleteCours = $conx->prepare("DELETE FROM cours WHERE professeur_id = :professeur_id");
        $deleteCours->execute([':professeur_id' => $user_id]);

        $deleteUser = $conx->prepare("DELETE FROM utilisateurs WHERE id = :id AND type_utilisateur = 'professeur'");
        $deleteUser->execute([':id' => $user_id]);

        $conx->commit();
    } catch (PDOException $e) {
        if ($conx->inTransaction()) {
            $conx->rollBack();
        }
        header('Location: dashboard-prof.php?page=parametres&message=delete_error');
        exit();
    }

    session_unset();
    session_destroy();
    header('Location: index.php');
    exit();
}

if (isset($_POST['creer_cours'])) {
    $titre = $_POST['titre'] ?? '';
    $description = $_POST['description'] ?? '';
    $categorie = $_POST['categorie'] ?? '';
    $prix = $_POST['prix'] ?? 0;
    $niveau = $_POST['niveau'] ?? 'débutant';
    $duree = $_POST['duree'] ?? 0;
    
    if (!empty($titre)) {
        $insert = $conx->prepare("INSERT INTO cours (titre, description, professeur_id, categorie, prix, niveau, duree) VALUES (:titre, :description, :professeur_id, :categorie, :prix, :niveau, :duree)");
        $insert->execute([
            ':titre' => $titre,
            ':description' => $description,
            ':professeur_id' => $user_id,
            ':categorie' => $categorie,
            ':prix' => $prix,
            ':niveau' => $niveau,
            ':duree' => $duree
        ]);
        header('Location: dashboard-prof.php?page=mes_cours&message=cours_created');
        exit();
    } else {
        header('Location: dashboard-prof.php?page=creer_cours&message=titre_required');
        exit();
    }
}

// Modifier un cours
if (isset($_POST['modifier_cours'])) {
    $cours_id = $_POST['cours_id'] ?? 0;
    $titre = $_POST['titre'] ?? '';
    $description = $_POST['description'] ?? '';
    $categorie = $_POST['categorie'] ?? '';
    $prix = $_POST['prix'] ?? 0;
    $niveau = $_POST['niveau'] ?? 'débutant';
    $duree = $_POST['duree'] ?? 0;
    
    if (!empty($titre)) {
        $update = $conx->prepare("UPDATE cours SET titre = :titre, description = :description, categorie = :categorie, prix = :prix, niveau = :niveau, duree = :duree WHERE id = :id AND professeur_id = :professeur_id");
        $update->execute([
            ':titre' => $titre,
            ':description' => $description,
            ':categorie' => $categorie,
            ':prix' => $prix,
            ':niveau' => $niveau,
            ':duree' => $duree,
            ':id' => $cours_id,
            ':professeur_id' => $user_id
        ]);
        header('Location: dashboard-prof.php?page=mes_cours&message=cours_updated');
        exit();
    }
}

// Supprimer un cours
if (isset($_POST['supprimer_cours'])) {
    $cours_id = $_POST['cours_id'] ?? 0;
    
    // Vérifier que le cours appartient au professeur
    $check = $conx->prepare("SELECT id FROM cours WHERE id = :id AND professeur_id = :professeur_id");
    $check->execute([':id' => $cours_id, ':professeur_id' => $user_id]);
    
    if ($check->rowCount() > 0) {
        // Supprimer les inscriptions associées
        $conx->prepare("DELETE FROM inscriptions_cours WHERE cours_id = :id")->execute([':id' => $cours_id]);
        // Supprimer le cours
        $conx->prepare("DELETE FROM cours WHERE id = :id")->execute([':id' => $cours_id]);
        header('Location: dashboard-prof.php?page=mes_cours&message=cours_deleted');
        exit();
    }
}

// Récupérer les statistiques du professeur
$stats_query = $conx->prepare("
    SELECT 
        COUNT(DISTINCT c.id) as total_cours,
        COUNT(DISTINCT ic.etudiant_id) as total_etudiants,
        SUM(ic.progression) / COUNT(DISTINCT CASE WHEN ic.progression > 0 THEN ic.id END) as progression_moyenne
    FROM cours c
    LEFT JOIN inscriptions_cours ic ON c.id = ic.cours_id
    WHERE c.professeur_id = :user_id
");
$stats_query->execute([':user_id' => $user_id]);
$stats = $stats_query->fetch(PDO::FETCH_ASSOC);

// Récupérer les cours du professeur
$mes_cours_query = $conx->prepare("
    SELECT c.*, 
           COUNT(DISTINCT ic.etudiant_id) as nombre_etudiants
    FROM cours c
    LEFT JOIN inscriptions_cours ic ON c.id = ic.cours_id
    WHERE c.professeur_id = :user_id
    GROUP BY c.id
    ORDER BY c.date_creation DESC
");
$mes_cours_query->execute([':user_id' => $user_id]);
$mes_cours = $mes_cours_query->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les étudiants inscrits
$etudiants_query = $conx->prepare("
    SELECT DISTINCT u.id, u.nom, u.email, COUNT(ic.id) as nombre_cours, AVG(ic.progression) as progression_moyenne
    FROM utilisateurs u
    JOIN inscriptions_cours ic ON u.id = ic.etudiant_id
    JOIN cours c ON ic.cours_id = c.id
    WHERE c.professeur_id = :user_id
    GROUP BY u.id
    ORDER BY u.nom ASC
");
$etudiants_query->execute([':user_id' => $user_id]);
$etudiants = $etudiants_query->fetchAll(PDO::FETCH_ASSOC);

$page = $_GET['page'] ?? 'accueil';
$message = $_GET['message'] ?? '';
$cours_id_edit = $_GET['edit'] ?? null;

// Récupérer le cours à modifier
$cours_edit = null;
if ($cours_id_edit) {
    $edit_query = $conx->prepare("SELECT * FROM cours WHERE id = :id AND professeur_id = :professeur_id");
    $edit_query->execute([':id' => $cours_id_edit, ':professeur_id' => $user_id]);
    $cours_edit = $edit_query->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord Professeur - EduMax</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            background: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .sidebar {
            background: linear-gradient(135deg, #7B3FF2 0%, #5A2D99 100%);
            color: white;
            min-height: 100vh;
            padding: 20px;
            position: fixed;
            width: 250px;
            left: 0;
            top: 0;
            overflow-y: auto;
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
            color: white;
            text-decoration: none;
            padding: 12px 15px;
            display: block;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .sidebar-menu a:hover {
            background: rgba(255,255,255,0.1);
        }

        .sidebar-menu a.active {
            background: rgba(255,255,255,0.2);
            border-left: 4px solid white;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
        }

        .navbar-custom {
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            padding: 15px 20px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #7B3FF2;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }

        .dashboard-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .welcome-section h1 {
            color: #333;
            margin-bottom: 10px;
        }

        .welcome-section p {
            color: #666;
            margin: 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            border-left: 4px solid #7B3FF2;
        }

        .stat-card i {
            font-size: 32px;
            color: #7B3FF2;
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

        .course-card {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            margin-bottom: 20px;
        }

        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .course-card-header {
            background: linear-gradient(135deg, #7B3FF2 0%, #5A2D99 100%);
            color: white;
            padding: 15px;
        }

        .course-card-body {
            padding: 15px;
        }

        .course-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }

        .course-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            font-size: 14px;
            color: #666;
            flex-wrap: wrap;
            gap: 10px;
        }

        .btn-action {
            background: #7B3FF2;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
            font-size: 13px;
            margin-right: 5px;
        }

        .btn-action:hover {
            background: #5A2D99;
            color: white;
            text-decoration: none;
        }

        .btn-create {
            background: #7B3FF2;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
            width: 100%;
            font-size: 16px;
        }

        .btn-create:hover {
            background: #5A2D99;
            color: white;
            text-decoration: none;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .empty-state i {
            font-size: 48px;
            color: #ddd;
            margin-bottom: 20px;
        }

        .alert-message {
            border-radius: 8px;
            margin-bottom: 20px;
            padding: 15px;
        }

        .btn-create {
            background: linear-gradient(135deg, #7B3FF2 0%, #6a2fb5 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(123, 63, 242, 0.3);
        }

        .btn-create:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(123, 63, 242, 0.5);
            background: linear-gradient(135deg, #6a2fb5 0%, #5a2595 100%);
        }

        .btn-create:active {
            transform: scale(0.98);
        }

        .form-group label {
            font-weight: 600;
            color: #333;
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
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .navbar-custom {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-chalkboard-teacher"></i> EduMax
        </div>
        <ul class="sidebar-menu">
            <li><a href="?page=accueil" class="<?php echo $page == 'accueil' ? 'active' : ''; ?>"><i class="fas fa-home"></i> Accueil</a></li>
            <li><a href="?page=mes_cours" class="<?php echo $page == 'mes_cours' ? 'active' : ''; ?>"><i class="fas fa-book"></i> Mes cours</a></li>
            <li><a href="?page=creer_cours" class="<?php echo $page == 'creer_cours' ? 'active' : ''; ?>"><i class="fas fa-plus-circle"></i> Créer un cours</a></li>
            <li><a href="?page=etudiants" class="<?php echo $page == 'etudiants' ? 'active' : ''; ?>"><i class="fas fa-users"></i> Mes étudiants</a></li>
            <li><a href="?page=profil" class="<?php echo $page == 'profil' ? 'active' : ''; ?>"><i class="fas fa-user"></i> Profil</a></li>
            <li><a href="?page=parametres" class="<?php echo $page == 'parametres' ? 'active' : ''; ?>"><i class="fas fa-cog"></i> Paramètres</a></li>
            <li><a href="?logout"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <div class="navbar-custom">
            <h2 style="margin: 0; color: #333;">Espace Professeur</h2>
            <div class="user-info">
                <div class="user-avatar"><?php echo substr($user_name, 0, 1); ?></div>
                <div>
                    <strong><?php echo htmlspecialchars($user_name); ?></strong><br>
                    <small style="color: #666;"><?php echo htmlspecialchars($user_email); ?></small>
                </div>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($message == 'cours_created'): ?>
            <div class="alert alert-success alert-message">
                <i class="fas fa-check-circle"></i> Cours créé avec succès!
            </div>
        <?php elseif ($message == 'cours_updated'): ?>
            <div class="alert alert-success alert-message">
                <i class="fas fa-check-circle"></i> Cours modifié avec succès!
            </div>
        <?php elseif ($message == 'cours_deleted'): ?>
            <div class="alert alert-success alert-message">
                <i class="fas fa-check-circle"></i> Cours supprimé avec succès!
            </div>
        <?php elseif ($message == 'titre_required'): ?>
            <div class="alert alert-danger alert-message">
                <i class="fas fa-exclamation-circle"></i> Le titre du cours est obligatoire.
            </div>
        <?php endif; ?>

        <!-- PAGE: ACCUEIL -->
        <?php if ($page == 'accueil'): ?>
            <!-- Welcome Section -->
            <div class="dashboard-card welcome-section">
                <h1>Bienvenue, Professeur <?php echo htmlspecialchars($user_name); ?> ðŸ‘‹</h1>
                <p>Gérez vos cours, vos étudiants et créez un contenu pédagogique de qualité.</p>
            </div>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-book"></i>
                    <h3><?php echo $stats['total_cours'] ?? 0; ?></h3>
                    <p>Cours créés</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <h3><?php echo $stats['total_etudiants'] ?? 0; ?></h3>
                    <p>Étudiants inscrits</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-chart-pie"></i>
                    <h3><?php echo round($stats['progression_moyenne'] ?? 0); ?>%</h3>
                    <p>Progression moyenne</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-plus-circle"></i>
                    <h3>
                        <a href="?page=creer_cours" style="color: #7B3FF2; text-decoration: none;">
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </h3>
                    <p>Créer un cours</p>
                </div>
            </div>

            <!-- Recent Courses -->
            <div class="dashboard-card" style="margin-top: 30px;">
                <h3><i class="fas fa-book-open"></i> Mes cours récents</h3>
                <?php if (count($mes_cours) > 0): ?>
                    <div style="margin-top: 15px;">
                        <?php foreach (array_slice($mes_cours, 0, 3) as $cours): ?>
                            <div class="course-card">
                                <div class="course-card-header">
                                    <div class="course-title"><?php echo htmlspecialchars($cours['titre']); ?></div>
                                    <small><?php echo $cours['nombre_etudiants']; ?> étudiant(s) inscrit(s)</small>
                                </div>
                                <div class="course-card-body">
                                    <p><?php echo htmlspecialchars(substr($cours['description'] ?? '', 0, 100)); ?>...</p>
                                    <div class="course-info">
                                        <span><i class="fas fa-clock"></i> <?php echo $cours['duree'] ?? '0'; ?> heures</span>
                                        <span class="badge badge-warning"><?php echo ucfirst($cours['niveau']); ?></span>
                                        <span class="badge badge-info">€<?php echo number_format($cours['prix'] ?? 0, 2); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Vous n'avez pas encore créé de cours. <a href="?page=creer_cours">Créez votre premier cours!</a></p>
                    </div>
                <?php endif; ?>
            </div>

        <!-- PAGE: MES COURS -->
        <?php elseif ($page == 'mes_cours'): ?>
            <div class="dashboard-card">
                <h2><i class="fas fa-book"></i> Mes Cours (<?php echo count($mes_cours); ?>)</h2>
                
                <?php if (count($mes_cours) > 0): ?>
                    <div style="margin-top: 20px;">
                        <?php foreach ($mes_cours as $cours): ?>
                            <div class="course-card">
                                <div class="course-card-header">
                                    <div class="course-title"><?php echo htmlspecialchars($cours['titre']); ?></div>
                                    <small><?php echo $cours['nombre_etudiants']; ?> étudiant(s)</small>
                                </div>
                                <div class="course-card-body">
                                    <p><?php echo htmlspecialchars(substr($cours['description'] ?? '', 0, 150)); ?>...</p>
                                    <div class="course-info">
                                        <span><i class="fas fa-clock"></i> <?php echo $cours['duree'] ?? '0'; ?> heures</span>
                                        <span class="badge badge-warning"><?php echo ucfirst($cours['niveau']); ?></span>
                                        <span class="badge badge-info">€<?php echo number_format($cours['prix'] ?? 0, 2); ?></span>
                                        <span class="badge badge-success"><?php echo htmlspecialchars($cours['categorie']); ?></span>
                                    </div>
                                    <div style="margin-top: 10px;">
                                        <a href="?page=modifier_cours&edit=<?php echo $cours['id']; ?>" class="btn-action">
                                            <i class="fas fa-edit"></i> Modifier
                                        </a>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="cours_id" value="<?php echo $cours['id']; ?>">
                                            <button type="submit" name="supprimer_cours" class="btn-action" style="background: #dc3545;" onclick="return confirm('Êtes-vous sûr?')">
                                                <i class="fas fa-trash"></i> Supprimer
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Vous n'avez pas encore créé de cours. <a href="?page=creer_cours">Créez votre premier cours!</a></p>
                    </div>
                <?php endif; ?>
            </div>

        <!-- PAGE: CRÉER/MODIFIER UN COURS -->
        <?php elseif ($page == 'creer_cours' || $page == 'modifier_cours'): ?>
            <div class="dashboard-card">
                <h2><?php echo $page == 'creer_cours' ? 'Créer un nouveau cours' : 'Modifier le cours'; ?></h2>
                
                <?php if ($cours_edit && $page == 'modifier_cours'): ?>
                    <form method="POST" style="margin-top: 20px;">
                        <input type="hidden" name="cours_id" value="<?php echo $cours_edit['id']; ?>">
                        
                        <div class="form-group">
                            <label for="titre">Titre du cours *</label>
                            <input type="text" class="form-control" id="titre" name="titre" value="<?php echo htmlspecialchars($cours_edit['titre']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="5"><?php echo htmlspecialchars($cours_edit['description'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="categorie">Catégorie</label>
                                <select class="form-control" id="categorie" name="categorie">
                                    <option value="">Choisir une catégorie</option>
                                    <option value="Programmation" <?php echo $cours_edit['categorie'] == 'Programmation' ? 'selected' : ''; ?>>Programmation</option>
                                    <option value="Web Design" <?php echo $cours_edit['categorie'] == 'Web Design' ? 'selected' : ''; ?>>Web Design</option>
                                    <option value="Marketing" <?php echo $cours_edit['categorie'] == 'Marketing' ? 'selected' : ''; ?>>Marketing</option>
                                    <option value="Photographie" <?php echo $cours_edit['categorie'] == 'Photographie' ? 'selected' : ''; ?>>Photographie</option>
                                    <option value="Entrepreneuriat" <?php echo $cours_edit['categorie'] == 'Entrepreneuriat' ? 'selected' : ''; ?>>Entrepreneuriat</option>
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="prix">Prix (€)</label>
                                <input type="number" class="form-control" id="prix" name="prix" value="<?php echo $cours_edit['prix']; ?>" step="0.01">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="niveau">Niveau</label>
                                <select class="form-control" id="niveau" name="niveau">
                                    <option value="débutant" <?php echo $cours_edit['niveau'] == 'débutant' ? 'selected' : ''; ?>>Débutant</option>
                                    <option value="intermédiaire" <?php echo $cours_edit['niveau'] == 'intermédiaire' ? 'selected' : ''; ?>>Intermédiaire</option>
                                    <option value="avancé" <?php echo $cours_edit['niveau'] == 'avancé' ? 'selected' : ''; ?>>Avancé</option>
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="duree">Durée (heures)</label>
                                <input type="number" class="form-control" id="duree" name="duree" value="<?php echo $cours_edit['duree']; ?>">
                            </div>
                        </div>

                        <button type="submit" name="modifier_cours" class="btn-create">
                            <i class="fas fa-save"></i> Enregistrer les modifications
                        </button>
                        <a href="?page=mes_cours" class="btn btn-secondary" style="width: 100%; margin-top: 10px;">Annuler</a>
                    </form>
                <?php else: ?>
                    <form method="POST" style="margin-top: 20px;">
                        <div class="form-group">
                            <label for="titre">Titre du cours *</label>
                            <input type="text" class="form-control" id="titre" name="titre" placeholder="Ex: Introduction à Python" required>
                        </div>

                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="5" placeholder="Décrivez votre cours en détail..."></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="categorie">Catégorie</label>
                                <select class="form-control" id="categorie" name="categorie">
                                    <option value="">Choisir une catégorie</option>
                                    <option value="Programmation">Programmation</option>
                                    <option value="Web Design">Web Design</option>
                                    <option value="Marketing">Marketing</option>
                                    <option value="Photographie">Photographie</option>
                                    <option value="Entrepreneuriat">Entrepreneuriat</option>
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="prix">Prix (€)</label>
                                <input type="number" class="form-control" id="prix" name="prix" placeholder="19.99" step="0.01" value="0">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="niveau">Niveau</label>
                                <select class="form-control" id="niveau" name="niveau">
                                    <option value="débutant">Débutant</option>
                                    <option value="intermédiaire">Intermédiaire</option>
                                    <option value="avancé">Avancé</option>
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="duree">Durée (heures)</label>
                                <input type="number" class="form-control" id="duree" name="duree" placeholder="10" value="0">
                            </div>
                        </div>

                        <button type="submit" name="creer_cours" class="btn-create">
                            <i class="fas fa-plus"></i> Créer le cours
                        </button>
                    </form>
                <?php endif; ?>
            </div>

        <!-- PAGE: MES ÉTUDIANTS -->
        <?php elseif ($page == 'etudiants'): ?>
            <div class="dashboard-card">
                <h2><i class="fas fa-users"></i> Mes Étudiants (<?php echo count($etudiants); ?>)</h2>
                
                <?php if (count($etudiants) > 0): ?>
                    <div style="margin-top: 20px; overflow-x: auto;">
                        <table class="table table-hover">
                            <thead style="background: #f9f9f9;">
                                <tr>
                                    <th>Nom</th>
                                    <th>Email</th>
                                    <th>Cours inscrits</th>
                                    <th>Progression moyenne</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($etudiants as $etudiant): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($etudiant['nom']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($etudiant['email']); ?></td>
                                        <td><span class="badge badge-info"><?php echo $etudiant['nombre_cours']; ?></span></td>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 10px;">
                                                <div style="background: #e0e0e0; width: 100px; height: 8px; border-radius: 4px; overflow: hidden;">
                                                    <div style="background: #7B3FF2; width: <?php echo round($etudiant['progression_moyenne'] ?? 0); ?>%; height: 100%;"></div>
                                                </div>
                                                <span><?php echo round($etudiant['progression_moyenne'] ?? 0); ?>%</span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Vous n'avez pas encore d'étudiants. Créez des cours pour commencer!</p>
                    </div>
                <?php endif; ?>
            </div>

        <!-- PAGE: PROFIL -->
        <?php elseif ($page == 'profil'): ?>
            <div class="dashboard-card">
                <h2><i class="fas fa-user-circle"></i> Mon Profil</h2>
                
                <!-- Messages -->
                <?php if ($message == 'profil_updated'): ?>
                    <div class="alert alert-success alert-message" style="margin-top: 20px;">
                        <i class="fas fa-check-circle"></i> Profil mis à jour avec succès!
                    </div>
                <?php endif; ?>
                
                <div style="margin-top: 20px;">
                    <ul class="nav nav-tabs" role="tablist" style="margin-bottom: 20px;">
                        <li class="nav-item">
                            <a class="nav-link active" data-toggle="tab" href="#infos">Informations</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-toggle="tab" href="#modifier">Modifier</a>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- Tab: Informations -->
                        <div id="infos" class="tab-pane fade show active">
                            <div style="display: flex; gap: 30px; align-items: flex-start;">
                                <div style="text-align: center;">
                                    <div class="user-avatar" style="width: 100px; height: 100px; font-size: 48px;">
                                        <?php echo substr($user_name, 0, 1); ?>
                                    </div>
                                </div>
                                <div style="flex: 1;">
                                    <p style="margin: 10px 0;"><strong>Nom:</strong> <?php echo htmlspecialchars($user_name); ?></p>
                                    <p style="margin: 10px 0;"><strong>Email:</strong> <?php echo htmlspecialchars($user_email); ?></p>
                                    <p style="margin: 10px 0;"><strong>Type:</strong> <span class="badge badge-primary">Professeur</span></p>
                                    <p style="margin: 10px 0;"><strong>Cours créés:</strong> <?php echo $stats['total_cours'] ?? 0; ?></p>
                                    <p style="margin: 10px 0;"><strong>Étudiants:</strong> <?php echo $stats['total_etudiants'] ?? 0; ?></p>
                                </div>
                            </div>
                        </div>

                        <!-- Tab: Modifier -->
                        <div id="modifier" class="tab-pane fade">
                            <form method="POST" style="max-width: 500px;">
                                <div class="form-group">
                                    <label for="nom">Nom *</label>
                                    <input type="text" class="form-control" id="nom" name="nom" value="<?php echo htmlspecialchars($user_name); ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="email">Email *</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user_email); ?>" required>
                                </div>

                                <button type="submit" name="modifier_profil" class="btn-create">
                                    <i class="fas fa-save"></i> Enregistrer les modifications
                                </button>
                                <button type="reset" class="btn btn-secondary" style="width: 100%; margin-top: 10px;">
                                    <i class="fas fa-undo"></i> Annuler
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

        <!-- PAGE: PARAMÈTRES -->
        <?php elseif ($page == 'parametres'): ?>
            <div class="dashboard-card">
                <h2><i class="fas fa-cog"></i> Paramètres</h2>
                <?php if (isset($_GET['message']) && $_GET['message'] == 'password_updated'): ?>
                    <div class="alert alert-success alert-message" style="margin-top: 20px;">
                        <i class="fas fa-check-circle"></i> Mot de passe modifie avec succes.
                    </div>
                <?php elseif (isset($_GET['message']) && $_GET['message'] == 'password_fields_required'): ?>
                    <div class="alert alert-danger alert-message" style="margin-top: 20px;">
                        <i class="fas fa-exclamation-circle"></i> Tous les champs mot de passe sont obligatoires.
                    </div>
                <?php elseif (isset($_GET['message']) && $_GET['message'] == 'password_mismatch'): ?>
                    <div class="alert alert-danger alert-message" style="margin-top: 20px;">
                        <i class="fas fa-exclamation-circle"></i> Les nouveaux mots de passe ne correspondent pas.
                    </div>
                <?php elseif (isset($_GET['message']) && $_GET['message'] == 'password_too_short'): ?>
                    <div class="alert alert-danger alert-message" style="margin-top: 20px;">
                        <i class="fas fa-exclamation-circle"></i> Le nouveau mot de passe doit contenir au moins 6 caracteres.
                    </div>
                <?php elseif (isset($_GET['message']) && $_GET['message'] == 'current_password_invalid'): ?>
                    <div class="alert alert-danger alert-message" style="margin-top: 20px;">
                        <i class="fas fa-exclamation-circle"></i> Mot de passe actuel incorrect.
                    </div>
                <?php elseif (isset($_GET['message']) && $_GET['message'] == 'delete_password_required'): ?>
                    <div class="alert alert-danger alert-message" style="margin-top: 20px;">
                        <i class="fas fa-exclamation-circle"></i> Saisissez votre mot de passe pour supprimer le compte.
                    </div>
                <?php elseif (isset($_GET['message']) && $_GET['message'] == 'delete_password_invalid'): ?>
                    <div class="alert alert-danger alert-message" style="margin-top: 20px;">
                        <i class="fas fa-exclamation-circle"></i> Mot de passe incorrect, suppression annulee.
                    </div>
                <?php elseif (isset($_GET['message']) && $_GET['message'] == 'delete_error'): ?>
                    <div class="alert alert-danger alert-message" style="margin-top: 20px;">
                        <i class="fas fa-exclamation-circle"></i> Une erreur est survenue pendant la suppression du compte.
                    </div>
                <?php endif; ?>
                <div style="margin-top: 20px;">
                    <h4>Préférences de sécurité</h4>
                    <div style="margin-top: 15px;">
                        <form method="POST" style="max-width: 500px;">
                            <div class="form-group">
                                <label for="current_password">Mot de passe actuel *</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                            <div class="form-group">
                                <label for="new_password">Nouveau mot de passe *</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" minlength="6" required>
                            </div>
                            <div class="form-group">
                                <label for="confirm_new_password">Confirmer le nouveau mot de passe *</label>
                                <input type="password" class="form-control" id="confirm_new_password" name="confirm_new_password" minlength="6" required>
                            </div>
                            <button type="submit" name="changer_mot_de_passe" class="btn btn-warning">
                                <i class="fas fa-key"></i> Changer le mot de passe
                            </button>
                        </form>
                    </div>
                </div>
                <hr>
                <div style="margin-top: 20px;">
                    <h4>Danger Zone</h4>
                    <p style="color: #666;">Attention: Ces actions sont irréversibles.</p>
                    <form method="POST" style="max-width: 500px;" onsubmit="return confirm('Voulez-vous vraiment supprimer votre compte ? Cette action est irreversible.');">
                        <div class="form-group">
                            <label for="delete_password">Mot de passe *</label>
                            <input type="password" class="form-control" id="delete_password" name="delete_password" required>
                        </div>
                        <button type="submit" name="supprimer_compte" class="btn btn-danger">
                            <i class="fas fa-trash"></i> Supprimer mon compte
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.3/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>

