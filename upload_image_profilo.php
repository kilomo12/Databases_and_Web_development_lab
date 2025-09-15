<?php
session_start();
include ('connessione.php'); // Connessione al database

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $tempFile = $_FILES['profile_image']['tmp_name'];
        $targetPath = 'imagini_profilo/';
        $targetFile = $targetPath . basename($_FILES['profile_image']['name']);

        if (move_uploaded_file($tempFile, $targetFile)) {
            // Controllo se il file è un'immagine
            $image_info = getimagesize($targetFile);
            if ($image_info !== false) {
                // È un'immagine
                $idutente = $_SESSION['idutente'];
                $updateQuery = "UPDATE utente SET percorso_img_profilo = '$targetFile' WHERE idutente = $idutente";
                if (mysqli_query($conn, $updateQuery)) {
                    $_SESSION['profile_image'] = $targetFile;
                    echo json_encode(['status' => 'success', 'message' => 'Immagine caricata con successo']);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Errore durante l\'aggiornamento dell\'immagine nel database.']);
                }
            } else {
                // Non è un'immagine
                unlink($targetFile); // Rimuovo il file non valido
                echo json_encode(['status' => 'error', 'message' => 'Il file caricato non è un\'immagine valida.']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Errore durante il caricamento dell\'immagine.']);
        }
        
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Si è verificato un errore durante il caricamento dell\'immagine.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Richiesta non valida.']);
}
?>
