<?php
session_start();
include('connessione.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idcommento'])) {
    $idcommento = intval($_POST['idcommento']);
    $idutente = $_SESSION['idutente'];

    // Recupero l'idutente dello scrittore
    $query = "SELECT idutente FROM commento WHERE idcommento = $idcommento";
    $result2 = $conn->query($query);

    if ($result2->num_rows > 0) {
        $row = $result2->fetch_assoc();
        $scrittore = intval($row['idutente']); // Converto l'ID in intero

        if ($scrittore === $idutente) {
            // L'utente è autorizzato a eliminare il commento
            $sql_delete = "DELETE FROM commento WHERE idcommento = $idcommento AND idutente = $scrittore";
            if ($conn->query($sql_delete) === TRUE) {
                echo json_encode(array('success' => true));
            } else {
                echo json_encode(array('success' => false, 'message' => 'Errore durante l\'eliminazione del commento: ' . $conn->error));
            }
        } else {
            echo json_encode(array('success' => false, 'message' => 'Non sei autorizzato a eliminare questo commento.'));
        }
    } else {
        echo json_encode(array('success' => false, 'message' => 'Commento non trovato.'));
    }

    // Chiudo il risultato
    $result2->close();

    // Chiudo la connessione al database
    $conn->close();
} else {
    echo json_encode(array('success' => false, 'message' => 'Dati del commento non validi.'));
}
?>
