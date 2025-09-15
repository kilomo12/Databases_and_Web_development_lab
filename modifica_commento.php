<?php
session_start();
include('connessione.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idcommento']) && isset($_POST['contenuto'])) {
    $idcommento = intval($_POST['idcommento']);
    $contenuto = trim($_POST['contenuto']);
    $idutente = $_SESSION['idutente'];
    $data_di_modifica = date('Y-m-d H:i:s');

    // Inizio la transazione
    $conn->begin_transaction();

    try {
        // Recupero il nome dell'utente
        $autore_query = "SELECT nome FROM utente WHERE idutente = ?";
        $stmt1 = $conn->prepare($autore_query);
        $stmt1->bind_param("i", $idutente);
        $stmt1->execute();
        $result1 = $stmt1->get_result();
        $utente_row = $result1->fetch_assoc();
        
        if ($utente_row) {
            $utente = htmlspecialchars($utente_row['nome'], ENT_QUOTES, 'UTF-8');

            // Recupero l'idutente dello scrittore
            $query = "SELECT idutente FROM commento WHERE idcommento = ?";
            $stmt2 = $conn->prepare($query);
            $stmt2->bind_param("i", $idcommento);
            $stmt2->execute();
            $result2 = $stmt2->get_result();
            $commento_row = $result2->fetch_assoc();

            if ($commento_row) {
                $scrittore = intval($commento_row['idutente']); // Converto l'ID in intero

                if ($scrittore === $idutente) {
                    // Query di aggiornamento del commento
                    $sql_update = "UPDATE commento SET contenuto = ?, datamodifica = ? WHERE idcommento = ? AND idutente = ?";
                    $stmt_update = $conn->prepare($sql_update);
                    $stmt_update->bind_param("ssii", $contenuto, $data_di_modifica, $idcommento, $scrittore);

                    if ($stmt_update->execute()) {
                        // Confermo la transazione
                        $conn->commit();
                        echo json_encode(array('success' => true, 'comment' => array('idcommento' => $idcommento, 'contenuto' => $contenuto, 'nome' => $utente)));
                    } else {
                        // Se l'esecuzione fallisce, annullo la transazione
                        $conn->rollback();
                        echo json_encode(array('success' => false, 'message' => 'Errore durante l\'aggiornamento del commento: ' . $stmt_update->error));
                    }
                    $stmt_update->close();
                } else {
                    echo json_encode(array('success' => false, 'message' => 'Non sei autorizzato a modificare questo commento.'));
                }
            } else {
                echo json_encode(array('success' => false, 'message' => 'Commento non trovato.'));
            }
        } else {
            echo json_encode(array('success' => false, 'message' => 'Utente non trovato.'));
        }

        // Chiudo gli statement
        $stmt1->close();
        $stmt2->close();
    } catch (Exception $e) {
        // In caso di eccezione, annullo la transazione
        $conn->rollback();
        echo json_encode(array('success' => false, 'message' => 'Eccezione catturata: ' . $e->getMessage()));
    } finally {
        // Chiudo la connessione al database
        $conn->close();
    }
} else {
    echo json_encode(array('success' => false, 'message' => 'Dati del commento non validi.'));
}
?>
