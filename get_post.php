<?php
include('connessione.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idpost = intval($_POST['idpost']);

    // Costruisci la query SQL con l'ID del post
    
    $sql = "SELECT idpost, idblog, titolopost, contenuto, percorsoimg FROM post WHERE idpost = $idpost";
    $result = $conn->query($sql);

    if ($result) {
        if ($result->num_rows > 0) {
            $post = $result->fetch_assoc();
            echo json_encode($post);
        } else {
            echo json_encode(['success' => false, 'message' => 'Post non trovato.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Errore nella query: ' . $conn->error]);
    }
}
?>
