<?php
session_start();

    // Resetta la sessione
session_unset();
session_destroy();

    // Reindirizza l'utente alla pagina di login
header('Location: home.php');
?>
