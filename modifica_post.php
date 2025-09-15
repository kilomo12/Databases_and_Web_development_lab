<?php
include 'connessione.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idpost = $_POST['idpost'];
    $idblog = $_POST['idblog'];
    $titolopost = $_POST['titolopost'];
    $contenuto = $_POST['contenuto'];
    $datadimodifica = date('Y-m-d');
    $percorsoimg = '';

    
    if (isset($_FILES["immaginePost"]) && $_FILES["immaginePost"]["error"] == 0) {
        $target_dir = "post/"; 
        $target_file = $target_dir . basename($_FILES["immaginePost"]["name"]);

        // Controlla se il file è un'immagine
        $check = getimagesize($_FILES["immaginePost"]["tmp_name"]);
        if ($check !== false) {
            // Sposta l'immagine nella cartella di destinazione
            if (move_uploaded_file($_FILES["immaginePost"]["tmp_name"], $target_file)) {
                $percorsoimg = $target_file;
            } else {
                echo json_encode(array('success' => false, 'message' => "Spiacenti, si è verificato un errore durante il caricamento del file."));
                exit;
            }
        } else {
            echo json_encode(array('success' => false, 'message' => "Il file non è un'immagine."));
            exit;
        }
    }

    // Costruisco la query in base alla presenza o meno dell'immagine
    if (!empty($percorsoimg)) {
        $query = "UPDATE post SET titolopost = ?, contenuto = ?, datadimodifica = ?, percorsoimg = ? WHERE idpost = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('ssssi', $titolopost, $contenuto, $datadimodifica, $percorsoimg, $idpost);
    } else {
        $query = "UPDATE post SET titolopost = ?, contenuto = ?, datadimodifica = ? WHERE idpost = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('sssi', $titolopost, $contenuto, $datadimodifica, $idpost);
    }

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Post aggiornato con successo.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Errore durante l\'aggiornamento del post.']);
    }
}
?>
