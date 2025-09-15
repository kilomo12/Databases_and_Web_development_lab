<?php
session_start();
header('Content-Type: application/json');
include 'connessione.php';

$response = array('success' => false, 'message' => '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idpost = intval($_POST['idpost']); 

    // Query per selezionare i dati del post
    $sql = "SELECT p.idblog, b.idutente AS creatore_blog, p.idutente AS creatore_post
            FROM post p
            LEFT JOIN blog b ON p.idblog = b.idblog
            WHERE p.idpost = $idpost";

    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $post = $result->fetch_assoc();

        // Verifica dei permessi per cancellare il post
        
        if ($post['creatore_blog'] == $_SESSION['idutente'] || $_SESSION['idutente'] == $post['creatore_post']) {
            // Query per cancellare il post
            $sql_delete = "DELETE FROM post WHERE idpost = $idpost";
            if ($conn->query($sql_delete) === TRUE) {
                $response['success'] = true;
                $response['message'] = 'Post cancellato con successo.';
            } else {
                $response['message'] = 'Errore durante la cancellazione del post: ' . $conn->error;
            }
        } else {
            $response['message'] = 'Non hai i permessi per cancellare questo post.';
        }
    } else {
        $response['message'] = 'Post non trovato.';
    }
} else {
    $response['message'] = 'Richiesta non valida.';
}

$conn->close();
echo json_encode($response);
?>
