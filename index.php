<?php
session_start();
include('config.php');

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = isset($_POST['phone']) ? $_POST['phone'] : null;
    $subject = $_POST['subject'];
    $type = $_POST['type'];
    $newsletter = isset($_POST['newsletter']) ? 1 : 0;
    $message = $_POST['message'];

    $sql = "INSERT INTO `inscription`(`nom`, `email`, `phone`, `subject`, `type`, `newsletter`, `message`) 
        VALUES (:nom, :email, :phone, :subject, :type, :newsletter, :message)";

$creer = $conx->prepare($sql);
$creer->execute([
    ':nom' => $name,  // Change ici aussi
    ':email' => $email,
    ':phone' => $phone,
    ':subject' => $subject,
    ':type' => $type,
    ':newsletter' => $newsletter,
    ':message' => $message
]);


    // header('Location: create.php'); // Uncomment this line to redirect after submission
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduMax</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>

footer {
            background-color: #ffffff;
            color: #000000;
            padding: 40px 0;
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
        }

        .footer-logo h3 {
            margin-bottom: 10px;
        }

        .footer-logo p {
            max-width: 300px;
        }

        .footer-links,
        .footer-contact {
            margin-bottom: 20px;
        }

        .footer-links h4,
        .footer-contact h4 {
            margin-bottom: 10px;
        }

        .footer-links ul {
            list-style: none;
            padding: 0;
        }

        .footer-links ul li {
            margin-bottom: 10px;
        }

        .footer-links ul li a {
            color: #fff;
            text-decoration: none;
            transition: color 0.3s;
        }

        .footer-links ul li a:hover {
            color: #007bff;
        }

        .footer-contact p {
            margin: 5px 0;
        }

        .footer-social-icons {
            display: flex;
            gap: 20px;
        }

        .footer-social-icons a {
            color: #fff;
            font-size: 20px;
            transition: color 0.3s;
        }

        .footer-social-icons a:hover {
            color: #007bff;
        }

        .footer-bottom {
            text-align: center;
            margin-top: 20px;
            border-top: 1px solid #444;
            padding-top: 20px;
        }

        @media (max-width: 768px) {
            .footer-content {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }

            .footer-links,
            .footer-contact {
                margin-bottom: 20px;
            }
        }

        /* Styles pour le formulaire modal */
        .modal {
            display: none; /* Masqué par défaut */
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.5); /* Fond ombré */
        }

        .modal-content {
            background-color: #fff;
            margin: 10% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 500px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }

        .close:hover,
        .close:focus {
            color: black;
            text-decoration: none;
            cursor: pointer;
        }

        form {
            display: flex;
            flex-direction: column;
        }

        .form-section {
            margin-bottom: 15px;
        }

        .form-section label {
            margin-bottom: 5px;
            font-weight: bold;
        }

        .form-section input[type="text"],
        .form-section input[type="email"],
        .form-section input[type="tel"],
        .form-section select,
        .form-section textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
        }

        .form-section input[type="radio"],
        .form-section input[type="checkbox"] {
            margin-right: 10px;
        }

        .form-section textarea {
            resize: vertical;
            height: 100px;
        }

        button[type="submit"] {
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        button[type="submit"]:hover {
            background-color: #0056b3;
        }

        .hero-buttons button {
            margin-right: 10px;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .hero-buttons button:hover {
            background-color: #0056b3;
        }

        .fixed-navbar {
    position: fixed;
    top: 0;
    width: 100%;
    z-index: 1000;
    box-shadow: 0 4px 2px -2px gray;
}

/* Styles for the toggle button */
.navbar-toggler {
    border-color: #33A478; /* Green border */
}

.navbar-toggler-icon {
    background-image: url("data:image/svg+xml;charset=utf8,%3Csvg viewBox='0 0 30 30' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath stroke='rgba%28255, 255, 255, 1%29' stroke-width='2' linecap='round' linejoin='round' d='M4 7h22M4 15h22M4 23h22'/%3E%3C/svg%3E"); /* White icon */
}

.navbar-toggler:hover, .navbar-toggler:focus {
    background-color: #33A478; /* Green background on hover and focus */
}

.program {
    display: none;
}

.course-search {
            text-align: center;
            margin: 20px 0;
        }
        .program-list {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .program {
            background: #f4f4f4;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
            text-align: center;
            width: 80%;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        .program img {
            max-width: 100%;
            border-radius: 10px;
        }
        .program-info h3 {
            margin-top: 10px;
        }
        .program-info p {
            margin: 10px 0;
        }
        iframe {
            width: 100%;
            height: 315px;
            margin-top: 20px;
            border: none;
        }

        .iframe-container {
            position: relative;
            width: 100%;
            padding-bottom: 56.25%; /* 16:9 aspect ratio */
            margin-top: 20px;
            overflow: hidden;
        }

        .iframe-container iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: none;
            margin: 0;
        }

        .h5-program{
            margin: 20px;
        }

        .hero {
            margin-left: 2%;
            margin-right: 2%;
            border-radius: 0px 0px 20px 20px;
            background-color: #33A478;
            color: #fff;
            box-shadow: 5px 5px 10px #444;
        }

        .hero-section {
            padding: 5px;
        }

        .hero-content {
            display: flex;
        }

        .hero-text {
            text-shadow: 4px 4px 8px #444;
        }

        .btn-app-store, .btn-google-play {
            box-shadow: 5px 5px 10px #444;
        }

        @media (max-width: 768px) {
            .hero-image {
                display: none;
            }
        }
        .courses-section {
            padding: 2rem 0;
            text-align: center;
        }
        .courses {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            justify-content: center;
            padding: 2rem 0;
        }
        .course {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 1rem;
            max-width: 300px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .course:hover {
            transform: translateY(-10px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        .course h3 {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
        }
        .course p {
            margin-bottom: 0.5rem;
        }
        .course .price {
            font-weight: bold;
            color: #33A478; /* Utilisation de votre couleur préférée */
            font-size: 1.25rem;
        }
        .course .btn {
            background-color: #33A478; /* Utilisation de votre couleur préférée */
            border-color: #33A478; /* Utilisation de votre couleur préférée */
            color: white;
            margin-top: 0.5rem;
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
        echo '<div class="alert alert-success alert-dismissible fade show" role="alert" style="margin: 0; border-radius: 0; position: fixed; top: 0; left: 0; right: 0; padding: 20px; z-index: 9999; width: 100%; margin-top: 70px;">
                  <strong>Succès:</strong> ' . htmlspecialchars($_SESSION['success_message']) . '
                  <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                      <span aria-hidden="true">&times;</span>
                  </button>
              </div>';
        unset($_SESSION['success_message']);
    }
?>

<header class="fixed-navbar" style="background-color: rgb(255, 255, 255);">
    <div class="container" style="background-color: rgb(255, 255, 255);">
        <nav class="navbar navbar-expand-lg navbar-light bg-light">
            <a class="navbar-brand" href="#">EduMax <i class="fas fa-graduation-cap"></i></a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#course-program">Programme de cours</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#bootcamp">Bootcamp</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#community">Communauté</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#about-us">À propos de nous</a>
                    </li>
                </ul>
                <div class="my-2 my-lg-0 d-flex flex-column align-items-end">
                    <!-- <button class="btn btn-outline-secondary mb-2" onclick="window.location.href='admin-login.php'"><i class="fas fa-user-shield"></i> Connexion Admin</button> -->
                    <div class="dropdown">
                        <button class="btn btn-outline-success my-2 my-sm-0 dropdown-toggle" type="button" id="startDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fas fa-arrow-right"></i> Commencer
                        </button>
                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="startDropdown">
                            <a class="dropdown-item" href="login.php?type=etudiant">
                                <i class="fas fa-user-graduate"></i> Connexion Étudiant
                            </a>
                            <a class="dropdown-item" href="login.php?type=etudiant">
                                <i class="fas fa-user-plus"></i> S'inscrire en tant qu'Étudiant
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="login.php?type=professeur">
                                <i class="fas fa-chalkboard-teacher"></i> Connexion Professeur
                            </a>
                            <a class="dropdown-item" href="login.php?type=professeur">
                                <i class="fas fa-user-plus"></i> S'inscrire en tant que Professeur
                            </a>
                            <div class="dropdown-divider"></div>
                            <button class="dropdown-item" id="openFormModal">
                                <i class="fas fa-envelope"></i> Nous contacter
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
    </div>
</header>


    <main Style="margin-top:20px;">
    <section class="hero">
        <div class="hero-section">
            <div class="hero-content">
                <div class="hero-text">
                    <h1>Accédez aux meilleurs cours du monde avec EduMax</h1>
                    <p>Découvrez un monde de connaissances avec notre application de cours en ligne de pointe. Permettez-vous de réussir dans votre carrière, vos passions, et votre parcours de croissance personnelle.</p>
                    <div class="hero-buttons">
                        <a href="#" class="btn-app-store"><i class="fab fa-apple"></i> App Store</a>
                        <a href="#" class="btn-google-play"><i class="fab fa-google-play"></i> Google Play</a>
                    </div>
                    <p>Plus de 100 entreprises nous font confiance</p>
                    <div>
                        <img src="img/microsoft-logo.png" alt="Microsoft" style="width: 80px; height: 50px;">
                        <img src="img/evernote-logo.png" alt="Evernote" style="width: 80px; height: 50px;">
                        <img src="img/medium-logo.png" alt="Medium" style="width: 80px; height: 50px;">
                    </div>
                </div>
            </div>
        </div>
        <div class="hero-image">
            <img style="width: 100%;" src="img/appEduMax.png" alt="Phone Mockup">
        </div>
    </section>

        
        <section class="why-choose-us">
            <div class="container" id="course-program"> 
                <h2>Pourquoi nous choisir</h2>
                <div class="features">
                    <div class="feature">
                        <h3><i class="fa-solid fa-chart-line"></i> Suivi des progrès et certifications</h3>
                        <p>Suivez vos progrès et obtenez des certificats à la fin des cours.</p>
                    </div>
                    <div class="feature">
                        <h3><i class="fa-solid fa-mobile-alt"></i> Accessibilité et commodité</h3>
                        <p>Accédez aux cours depuis n'importe quel appareil, à tout moment, pour un maximum de commodité.</p>
                    </div>
                    <div class="feature">
                        <h3><i class="fa-solid fa-book-open"></i> Large choix de cours</h3>
                        <p>Choisissez parmi une large gamme de cours pour répondre à vos intérêts et objectifs de carrière.</p>
                    </div>
                    <div class="feature">
                        <h3><i class="fa-solid fa-chalkboard-teacher"></i> Expérience d'apprentissage interactive</h3>
                        <p>Engagez-vous avec du contenu interactif et collaborez avec vos pairs pour une expérience d'apprentissage enrichissante.</p>
                    </div>
                </div>
            </div>
        </section>
        <section class="boost-skillset">
        <div class="container" id="bootcamp">
            <div class="boost-content">
                <h2>Boostez vos compétences avec notre application d'apprentissage en ligne</h2>
                <p>Il y a toujours plus à explorer et à apprendre. Maximisez votre potentiel avec nos cours complets.</p>
                <div class="categories">
                    <button onclick="showContent('design-graphique')"><i class="fa-solid fa-palette"></i> Design graphique</button>
                    <button onclick="showContent('logiciel-it')"><i class="fa-solid fa-code"></i> Logiciel IT</button>
                    <button onclick="showContent('developpement-web')"><i class="fa-solid fa-globe"></i> Développement web</button>
                    <button onclick="showContent('photographie')"><i class="fa-solid fa-camera"></i> Photographie</button>
                    <button onclick="showContent('entrepreneuriat')"><i class="fa-solid fa-lightbulb"></i> Entrepreneuriat</button>
                    <button onclick="showContent('marketing')"><i class="fa-solid fa-bullhorn"></i> Marketing</button>
                </div>
                <p>1,2M+ Utilisateurs téléchargés</p>
            </div>
        </div>
    </section>

    <section id="programList" class="program-list">
        <article class="program" id="design-graphique">
            <img src="image/designgraphique.avif" alt="Design Graphique">
            <div class="program-info">
                <h3>Design Graphique</h3>
                <p>Explorez les bases du design graphique et apprenez à créer des visuels percutants.</p>
                <div class="iframe-container">
                    <iframe src="https://www.youtube.com/embed/n4lcGn0-JLU" title="Les meilleurs logiciels de design graphique" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                </div>
                <h5 class="h5-program">Schéma du traject d'études Design Graphique</h5>
                <img src="image/design-graphique-schema.jpg" alt="Schéma du traject d'études Design Graphique">
            </div>
        </article>

        <article class="program" id="logiciel-it">
            <img src="image/logicielit.avif" alt="Logiciel IT">
            <div class="program-info">
                <h3>Logiciel IT</h3>
                <p>Développez vos compétences en logiciels informatiques pour une carrière réussie en IT.</p>
                <div class="iframe-container">
                    <iframe src="https://www.youtube.com/embed/cIUFQab0cnQ" title="Présentation de logiciel IT" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                </div>
                <h5 class="h5-program">Schéma du traject d'études Logiciel IT</h5>
                <img src="image/logiciel-it-schema.avif" alt="Schéma du traject d'études Logiciel IT">
            </div>
        </article>

        <article class="program" id="developpement-web">
            <img src="image/developpementweb.jpg" alt="Développement Web">
            <div class="program-info">
                <h3>Développement Web</h3>
                <p>Apprenez à coder et à créer des sites web dynamiques et interactifs.</p>
                <div class="iframe-container">
                    <iframe src="https://www.youtube.com/embed/DVllUzJGVMA" title="Découvrir le Développement Web" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                </div>
                <h5 class="h5-program">Schéma du traject d'études Développement Web</h5>
                <img src="image/developpement-web-schema.jpg" alt="Schéma du traject d'études Développement Web">
            </div>
        </article>

        <article class="program" id="photographie">
            <img src="image/photographie.avif" alt="Photographie">
            <div class="program-info">
                <h3>Photographie</h3>
                <p>Maîtrisez l'art de la photographie et développez votre style unique.</p>
                <div class="iframe-container">
                    <iframe src="https://www.youtube.com/embed/iDt8coHx3YY" title="Les bases en photographie !" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                </div>
                <h5 class="h5-program">Schéma du traject d'études Photographie</h5>
                <img src="image/photographie-schema.avif" alt="Schéma du traject d'études Photographie">
            </div>
        </article>

        <article class="program" id="entrepreneuriat">
            <img src="image/entrepreneuriat.avif" alt="Entrepreneuriat">
            <div class="program-info">
                <h3>Entrepreneuriat</h3>
                <p>Découvrez les compétences nécessaires pour lancer et gérer votre propre entreprise.</p>
                <div class="iframe-container">
                    <iframe src="https://www.youtube.com/embed/_QCMpgfjxmo" title="Comment devenir un entrepreneur à succès: 3 principes - Franck Nicolas" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                </div>
                <h5 class="h5-program">Schéma du traject d'études Entrepreneuriat</h5>
                <img src="image/entrepreneuriat-schema.avif" alt="Schéma du traject d'études Entrepreneuriat">
            </div>
        </article>

        <article class="program" id="marketing">
            <img src="image/marketing.avif" alt="Marketing">
            <div class="program-info">
                <h3>Marketing</h3>
                <p>Apprenez les stratégies marketing modernes pour promouvoir efficacement vos produits et services.</p>
                <div class="iframe-container">
                    <iframe src="https://www.youtube.com/embed/QusJ4fpWQwA" title="What Is Marketing In 3 Minutes | Marketing For Beginners" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                </div>
                <h5 class="h5-program">Schéma du traject d'études Marketing</h5>
                <img src="image/shema-marketing.avif" alt="Schéma du traject d'études Marketing">
            </div>
        </article>
    </section><br><br>

                <!-- ............................................... -->
                <section class="courses-section">
        <div class="container">
            <h2>Nos Cours Populaires</h2>
            <div class="courses">
                <div class="course">
                    <h3>Le cours complet de théorie du design graphique pour débutants</h3>
                    <p>Par John Doe</p>
                    <p class="price">19,00€</p>
                    <button class="btn" onclick="addToCart('Le cours complet de théorie du design graphique pour débutants', 19.00, 'John Doe')">
                        <i class="fas fa-shopping-cart"></i> Acheter
                    </button>
                </div>
                <div class="course">
                    <h3>Masterclass After Effects : Comment concevoir un personnage</h3>
                    <p>Par Jane Smith</p>
                    <p class="price">29,00€</p>
                    <button class="btn" onclick="addToCart('Masterclass After Effects : Comment concevoir un personnage', 29.00, 'Jane Smith')">
                        <i class="fas fa-shopping-cart"></i> Acheter
                    </button>
                </div>
                <div class="course">
                    <h3>CON2024: Boot Camp vidéo 2020-115</h3>
                    <p>Par Chris Bryant</p>
                    <p class="price">12,00€</p>
                    <button class="btn" onclick="addToCart('CON2024: Boot Camp vidéo 2020-115', 12.00, 'Chris Bryant')">
                        <i class="fas fa-shopping-cart"></i> Acheter
                    </button>
                </div>
                <div class="course">
                    <h3>Les fondamentaux du design UX</h3>
                    <p>Par Emily Clark</p>
                    <p class="price">19,00€</p>
                    <button class="btn" onclick="addToCart('Les fondamentaux du design UX', 19.00, 'Emily Clark')">
                        <i class="fas fa-shopping-cart"></i> Acheter
                    </button>
                </div>
                <div class="course">
                    <h3>Masterclass de développement web + Certification en ligne</h3>
                    <p>Par Michael Brown</p>
                    <p class="price">24,00€</p>
                    <button class="btn" onclick="addToCart('Masterclass de développement web + Certification en ligne', 24.00, 'Michael Brown')">
                        <i class="fas fa-shopping-cart"></i> Acheter
                    </button>
                </div>
                <div class="course">
                    <h3>Python pour la science des données et le Bootcamp d'apprentissage automatique</h3>
                    <p>Par William Green</p>
                    <p class="price">12,00€</p>
                    <button class="btn" onclick="addToCart('Python pour la science des données et le Bootcamp d\'apprentissage automatique', 12.00, 'William Green')">
                        <i class="fas fa-shopping-cart"></i> Acheter
                    </button>
                </div>
            </div>
        </div>
    </section>
        <section class="enjoyable-learning">
            <div class="container" id="community">
                <div class="learning-content">
                    <h2>Des expériences d'apprentissage agréables vous attendent</h2>
                    <p>Engagez-vous avec notre contenu interactif et collaborez avec vos pairs pour une expérience d'apprentissage riche.</p>
                    <p><i class="fa-solid fa-users"></i> 10 000+ Utilisateurs actifs quotidiens</p>
                    <p><i class="fa-solid fa-chart-bar"></i> Taux de réussite des cours de 60%</p>
                </div>
                <div class="learning-image" >
                    <img style="border-radius: 15px; box-shadow: 4px 4px 8px #444;" src="img/head.jpg" alt="Étudiants">
                </div>
            </div>
        </section>
        <section class="faq">
            <div class="container">
                <h2>Vous avez des questions ? Nous avons les réponses !</h2>
                <div class="faq-item">
                    <h3><i class="fa-solid fa-lock"></i> Mes informations personnelles sont-elles en sécurité sur l'application ?</h3>
                    <p>Vos informations sont protégées avec les mesures de sécurité les plus élevées...</p>
                </div>
                <div class="faq-item">
                    <h3><i class="fa-solid fa-book"></i> Quels types de cours sont disponibles sur cette application ?</h3>
                    <p>Nous offrons une large gamme de cours dans divers domaines, y compris...</p>
                </div>
                <div class="faq-item">
                    <h3><i class="fa-solid fa-certificate"></i> Des certificats et des attestations sont-ils fournis à la fin des cours ?</h3>
                    <p>Oui, vous recevrez des certificats à la fin de chaque cours réussi...</p>
                </div>
                <div class="faq-item">
                    <h3><i class="fa-solid fa-comments"></i> Puis-je interagir avec les instructeurs et les autres apprenants ?</h3>
                    <p>Oui, notre plateforme offre des fonctionnalités pour interagir avec les instructeurs...</p>
                </div>
                <div class="faq-item">
                    <h3><i class="fa-solid fa-chart-line"></i> Comment puis-je suivre mes progrès dans les cours ?</h3>
                    <p>Vous pouvez suivre vos progrès via notre tableau de bord complet...</p>
                </div>
                <div class="faq-item">
                    <h3><i class="fa-solid fa-mobile-alt"></i> Puis-je accéder aux cours sur plusieurs appareils ?</h3>
                    <p>Oui, notre application est accessible sur plusieurs appareils pour votre commodité...</p>
                </div>
            </div>
        </section>
        <section class="find-course">
            <div class="container">
                <h2>Trouvons ensemble votre cours en ligne idéal aujourd'hui !</h2>
                <div class="cta-buttons" style=" justify-content: center;">
                    <a href="#" class="btn-app-store"><i class="fa-brands fa-apple"></i> App Store</a>
                    <a href="#" class="btn-google-play"><i class="fa-brands fa-google-play"></i> Google Play</a>
                </div>
            </div>
        </section>
    </main>
     <div id="formModal" class="modal">
            <div class="modal-content" style="max-width: 700px; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
                <span class="close" style="font-size: 28px; font-weight: bold; cursor: pointer; position: absolute; right: 15px; top: 15px; color: #999;">&times;</span>
                
                <div style="background: linear-gradient(135deg, #FF6B6B 0%, #FF8E72 100%); color: white; padding: 30px; text-align: center; border-radius: 12px 12px 0 0;">
                    <h2 style="margin: 0; font-size: 24px;"><i class="fas fa-envelope"></i> Contactez-nous</h2>
                    <p style="margin: 10px 0 0 0; opacity: 0.9;">Nous répondons en 24-48 heures</p>
                </div>

                <form action="" method="post" style="padding: 30px;">
                    <div style="margin-bottom: 20px;">
                        <label for="name" style="font-weight: 600; color: #333; display: block; margin-bottom: 8px;">
                            <i class="fas fa-user"></i> Nom complet <span style="color: #FF6B6B;">*</span>
                        </label>
                        <input type="text" id="name" name="name" required placeholder="Jean Dupont" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; font-family: inherit; transition: all 0.3s;" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                        <div>
                            <label for="email" style="font-weight: 600; color: #333; display: block; margin-bottom: 8px;">
                                <i class="fas fa-envelope"></i> Email <span style="color: #FF6B6B;">*</span>
                            </label>
                            <input type="email" id="email" name="email" required placeholder="vous@exemple.com" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; font-family: inherit; transition: all 0.3s;" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                        <div>
                            <label for="phone" style="font-weight: 600; color: #333; display: block; margin-bottom: 8px;">
                                <i class="fas fa-phone"></i> Téléphone
                            </label>
                            <input type="tel" id="phone" name="phone" placeholder="+33 6 12 34 56 78" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; font-family: inherit; transition: all 0.3s;" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                        <div>
                            <label for="subject" style="font-weight: 600; color: #333; display: block; margin-bottom: 8px;">
                                <i class="fas fa-tag"></i> Sujet <span style="color: #FF6B6B;">*</span>
                            </label>
                            <select id="subject" name="subject" required style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; font-family: inherit; cursor: pointer;">
                                <option value="">-- Sélectionner un sujet --</option>
                                <option value="general" <?php echo ($_POST['subject'] ?? '') == 'general' ? 'selected' : ''; ?>>Demande générale</option>
                                <option value="support" <?php echo ($_POST['subject'] ?? '') == 'support' ? 'selected' : ''; ?>>Support technique</option>
                                <option value="feedback" <?php echo ($_POST['subject'] ?? '') == 'feedback' ? 'selected' : ''; ?>>Retour d'expérience</option>
                                <option value="partnership" <?php echo ($_POST['subject'] ?? '') == 'partnership' ? 'selected' : ''; ?>>Partenariat</option>
                            </select>
                        </div>
                        <div>
                            <label style="font-weight: 600; color: #333; display: block; margin-bottom: 8px;">
                                <i class="fas fa-comment"></i> Type <span style="color: #FF6B6B;">*</span>
                            </label>
                            <div style="display: flex; gap: 15px;">
                                <label style="display: flex; align-items: center; font-weight: 500; cursor: pointer;">
                                    <input type="radio" name="type" value="question" required <?php echo ($_POST['type'] ?? '') == 'question' ? 'checked' : ''; ?> style="margin-right: 5px;">
                                    Question
                                </label>
                                <label style="display: flex; align-items: center; font-weight: 500; cursor: pointer;">
                                    <input type="radio" name="type" value="comment" <?php echo ($_POST['type'] ?? '') == 'comment' ? 'checked' : ''; ?> style="margin-right: 5px;">
                                    Commentaire
                                </label>
                            </div>
                        </div>
                    </div>

                    <div style="margin-bottom: 20px;">
                        <label for="message" style="font-weight: 600; color: #333; display: block; margin-bottom: 8px;">
                            <i class="fas fa-pen"></i> Message <span style="color: #FF6B6B;">*</span>
                        </label>
                        <textarea id="message" name="message" required placeholder="Écrivez votre message ici..." style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; font-family: inherit; min-height: 120px; resize: vertical;" ><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                    </div>

                    <div style="margin-bottom: 20px; padding: 12px; background: #f8f9fa; border-radius: 6px; border-left: 4px solid #FF6B6B;">
                        <label style="display: flex; align-items: center; cursor: pointer; margin: 0;">
                            <input type="checkbox" id="newsletter" name="newsletter" style="margin-right: 10px; width: 18px; height: 18px; cursor: pointer;">
                            <span style="color: #555; font-size: 13px;">S'abonner à notre newsletter pour recevoir les dernières actualités</span>
                        </label>
                    </div>

                    <button type="submit" style="width: 100%; padding: 14px; background: linear-gradient(135deg, #FF6B6B 0%, #FF8E72 100%); color: white; border: none; border-radius: 6px; font-weight: 600; font-size: 15px; cursor: pointer; transition: all 0.3s; box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);">
                        <i class="fas fa-paper-plane"></i> Envoyer le message
                    </button>
                </form>
            </div>
        </div>
    </main>

     <!-- New Section: Benefits -->
     <section id="benefits" class="container mt-5">
    <h1 class="text-center" style="color: #05204F;">Les avantages</h1>
    <h6 class="text-center" style="color: #FA4659; font-size: 30px;">Découvrez les avantages de nos services.</h6>
    <div class="row mt-4">
        <div class="col-md-4 mb-4">
            <div class="card custom-card" style="box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);">
                <div class="card-body">
                    <h5 class="card-title">Apprentissage flexible</h5>
                    <p class="card-text">Accédez à nos cours en ligne à tout moment et depuis n'importe où. Apprenez à votre rythme et selon votre emploi du temps.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card custom-card" style="box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);">
                <div class="card-body">
                    <h5 class="card-title">Formateurs experts</h5>
                    <p class="card-text">Nos formateurs sont des experts reconnus dans leur domaine, prêts à partager leurs connaissances et leur expérience avec vous.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card custom-card" style="box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);">
                <div class="card-body">
                    <h5 class="card-title">Communauté engagée</h5>
                    <p class="card-text">Rejoignez une communauté d'apprenants passionnés. Échangez, partagez et collaborez avec des étudiants du monde entier.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card custom-card" style="box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);">
                <div class="card-body">
                    <h5 class="card-title">Certifications reconnues</h5>
                    <p class="card-text">Obtenez des certifications reconnues par les employeurs et les institutions académiques. Améliorez votre CV et vos perspectives de carrière.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card custom-card" style="box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);">
                <div class="card-body">
                    <h5 class="card-title">Support personnalisé</h5>
                    <p class="card-text">Profitez d'un support personnalisé et d'un accompagnement tout au long de votre parcours d'apprentissage. Nos conseillers sont là pour vous aider.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card custom-card" style="box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);">
                <div class="card-body">
                    <h5 class="card-title">Accès à des ressources variées</h5>
                    <p class="card-text">Bénéficiez d'un accès à une large gamme de ressources pédagogiques, y compris des vidéos, des livres électroniques, des articles et des forums de discussion.</p>
                </div>
            </div>
        </div>
    </div>
</section>


    <!-- Existing content -->

    <footer>
        <div class="container" d="about-us">
            <div class="footer-content">
                <div class="footer-logo">
                    <h3>EduMax</h3>
                    <p>Apprenez en ligne avec nous pour un avenir radieux. Faites le premier pas vers vos objectifs dès aujourd'hui !</p>
                </div>
                <div class="footer-links">
                    <h4>EduMax Entreprise</h4>
                    <ul>
                        <li><a href="#" style="color: #000000;"><i class="fa-solid fa-cogs" style="color: #000000;"></i> Services</a></li>
                        <li><a href="#" style="color: #000000;"><i class="fa-solid fa-envelope" style="color: #000000;"></i> Contactez-nous</a></li>
                        <li><a href="#" style="color: #000000;"><i class="fa-solid fa-headset" style="color: #000000;"></i> Assistance</a></li>
                    </ul>
                </div>
                <div class="footer-contact">
                    <h4>Contactez-nous</h4>
                    <p><i class="fa-solid fa-envelope"></i> Email: support@EduMax.com</p>
                    <p><i class="fa-solid fa-phone"></i> Téléphone: +1 234 567 890</p>
                </div>
                <div class="footer-social-icons">
                    <a href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#" title="Instagram"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 EduMax. Tous droits réservés.</p>
            </div>
        </div>
    </footer>
    <script>
        // Modal functionality
        var modal = document.getElementById("formModal");
        var btn = document.getElementById("openFormModal");
        var span = document.getElementsByClassName("close")[0];

        btn.onclick = function() {
            modal.style.display = "block";
        }

        span.onclick = function() {
            modal.style.display = "none";
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
    </script>
    <!-- input search -->
    <script>
        function searchPrograms() {
    let input = document.getElementById('searchInput').value.toLowerCase();
    let programs = document.querySelectorAll('.program');

    programs.forEach(program => {
        let title = program.getAttribute('data-title').toLowerCase();
        if (title.includes(input)) {
            program.style.display = 'block';
        } else {
            program.style.display = 'none';
        }
    });
}

function showContent(sectionId) {
            // Cache toutes les sections de contenu
            var sections = document.querySelectorAll('.program');
            sections.forEach(function(section) {
                section.style.display = 'none';
            });

            // Affiche la section sélectionnée
            var selectedSection = document.getElementById(sectionId);
            if (selectedSection) {
                selectedSection.style.display = 'block';
            }
        }

        // Fonction pour ajouter un cours au panier
        function addToCart(titre, prix, professeur) {
            // Créer un formulaire caché et le soumettre
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'add_to_cart.php';
            
            const titreInput = document.createElement('input');
            titreInput.type = 'hidden';
            titreInput.name = 'titre';
            titreInput.value = titre;
            
            const prixInput = document.createElement('input');
            prixInput.type = 'hidden';
            prixInput.name = 'prix';
            prixInput.value = prix;
            
            const professeurInput = document.createElement('input');
            professeurInput.type = 'hidden';
            professeurInput.name = 'professeur';
            professeurInput.value = professeur;
            
            form.appendChild(titreInput);
            form.appendChild(prixInput);
            form.appendChild(professeurInput);
            
            document.body.appendChild(form);
            form.submit();
        }

    </script>
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.3/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
</body>
</html>
