<?php
    include('config.php');

    $id = $_GET['id'];
    $sql = $conx->prepare('DELETE FROM `inscription` WHERE id = ?');
    $sql->execute([$id]);

    header('Location: admin-dashboard.php');

?>
