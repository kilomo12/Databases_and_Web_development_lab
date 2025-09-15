<?php
session_start();
include('connessione.php');

header('Content-Type: application/json');

// Verifica che il parametro idblog sia presente nella richiesta
if (isset($_POST['idblog']) && isset($_SESSION['idutente'])) {
    $idblog = $_POST['idblog'];
    $idutente = $_SESSION['idutente'];


    // Query per la cancellazione del blog
    $sql = "DELETE FROM blog WHERE idblog = $idblog AND idutente = $idutente";

    if ($conn->query($sql) === TRUE) {
        echo json_encode(['success' => true, 'message' => 'Blog cancellato con successo.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Errore durante la cancellazione del blog: ' . $conn->error]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Parametri mancanti o non validi.']);
}

$conn->close();
?>
