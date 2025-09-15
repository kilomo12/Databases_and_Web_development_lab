<?php
session_start();
include('connessione.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idpost']) && isset($_POST['contenuto'])) {
    $idpost = intval($_POST['idpost']);
    $idutente = $_SESSION['idutente'];
    $contenuto = $_POST['contenuto'];

    // Recupero il nome dell'utente
    $autore = "SELECT nome FROM utente WHERE idutente = ?";
    $stmt1 = $conn->prepare($autore);
    $stmt1->bind_param("i", $idutente);
    $stmt1->execute();
    $result1 = $stmt1->get_result();
    $utente = htmlspecialchars($result1->fetch_assoc()['nome'], ENT_QUOTES, 'UTF-8');

    $sql_comment = "INSERT INTO commento (idpost, idutente, contenuto, datacreazione) VALUES (?, ?, ?, NOW())";
    $stmt_comment = $conn->prepare($sql_comment);
    if ($stmt_comment) {
        $stmt_comment->bind_param("iis", $idpost, $idutente, $contenuto);
        if ($stmt_comment->execute()) {
            $comment_id = $stmt_comment->insert_id;
            $datacreazione = date('Y-m-d H:i:s');
            echo json_encode(array('success' => true, 'message' => 'Commento aggiunto con successo!', 'comment' => array('idcommento' => $comment_id, 'nome' => $utente, 'contenuto' => $contenuto, 'datacreazione' => $datacreazione)));
        } else {
            echo json_encode(array('success' => false, 'message' => 'Errore durante l\'aggiunta del commento: ' . $stmt_comment->error));
        }
        $stmt_comment->close();
    } else {
        echo json_encode(array('success' => false, 'message' => 'Errore nella preparazione della query: ' . $conn->error));
    }

    $conn->close();
} else {
    echo json_encode(array('success' => false, 'message' => 'Dati del commento non validi.'));
}
?>
