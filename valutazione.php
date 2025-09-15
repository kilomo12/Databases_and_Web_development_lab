<?php
include('connessione.php');
session_start();

if ($conn->connect_error) {
    die("Connessione fallita: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $valutazione = intval($_POST['valutazione']);
    $idblog = intval($_POST['idblog']);
    $idutente = intval($_SESSION['idutente']);

    // Controlla se l'utente ha già votato questo blog
    $sql_check = "SELECT * FROM votazione WHERE idutente = $idutente AND idblog = $idblog";
    $result = $conn->query($sql_check);

    if ($result->num_rows > 0) {
        // Aggiorna il voto esistente
        $sql_update = "UPDATE votazione SET voto = $valutazione WHERE idutente = $idutente AND idblog = $idblog";
        if ($conn->query($sql_update) === TRUE) {
            echo "La tua valutazione è stata aggiornata!";
        } else {
            echo "Errore nell'aggiornamento della valutazione: " . $conn->error;
        }
    } else {
        // Inserisci una nuova valutazione
        $sql_insert = "INSERT INTO votazione (idutente, idblog, voto) VALUES ($idutente, $idblog, $valutazione)";
        if ($conn->query($sql_insert) === TRUE) {
            echo "Grazie per la tua valutazione!";
        } else {
            echo "Errore nell'inserimento della valutazione: " . $conn->error;
        }
    }
}

$conn->close();
?>
