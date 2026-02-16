<?php
include('config.php');

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $id = isset($_POST['id']) ? $_POST['id'] : null;
    $nom = isset($_POST['nom']) ? $_POST['nom'] : '';
    $email = isset($_POST['email']) ? $_POST['email'] : '';
    $phone = isset($_POST['phone']) ? $_POST['phone'] : null;
    $subject = isset($_POST['subject']) ? $_POST['subject'] : '';
    $type = isset($_POST['type']) ? $_POST['type'] : '';
    $newsletter = isset($_POST['newsletter']) ? 1 : 0;
    $message = isset($_POST['message']) ? $_POST['message'] : '';

    if (!empty($id)) {
        $sql = "UPDATE `inscription` SET `nom`=?, `email`=?, `phone`=?, `subject`=?, `type`=?, `newsletter`=?, `message`=? WHERE `id`=?";
        
        $stmt = $conx->prepare($sql);
        $stmt->execute([$nom, $email, $phone, $subject, $type, $newsletter, $message, $id]);

        header('Location: admin-dashboard.php');
        exit(); 
    } else {
        echo "ID de l'utilisateur non spécifié.";
    }
}

$id = isset($_GET['id']) ? $_GET['id'] : null;

if (!empty($id)) {
    $sql = $conx->prepare("SELECT * FROM `inscription` WHERE `id`= ?");
    $sql->execute([$id]);
    $user = $sql->fetch(PDO::FETCH_ASSOC); 
} else {
    echo "ID de l'utilisateur non spécifié.";
    exit(); 
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier un utilisateur</title>
    <style>
        body {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin: 0;
            padding: 20px;
        }
        form {
            width: 300px;
            padding: 20px;
            background-color: #f3f3f3;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        div {
            margin-bottom: 10px;
        }
        label {
            display: block;
            margin-bottom: 5px;
        }
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }
    </style>
</head>
<body>
    <h2>Modifier un utilisateur</h2>

    <form action="" method="post">
        <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
        <div>
            <label for="name">Nom :</label>
            <input type="text" name="nom" id="name" value="<?php echo htmlspecialchars($user['nom']); ?>">
        </div>

        <div>
            <label for="email">Email :</label>
            <input type="text" name="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>">
        </div>

        <div>
            <label for="phone">Téléphone :</label>
            <input type="text" name="phone" id="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
        </div>

        <div>
            <label for="subject">Sujet :</label>
            <input type="text" name="subject" id="subject" value="<?php echo htmlspecialchars($user['subject']); ?>">
        </div>

        <div>
            <label for="type">Type :</label>
            <input type="text" name="type" id="type" value="<?php echo htmlspecialchars($user['type']); ?>">
        </div>

        <div>
            <label>
                <input type="checkbox" name="newsletter" id="newsletter" <?php echo $user['newsletter'] ? 'checked' : ''; ?>>
                Newsletter
            </label>
        </div>

        <div>
            <label for="message">Message :</label>
            <textarea name="message" id="message" rows="4"><?php echo htmlspecialchars($user['message']); ?></textarea>
        </div>

        <div>
            <input type="submit" name="modifier" value="Modifier">
        </div>
    </form>
</body>
</html>
