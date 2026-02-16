<?php
session_start();
ini_set('max_execution_time', 300);

// Start output buffering
ob_start();

// Déconnexion explicite
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header('Location: admin-login.php');
    exit();
}

// Si déjà connecté en admin, aller directement au dashboard
if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') {
    header('Location: admin-dashboard.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = isset($_POST['username']) ? $_POST['username'] : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($username === 'admin' && $password === 'password123') {
        $_SESSION['user_id'] = 0;
        $_SESSION['user_name'] = 'Administrateur';
        $_SESSION['user_email'] = 'admin@local';
        $_SESSION['user_type'] = 'admin';
        header('Location: admin-dashboard.php');
        exit();
    } else {
        echo '<script>alert("Nom d\'utilisateur ou mot de passe incorrect");</script>';
    }
}

// Flush the output buffer
ob_end_flush();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Admin</title>
    <link rel="stylesheet" href="path/to/your/css/style.css">
    <style>
        :root {
            --background-color: #f0f0f0;
            --text-color: #333;
            --input-background: #fff;
            --input-border: #ccc;
            --login-button-background: #007bff;
            --login-button-hover: #0056b3;
            --dark-mode-button-background: #444;
            --dark-mode-button-hover: #666;
        }

        [data-theme="dark"] {
            --background-color: #333;
            --text-color: #f0f0f0;
            --input-background: #555;
            --input-border: #777;
            --login-button-background: #1a73e8;
            --login-button-hover: #004ba0;
            --dark-mode-button-background: #999;
            --dark-mode-button-hover: #bbb;
        }

        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: var(--background-color);
            color: var(--text-color);
            transition: background-color 0.3s, color 0.3s;
        }
        .dark-mode-toggle {
            position: absolute;
            top: 20px;
            right: 20px;
        }
        .dark-mode-toggle button {
            padding: 8px 16px;
            background: var(--dark-mode-button-background);
            border: none;
            color: white;
            cursor: pointer;
            border-radius: 20px;
            font-size: 14px;
            transition: background 0.3s, box-shadow 0.3s;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .dark-mode-toggle button:hover {
            background: var(--dark-mode-button-hover);
            box-shadow: 0 6px 10px rgba(0, 0, 0, 0.15);
        }
        .login-container {
            width: 300px;
            padding: 20px;
            background-color: var(--input-background);
            border-radius: 12px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        .login-container h2 {
            text-align: center;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input[type="text"],
        .form-group input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--input-border);
            border-radius: 5px;
            box-sizing: border-box;
            font-size: 16px;
            background-color: var(--input-background);
            color: var(--text-color);
        }
        .form-group button {
            width: 100%;
            padding: 12px;
            background: var(--login-button-background);
            border: none;
            color: white;
            cursor: pointer;
            border-radius: 8px;
            font-size: 16px;
            transition: background 0.3s, box-shadow 0.3s;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .form-group button:hover {
            background: var(--login-button-hover);
            box-shadow: 0 6px 10px rgba(0, 0, 0, 0.15);
        }
        .conx {
            background-color: #007bff; /* Blue color matching your project */
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.3s ease;
        }

        .conx:hover {
            background-color: #0056b3; /* Darker blue for hover effect */
            transform: scale(1.05); /* Slightly enlarges the button on hover */
        }

        .conx:active {
            background-color: #004085; /* Even darker blue for active effect */
            transform: scale(1); /* Removes the scale effect when button is clicked */
        }

        .conx:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.5); /* Blue outline for accessibility */
        }

    </style>
</head>
<body>
    <div class="dark-mode-toggle">
        <button id="toggle-dark-mode">Activer le mode sombre</button>
    </div>
    <div class="login-container">
        <h2>Connexion Admin</h2>
        <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post">
            <div class="form-group">
                <label for="username">Nom d'utilisateur</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button class="conx" type="submit" name="submit">Se connecter</button>
        </form>
    </div>

    <script>
        const toggleDarkModeBtn = document.getElementById('toggle-dark-mode');
        const currentTheme = localStorage.getItem('theme') || 'light';

        if (currentTheme === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
            toggleDarkModeBtn.textContent = 'Désactiver le mode sombre';
        }

        toggleDarkModeBtn.addEventListener('click', () => {
            const theme = document.documentElement.getAttribute('data-theme');
            if (theme === 'dark') {
                document.documentElement.setAttribute('data-theme', 'light');
                localStorage.setItem('theme', 'light');
                toggleDarkModeBtn.textContent = 'Activer le mode sombre';
            } else {
                document.documentElement.setAttribute('data-theme', 'dark');
                localStorage.setItem('theme', 'dark');
                toggleDarkModeBtn.textContent = 'Désactiver le mode sombre';
            }
        });
    </script>
</body>
</html>

