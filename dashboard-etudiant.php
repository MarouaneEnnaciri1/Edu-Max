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

$createPanierTable = "CREATE TABLE IF NOT EXISTS `paniers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `etudiant_id` INT NOT NULL,
    `cours_id` INT,
    `titre_cours` VARCHAR(255),
    `prix` DECIMAL(10, 2),
    `professeur` VARCHAR(100),
    `date_ajout` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `etudiant_id` (`etudiant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

try {
    $conx->exec($createTableSQL);
    $conx->exec($createCoursTable);
    $conx->exec($createInscriptionCoursTable);
    $conx->exec($createPanierTable);
} catch (PDOException $e) {
    error_log("Table creation info: " . $e->getMessage());
}

// Vérifier si l'utilisateur est connecté et s'il est étudiant
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'etudiant') {
    header('Location: login.php?type=etudiant');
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

// Gérer l'inscription à un cours
// Changer le mot de passe
if (isset($_POST['changer_mot_de_passe'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_new_password = $_POST['confirm_new_password'] ?? '';

    if (empty($current_password) || empty($new_password) || empty($confirm_new_password)) {
        header('Location: dashboard-etudiant.php?page=parametres&message=password_fields_required');
        exit();
    }

    if ($new_password !== $confirm_new_password) {
        header('Location: dashboard-etudiant.php?page=parametres&message=password_mismatch');
        exit();
    }

    if (strlen($new_password) < 6) {
        header('Location: dashboard-etudiant.php?page=parametres&message=password_too_short');
        exit();
    }

    $userStmt = $conx->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = :id AND type_utilisateur = 'etudiant'");
    $userStmt->execute([':id' => $user_id]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($current_password, $user['mot_de_passe'])) {
        header('Location: dashboard-etudiant.php?page=parametres&message=current_password_invalid');
        exit();
    }

    $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $updatePassword = $conx->prepare("UPDATE utilisateurs SET mot_de_passe = :mot_de_passe WHERE id = :id");
    $updatePassword->execute([
        ':mot_de_passe' => $new_hashed_password,
        ':id' => $user_id
    ]);

    header('Location: dashboard-etudiant.php?page=parametres&message=password_updated');
    exit();
}

// Supprimer le compte etudiant
if (isset($_POST['supprimer_compte'])) {
    $delete_password = $_POST['delete_password'] ?? '';

    if (empty($delete_password)) {
        header('Location: dashboard-etudiant.php?page=parametres&message=delete_password_required');
        exit();
    }

    $userStmt = $conx->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = :id AND type_utilisateur = 'etudiant'");
    $userStmt->execute([':id' => $user_id]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($delete_password, $user['mot_de_passe'])) {
        header('Location: dashboard-etudiant.php?page=parametres&message=delete_password_invalid');
        exit();
    }

    try {
        $conx->beginTransaction();

        $deleteInscriptions = $conx->prepare("DELETE FROM inscriptions_cours WHERE etudiant_id = :etudiant_id");
        $deleteInscriptions->execute([':etudiant_id' => $user_id]);

        $deletePanier = $conx->prepare("DELETE FROM paniers WHERE etudiant_id = :etudiant_id");
        $deletePanier->execute([':etudiant_id' => $user_id]);

        $deleteUser = $conx->prepare("DELETE FROM utilisateurs WHERE id = :id AND type_utilisateur = 'etudiant'");
        $deleteUser->execute([':id' => $user_id]);

        $conx->commit();
    } catch (PDOException $e) {
        if ($conx->inTransaction()) {
            $conx->rollBack();
        }
        header('Location: dashboard-etudiant.php?page=parametres&message=delete_error');
        exit();
    }

    session_unset();
    session_destroy();
    header('Location: index.php');
    exit();
}

if (isset($_POST['inscrire_cours'])) {
    $cours_id = $_POST['cours_id'] ?? 0;
    
    $check = $conx->prepare("SELECT * FROM inscriptions_cours WHERE etudiant_id = :etudiant_id AND cours_id = :cours_id");
    $check->execute([':etudiant_id' => $user_id, ':cours_id' => $cours_id]);
    
    if ($check->rowCount() == 0) {
        $insert = $conx->prepare("INSERT INTO inscriptions_cours (etudiant_id, cours_id, statut) VALUES (:etudiant_id, :cours_id, 'en_cours')");
        $insert->execute([':etudiant_id' => $user_id, ':cours_id' => $cours_id]);
        header('Location: dashboard-etudiant.php?page=mes_cours&message=inscription_success');
        exit();
    } else {
        header('Location: dashboard-etudiant.php?page=mes_cours&message=already_enrolled');
        exit();
    }
}

// Ajouter un cours au panier
if (isset($_POST['ajouter_au_panier'])) {
    $cours_id = $_POST['cours_id'] ?? 0;
    
    try {
        $check = $conx->prepare("SELECT * FROM paniers WHERE etudiant_id = :etudiant_id AND cours_id = :cours_id");
        $check->execute([':etudiant_id' => $user_id, ':cours_id' => $cours_id]);
        
        if ($check->rowCount() == 0) {
            $insert = $conx->prepare("INSERT INTO paniers (etudiant_id, cours_id) VALUES (:etudiant_id, :cours_id)");
            $insert->execute([':etudiant_id' => $user_id, ':cours_id' => $cours_id]);
            header('Location: dashboard-etudiant.php?page=cours_disponibles&message=ajout_panier_success');
            exit();
        } else {
            header('Location: dashboard-etudiant.php?page=cours_disponibles&message=deja_dans_panier');
            exit();
        }
    } catch (PDOException $e) {
        header('Location: dashboard-etudiant.php?page=cours_disponibles&message=erreur_panier');
        exit();
    }
}

// Supprimer un cours du panier
if (isset($_POST['supprimer_du_panier'])) {
    $panier_id = $_POST['panier_id'] ?? 0;
    
    try {
        $delete = $conx->prepare("DELETE FROM paniers WHERE id = :panier_id AND etudiant_id = :etudiant_id");
        $delete->execute([':panier_id' => $panier_id, ':etudiant_id' => $user_id]);
        header('Location: dashboard-etudiant.php?page=panier&message=suppression_success');
        exit();
    } catch (PDOException $e) {
        header('Location: dashboard-etudiant.php?page=panier&message=erreur_suppression');
        exit();
    }
}

// Vider le panier
if (isset($_POST['vider_panier'])) {
    try {
        $delete = $conx->prepare("DELETE FROM paniers WHERE etudiant_id = :etudiant_id");
        $delete->execute([':etudiant_id' => $user_id]);
        header('Location: dashboard-etudiant.php?page=panier&message=panier_vide');
        exit();
    } catch (PDOException $e) {
        header('Location: dashboard-etudiant.php?page=panier&message=erreur_vidage');
        exit();
    }
}

// Checkout - passer commande
if (isset($_POST['checkout_panier'])) {
    try {
        // Récupérer tous les articles du panier
        $panier_items = $conx->prepare("SELECT cours_id FROM paniers WHERE etudiant_id = :etudiant_id");
        $panier_items->execute([':etudiant_id' => $user_id]);
        $items = $panier_items->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($items)) {
            // Ajouter chaque cours aux inscriptions
            $insert_inscription = $conx->prepare("INSERT IGNORE INTO inscriptions_cours (etudiant_id, cours_id, statut) VALUES (:etudiant_id, :cours_id, 'en_cours')");
            
            foreach ($items as $item) {
                $insert_inscription->execute([
                    ':etudiant_id' => $user_id,
                    ':cours_id' => $item['cours_id']
                ]);
            }
            
            // Vider le panier
            $delete = $conx->prepare("DELETE FROM paniers WHERE etudiant_id = :etudiant_id");
            $delete->execute([':etudiant_id' => $user_id]);
            
            header('Location: dashboard-etudiant.php?page=mes_cours&message=checkout_success');
            exit();
        } else {
            header('Location: dashboard-etudiant.php?page=panier&message=panier_vide');
            exit();
        }
    } catch (PDOException $e) {
        header('Location: dashboard-etudiant.php?page=panier&message=erreur_checkout');
        exit();
    }
}


// Récupérer les statistiques
$stats_query = $conx->prepare("
    SELECT 
        COUNT(DISTINCT ic.id) as cours_en_cours,
        COUNT(DISTINCT CASE WHEN ic.statut = 'terminé' THEN ic.id END) as cours_termines,
        ROUND(AVG(ic.progression), 0) as progression_moyenne,
        COUNT(DISTINCT CASE WHEN ic.progression = 100 THEN ic.id END) as certificats
    FROM inscriptions_cours ic
    WHERE ic.etudiant_id = :user_id
");
$stats_query->execute([':user_id' => $user_id]);
$stats = $stats_query->fetch(PDO::FETCH_ASSOC);

// Récupérer les cours de l'étudiant
$mes_cours_query = $conx->prepare("
    SELECT c.*, ic.progression, ic.statut, ic.date_inscription,
           u.nom as professeur_nom
    FROM inscriptions_cours ic
    JOIN cours c ON ic.cours_id = c.id
    JOIN utilisateurs u ON c.professeur_id = u.id
    WHERE ic.etudiant_id = :user_id
    ORDER BY ic.date_inscription DESC
");
$mes_cours_query->execute([':user_id' => $user_id]);
$mes_cours = $mes_cours_query->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les cours disponibles
$cours_disponibles_query = $conx->prepare("
    SELECT c.*, u.nom as professeur_nom
    FROM cours c
    JOIN utilisateurs u ON c.professeur_id = u.id
    WHERE c.id NOT IN (
        SELECT cours_id FROM inscriptions_cours WHERE etudiant_id = :user_id
    )
    ORDER BY c.date_creation DESC
");
$cours_disponibles_query->execute([':user_id' => $user_id]);
$cours_disponibles = $cours_disponibles_query->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les articles du panier
$panier_query = $conx->prepare("
    SELECT p.*, 
           COALESCE(c.titre, p.titre_cours) as titre, 
           c.description, 
           COALESCE(c.prix, p.prix) as prix, 
           c.image, 
           c.duree, 
           c.niveau,
           COALESCE(u.nom, p.professeur) as professeur_nom,
           CASE 
               WHEN p.cours_id IS NOT NULL THEN 'catalogue'
               ELSE 'direct'
           END as source
    FROM paniers p
    LEFT JOIN cours c ON p.cours_id = c.id AND p.cours_id IS NOT NULL
    LEFT JOIN utilisateurs u ON c.professeur_id = u.id
    WHERE p.etudiant_id = :user_id
    ORDER BY p.date_ajout DESC
");
$panier_query->execute([':user_id' => $user_id]);
$panier_items = $panier_query->fetchAll(PDO::FETCH_ASSOC);

// Calculer le total du panier
$panier_total = 0;
foreach ($panier_items as $item) {
    $panier_total += $item['prix'] ?? 0;
}

// Compter les articles du panier
$panier_count = count($panier_items);

$page = $_GET['page'] ?? 'accueil';
$message = $_GET['message'] ?? '';
?>
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord Étudiant - EduMax</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            background: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .sidebar {
            background: linear-gradient(135deg, #33A478 0%, #2d8659 100%);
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
            background: #33A478;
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
            border-left: 4px solid #33A478;
        }

        .stat-card i {
            font-size: 32px;
            color: #33A478;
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

        .btn-logout {
            background: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .btn-logout:hover {
            background: #c82333;
            color: white;
            text-decoration: none;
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
            background: linear-gradient(135deg, #33A478 0%, #2d8659 100%);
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
        }

        .progress-bar-custom {
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 10px;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #33A478 0%, #2d8659 100%);
            width: 0%;
        }

        .btn-enroll {
            background: #33A478;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s;
            width: 100%;
        }

        .btn-enroll:hover {
            background: #2d8659;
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
            background: linear-gradient(135deg, #33A478 0%, #2d8659 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(51, 164, 120, 0.3);
        }

        .btn-create:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(51, 164, 120, 0.5);
            background: linear-gradient(135deg, #2d8659 0%, #236b47 100%);
        }

        .btn-create:active {
            transform: scale(0.98);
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
    <!-- Messages d'alerte -->
    <?php
        if (isset($_SESSION['error_message'])) {
            echo '<div class="alert alert-danger alert-dismissible fade show" role="alert" style="margin: 0; border-radius: 0; position: fixed; top: 0; left: 0; right: 0; padding: 20px; z-index: 9999; width: 100%;">
                      <strong>Erreur:</strong> ' . htmlspecialchars($_SESSION['error_message']) . '
                      <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                          <span aria-hidden="true">&times;</span>
                      </button>
                  </div>';
            unset($_SESSION['error_message']);
        }
        
        if (isset($_SESSION['success_message'])) {
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert" style="margin: 0; border-radius: 0; position: fixed; top: 0; left: 0; right: 0; padding: 20px; z-index: 9999; width: 100%;">
                      <strong>Succès:</strong> ' . htmlspecialchars($_SESSION['success_message']) . '
                      <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                          <span aria-hidden="true">&times;</span>
                      </button>
                  </div>';
            unset($_SESSION['success_message']);
        }
    ?>
    
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-graduation-cap"></i> EduMax
        </div>
        <ul class="sidebar-menu">
            <li><a href="?page=accueil" class="<?php echo $page == 'accueil' ? 'active' : ''; ?>"><i class="fas fa-home"></i> Accueil</a></li>
            <li><a href="?page=mes_cours" class="<?php echo $page == 'mes_cours' ? 'active' : ''; ?>"><i class="fas fa-book"></i> Mes cours</a></li>
            <li><a href="?page=cours_disponibles" class="<?php echo $page == 'cours_disponibles' ? 'active' : ''; ?>"><i class="fas fa-search"></i> Découvrir</a></li>
            <li>
                <a href="?page=panier" class="<?php echo $page == 'panier' ? 'active' : ''; ?>">
                    <i class="fas fa-shopping-cart"></i> Panier
                    <?php if ($panier_count > 0): ?>
                        <span class="badge badge-light" style="margin-left: 10px;"><?php echo $panier_count; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li><a href="?page=statistiques" class="<?php echo $page == 'statistiques' ? 'active' : ''; ?>"><i class="fas fa-chart-bar"></i> Statistiques</a></li>
            <li><a href="?page=profil" class="<?php echo $page == 'profil' ? 'active' : ''; ?>"><i class="fas fa-user"></i> Profil</a></li>
            <li><a href="?page=parametres" class="<?php echo $page == 'parametres' ? 'active' : ''; ?>"><i class="fas fa-cog"></i> Paramètres</a></li>
            <li><a href="?logout"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <div class="navbar-custom">
            <h2 style="margin: 0; color: #333;">Mon Tableau de Bord</h2>
            <div class="user-info">
                <div class="user-avatar"><?php echo substr($user_name, 0, 1); ?></div>
                <div>
                    <strong><?php echo htmlspecialchars($user_name); ?></strong><br>
                    <small style="color: #666;"><?php echo htmlspecialchars($user_email); ?></small>
                </div>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($message == 'inscription_success'): ?>
            <div class="alert alert-success alert-message">
                <i class="fas fa-check-circle"></i> Inscription au cours réussie!
            </div>
        <?php elseif ($message == 'already_enrolled'): ?>
            <div class="alert alert-warning alert-message">
                <i class="fas fa-info-circle"></i> Vous êtes déjà inscrit à ce cours.
            </div>
        <?php elseif ($message == 'ajout_panier_success'): ?>
            <div class="alert alert-success alert-message">
                <i class="fas fa-check-circle"></i> Cours ajouté au panier avec succès!
            </div>
        <?php elseif ($message == 'deja_dans_panier'): ?>
            <div class="alert alert-warning alert-message">
                <i class="fas fa-info-circle"></i> Ce cours est déjà dans votre panier.
            </div>
        <?php elseif ($message == 'suppression_success'): ?>
            <div class="alert alert-success alert-message">
                <i class="fas fa-check-circle"></i> Cours supprimé du panier.
            </div>
        <?php elseif ($message == 'panier_vide'): ?>
            <div class="alert alert-info alert-message">
                <i class="fas fa-info-circle"></i> Votre panier a été vidé.
            </div>
        <?php elseif ($message == 'checkout_success'): ?>
            <div class="alert alert-success alert-message">
                <i class="fas fa-check-circle"></i> Paiement réussi! Vous êtes maintenant inscrit aux cours.
            </div>
        <?php elseif ($message == 'erreur_panier' || $message == 'erreur_suppression' || $message == 'erreur_vidage' || $message == 'erreur_checkout'): ?>
            <div class="alert alert-danger alert-message">
                <i class="fas fa-exclamation-circle"></i> Une erreur est survenue. Veuillez réessayer.
            </div>
        <?php endif; ?>

        <!-- PAGE: ACCUEIL -->
        <?php if ($page == 'accueil'): ?>
            <!-- Welcome Section -->
            <div class="dashboard-card welcome-section">
                <h1>Bienvenue, <?php echo htmlspecialchars($user_name); ?> 👋</h1>
                <p>Continuez votre apprentissage et améliorez vos compétences sur EduMax.</p>
            </div>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-book-open"></i>
                    <h3><?php echo $stats['cours_en_cours'] ?? 0; ?></h3>
                    <p>Cours en cours</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-check-circle"></i>
                    <h3><?php echo $stats['cours_termines'] ?? 0; ?></h3>
                    <p>Cours terminés</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-certificate"></i>
                    <h3><?php echo $stats['certificats'] ?? 0; ?></h3>
                    <p>Certificats obtenus</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-chart-pie"></i>
                    <h3><?php echo $stats['progression_moyenne'] ?? 0; ?>%</h3>
                    <p>Progression moyenne</p>
                </div>
            </div>

            <!-- Recent Courses -->
            <div class="dashboard-card" style="margin-top: 30px;">
                <h3><i class="fas fa-history"></i> Cours récents</h3>
                <?php if (count($mes_cours) > 0): ?>
                    <div style="margin-top: 15px;">
                        <?php foreach (array_slice($mes_cours, 0, 3) as $cours): ?>
                            <div class="course-card">
                                <div class="course-card-header">
                                    <div class="course-title"><?php echo htmlspecialchars($cours['titre']); ?></div>
                                    <small>Par <?php echo htmlspecialchars($cours['professeur_nom']); ?></small>
                                </div>
                                <div class="course-card-body">
                                    <div class="course-info">
                                        <span><i class="fas fa-clock"></i> <?php echo $cours['duree'] ?? '0'; ?> heures</span>
                                        <span class="badge badge-primary"><?php echo ucfirst($cours['niveau']); ?></span>
                                    </div>
                                    <div class="progress-bar-custom">
                                        <div class="progress-fill" style="width: <?php echo $cours['progression'] ?? 0; ?>%;"></div>
                                    </div>
                                    <small>Progression: <?php echo $cours['progression'] ?? 0; ?>%</small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Vous n'avez pas encore commencé de cours. <a href="?page=cours_disponibles">Découvrez nos cours!</a></p>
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
                                    <small>Par <?php echo htmlspecialchars($cours['professeur_nom']); ?></small>
                                </div>
                                <div class="course-card-body">
                                    <p><?php echo htmlspecialchars(substr($cours['description'] ?? '', 0, 100)); ?>...</p>
                                    <div class="course-info">
                                        <span><i class="fas fa-clock"></i> <?php echo $cours['duree'] ?? '0'; ?> heures</span>
                                        <span class="badge badge-info"><?php echo ucfirst($cours['niveau']); ?></span>
                                        <span class="badge badge-success"><?php echo ucfirst(str_replace('_', ' ', $cours['statut'])); ?></span>
                                    </div>
                                    <div class="progress-bar-custom">
                                        <div class="progress-fill" style="width: <?php echo $cours['progression'] ?? 0; ?>%;"></div>
                                    </div>
                                    <small>Progression: <?php echo $cours['progression'] ?? 0; ?>%</small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Vous n'êtes inscrit à aucun cours. <a href="?page=cours_disponibles">Consultez nos cours disponibles!</a></p>
                    </div>
                <?php endif; ?>
            </div>

        <!-- PAGE: COURS DISPONIBLES -->
        <?php elseif ($page == 'cours_disponibles'): ?>
            <div class="dashboard-card">
                <h2><i class="fas fa-search"></i> Découvrir les Cours</h2>
                <p style="color: #666; margin-top: 10px;">Explorez notre catalogue complet et inscrivez-vous aux cours qui vous intéressent.</p>
                
                <?php if (count($cours_disponibles) > 0): ?>
                    <div style="margin-top: 20px;">
                        <?php foreach ($cours_disponibles as $cours): ?>
                            <div class="course-card">
                                <div class="course-card-header">
                                    <div class="course-title"><?php echo htmlspecialchars($cours['titre']); ?></div>
                                    <small>Par <?php echo htmlspecialchars($cours['professeur_nom']); ?></small>
                                </div>
                                <div class="course-card-body">
                                    <p><?php echo htmlspecialchars(substr($cours['description'] ?? '', 0, 150)); ?>...</p>
                                    <div class="course-info">
                                        <span><i class="fas fa-clock"></i> <?php echo $cours['duree'] ?? '0'; ?> heures</span>
                                        <span class="badge badge-warning"><?php echo ucfirst($cours['niveau']); ?></span>
                                        <span class="badge badge-danger">€<?php echo number_format($cours['prix'] ?? 0, 2); ?></span>
                                    </div>
                                    <form method="POST" style="margin-top: 10px;">
                                        <input type="hidden" name="cours_id" value="<?php echo $cours['id']; ?>">
                                        <button type="submit" name="ajouter_au_panier" class="btn-enroll">
                                            <i class="fas fa-shopping-cart"></i> Ajouter au panier
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Aucun cours disponible pour le moment.</p>
                    </div>
                <?php endif; ?>
            </div>

        <!-- PAGE: PANIER -->
        <?php elseif ($page == 'panier'): ?>
            <div class="dashboard-card">
                <h2><i class="fas fa-shopping-cart"></i> Mon Panier</h2>
                
                <?php if (count($panier_items) > 0): ?>
                    <div style="margin-top: 20px;">
                        <!-- Cart Items -->
                        <?php foreach ($panier_items as $item): ?>
                            <div class="course-card">
                                <div class="course-card-header">
                                    <div class="course-title"><?php echo htmlspecialchars($item['titre']); ?></div>
                                    <small>Par <?php echo htmlspecialchars($item['professeur_nom']); ?></small>
                                </div>
                                <div class="course-card-body">
                                    <p><?php echo htmlspecialchars(substr($item['description'] ?? '', 0, 150)); ?>...</p>
                                    <div class="course-info">
                                        <span><i class="fas fa-clock"></i> <?php echo $item['duree'] ?? '0'; ?> heures</span>
                                        <span class="badge badge-warning"><?php echo ucfirst($item['niveau']); ?></span>
                                        <span class="badge badge-danger" style="font-size: 16px;">€<?php echo number_format($item['prix'] ?? 0, 2); ?></span>
                                    </div>
                                    <form method="POST" style="margin-top: 10px;">
                                        <input type="hidden" name="panier_id" value="<?php echo $item['id']; ?>">
                                        <button type="submit" name="supprimer_du_panier" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i> Supprimer du panier
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Cart Summary -->
                    <div class="dashboard-card" style="margin-top: 20px; background: #f9f9f9; border-left: 4px solid #33A478;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <h4 style="margin: 0;">Nombre d'articles</h4>
                                <p style="margin: 0; color: #666;">
                                    <strong style="font-size: 20px; color: #33A478;"><?php echo count($panier_items); ?></strong> cours
                                </p>
                            </div>
                            <div style="text-align: right;">
                                <h4 style="margin: 0;">Total</h4>
                                <p style="margin: 0; color: #666;">
                                    <strong style="font-size: 28px; color: #33A478;">€<?php echo number_format($panier_total, 2); ?></strong>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div style="margin-top: 20px; display: flex; gap: 10px;">
                        <form method="POST" style="flex: 1;">
                            <button type="submit" name="checkout_panier" class="btn-enroll" style="background: #28a745; padding: 12px 20px; font-size: 16px;">
                                <i class="fas fa-credit-card"></i> Procéder au paiement
                            </button>
                        </form>
                        <form method="POST" style="flex: 1;">
                            <button type="submit" name="vider_panier" class="btn-enroll" style="background: #dc3545; padding: 12px 20px; font-size: 16px;">
                                <i class="fas fa-trash-alt"></i> Vider le panier
                            </button>
                        </form>
                    </div>
                    <a href="?page=cours_disponibles" class="btn btn-secondary" style="margin-top: 10px; width: 100%; text-align: center; padding: 10px;">
                        <i class="fas fa-arrow-left"></i> Continuer les achats
                    </a>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-shopping-cart"></i>
                        <h3>Votre panier est vide</h3>
                        <p>Trouvez et ajoutez des cours à votre panier pour commencer votre apprentissage.</p>
                        <a href="?page=cours_disponibles" class="btn btn-primary" style="margin-top: 20px;">
                            <i class="fas fa-search"></i> Découvrir les cours
                        </a>
                    </div>
                <?php endif; ?>
            </div>

        <!-- PAGE: STATISTIQUES -->
        <?php elseif ($page == 'statistiques'): ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-book-open"></i>
                    <h3><?php echo $stats['cours_en_cours'] ?? 0; ?></h3>
                    <p>Cours en cours</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-check-circle"></i>
                    <h3><?php echo $stats['cours_termines'] ?? 0; ?></h3>
                    <p>Cours terminés</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-certificate"></i>
                    <h3><?php echo $stats['certificats'] ?? 0; ?></h3>
                    <p>Certificats obtenus</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-chart-pie"></i>
                    <h3><?php echo $stats['progression_moyenne'] ?? 0; ?>%</h3>
                    <p>Progression moyenne</p>
                </div>
            </div>

            <div class="dashboard-card" style="margin-top: 30px;">
                <h3>Détail des cours</h3>
                <?php if (count($mes_cours) > 0): ?>
                    <div style="overflow-x: auto; margin-top: 15px;">
                        <table class="table table-hover">
                            <thead class="table-success">
                                <tr>
                                    <th>Titre du cours</th>
                                    <th>Progression</th>
                                    <th>Statut</th>
                                    <th>Date d'inscription</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mes_cours as $cours): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($cours['titre']); ?></td>
                                        <td>
                                            <div class="progress-bar-custom" style="width: 100px;">
                                                <div class="progress-fill" style="width: <?php echo $cours['progression'] ?? 0; ?>%;"></div>
                                            </div>
                                            <?php echo $cours['progression'] ?? 0; ?>%
                                        </td>
                                        <td><span class="badge badge-success"><?php echo ucfirst(str_replace('_', ' ', $cours['statut'])); ?></span></td>
                                        <td><?php echo date('d/m/Y', strtotime($cours['date_inscription'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Aucune donnée disponible.</p>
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
                                    <p style="margin: 10px 0;"><strong>Type:</strong> <span class="badge badge-success">Étudiant</span></p>
                                    <p style="margin: 10px 0;"><strong>Cours suivis:</strong> <?php echo $stats['total_cours'] ?? 0; ?></p>
                                    <p style="margin: 10px 0;"><strong>Progression moyenne:</strong> <?php echo round($stats['progression_moyenne'] ?? 0); ?>%</p>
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
                    <h4>Notifications</h4>
                    <div style="margin-top: 15px;">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="notif1" checked>
                            <label class="custom-control-label" for="notif1">
                                Notifications des nouveaux cours
                            </label>
                        </div>
                        <div class="custom-control custom-checkbox" style="margin-top: 10px;">
                            <input type="checkbox" class="custom-control-input" id="notif2" checked>
                            <label class="custom-control-label" for="notif2">
                                Notifications des messages
                            </label>
                        </div>
                        <div class="custom-control custom-checkbox" style="margin-top: 10px;">
                            <input type="checkbox" class="custom-control-input" id="notif3">
                            <label class="custom-control-label" for="notif3">
                                Notifications marketing
                            </label>
                        </div>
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
