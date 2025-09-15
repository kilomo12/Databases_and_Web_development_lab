<?php
session_start();
include("connessione.php");

if(isset($_SESSION['idutente'])){
    $idutente = $_SESSION['idutente'];
    
    
    $check_query = "SELECT pubblico FROM temi WHERE idutente = $idutente";
    $result = $conn->query($check_query);
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $pubblico = $row['pubblico'];
        
        if ($pubblico == 1) {
            
            $query = "UPDATE temi SET pubblico = 0 WHERE idutente = $idutente";
            if ($conn->query($query) === TRUE) {
                echo "Background cancellato con successo.";
            } else {
                echo "Errore durante la cancellazione del background: " . $conn->error;
            }
        } else {
            
            $query = "UPDATE temi SET pubblico = 1 WHERE idutente = $idutente";
            if ($conn->query($query) === TRUE) {
                echo "Background pubblicato con successo.";
            } else {
                echo "Errore durante la pubblicazione del background: " . $conn->error;
            }
        }
    } else {
        echo "Nessun record trovato per l'utente.";
    }
} else {
    echo "Utente non autenticato.";
}

$conn->close();
?>
