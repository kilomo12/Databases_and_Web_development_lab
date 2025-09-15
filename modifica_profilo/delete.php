<?php
session_start();

include 'connessione.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $username = $_SESSION['username'];
    $idutente = $_SESSION['idutente'];
    $email = $_SESSION['email'];
    
    $query_delete_account = "DELETE FROM utente WHERE nome = '$username' AND idutente = $idutente AND email = '$email'";
    
    if ($conn->query($query_delete_account) === TRUE) {
        session_destroy();
        // Reindirizza alla pagina precedente
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit;
    } else {
        echo "Errore durante la cancellazione dell'account: " . $conn->error;
    }

    $conn->close();
} else {
    echo "Accesso non autorizzato";
    exit;
}
?>
