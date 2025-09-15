<?php
session_start();
include("connessione.php");

if(isset($_SESSION['idutente'])){
    $idutente = $_SESSION['idutente'];
    
    $query = "DELETE FROM temi WHERE idutente = $idutente";
    
    if ($conn->query($query) === TRUE) {
        echo "Background eliminato con successo.";
    } else {
        echo "Errore durante l'eliminazione del background: " . $conn->error;
    }
} else {
    echo "Utente non autenticato.";
}

$conn->close();
?>
