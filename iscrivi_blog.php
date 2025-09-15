<?php

session_start();

include 'connessione.php'; 

header('Content-Type: application/json');

$response = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idblog = $_POST['idblog'];
    $idutente = $_SESSION['idutente']; 

    $sql = "INSERT INTO iscritti (idutente, idblog) VALUES ('$idutente', '$idblog')";

    if ($conn->query($sql)) {
        $response['success'] = true;
        $response['message'] = 'Iscrizione avvenuta con successo';
    } else {
        $response['success'] = false;
        $response['message'] = 'Errore durante l\'iscrizione: ' . $conn->error;
    }

    $conn->close();
} else {
    $response['success'] = false;
    $response['message'] = 'Richiesta non valida';
}

echo json_encode($response);
?>
