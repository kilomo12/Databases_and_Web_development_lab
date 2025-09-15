<?php
session_start();
include('connessione.php');

$response = array('status' => 'error', 'message' => 'An error occurred');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idpost'])) {
    $idpost = intval($_POST['idpost']);
    $idutente = $_SESSION['idutente'];

    // controllo se l'utente ha già messo un like

    $sql_check = "SELECT * FROM piace WHERE idpost = $idpost AND idutente = $idutente";
    $result_check = $conn->query($sql_check);

    if ($result_check->num_rows > 0) {

        // l'utente ha già messo un like rimuovilo 

        $sql_delete = "DELETE FROM piace WHERE idpost = $idpost AND idutente = $idutente";
        if ($conn->query($sql_delete) === TRUE) {
            $response = array('status' => 'success', 'action' => 'unliked');
        } else {
            $response['message'] = 'Errore durante la rimozione del like: ' . $conn->error;
        }
    } else {
        // l'utente non ha ancora messo un like mettilo 
        
        $sql_like = "INSERT INTO piace (idpost, idutente) VALUES ($idpost, $idutente)";
        if ($conn->query($sql_like) === TRUE) {
            $response = array('status' => 'success', 'action' => 'liked');
        } else {
            $response['message'] = 'Errore durante l\'aggiunta del like: ' . $conn->error;
        }
    }
}

echo json_encode($response);
exit();
?>
