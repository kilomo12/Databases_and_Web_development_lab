<?php
session_start();
include('connessione.php');

header('Content-Type: application/json');

if (isset($_SESSION['idutente'], $_POST['idblog'])) {
    $idutente = $_SESSION['idutente'];
    $idblog = $_POST['idblog'];

    // Verifica se l'id del blog è un numero intero valido
    if (!is_numeric($idblog)) {
        echo json_encode(['success' => false, 'message' => 'ID blog non valido.']);
        exit;
    }

    // Query per ottenere l'id del co-autore
    $coauthorQuery = "SELECT idutentecoautore FROM blog WHERE idblog = $idblog";
    $result = $conn->query($coauthorQuery);
    if ($result) {
        $row = $result->fetch_assoc();
        $idutentecoautore = $row['idutentecoautore'];

        // Costruzione della query di aggiornamento in base alla presenza di idutentecoautore
        if ($idutentecoautore !== null) {
            $sql = "UPDATE blog SET pubblicato = 1 WHERE idblog = $idblog AND (idutente = $idutente OR idutentecoautore = $idutentecoautore)";
        } else {
            $sql = "UPDATE blog SET pubblicato = 1 WHERE idblog = $idblog AND idutente = $idutente";
        }

        if ($conn->query($sql) === TRUE) {
            echo json_encode(['success' => true, 'message' => 'Blog pubblicato con successo.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Errore durante l\'esecuzione della query di pubblicazione del blog: ' . $conn->error]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Errore nella query per ottenere l\'id del co-autore: ' . $conn->error]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Parametri mancanti o non validi.']);
}

$conn->close();
?>
