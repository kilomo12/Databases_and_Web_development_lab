<?php

session_start();

include 'connessione.php'; 

header('Content-Type: application/json');

$response = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idblog = $_POST['idblog'];
    $idutente = $_SESSION['idutente']; 

    // Query per rimuovere l'iscrizione
    
    $sql = "DELETE FROM iscritti WHERE idutente = '$idutente' AND idblog = '$idblog'";

    if ($conn->query($sql)) {
        if ($conn->affected_rows > 0) {
            $response['success'] = true;
            $response['message'] = 'Disiscrizione avvenuta con successo';
        } else {
            $response['success'] = false;
            $response['message'] = 'Errore: Nessuna iscrizione trovata per disiscriversi';
        }
    } else {
        $response['success'] = false;
        $response['message'] = 'Errore durante la disiscrizione: ' . $conn->error;
    }

    $conn->close();
} else {
    $response['success'] = false;
    $response['message'] = 'Richiesta non valida';
}

echo json_encode($response);
?>
