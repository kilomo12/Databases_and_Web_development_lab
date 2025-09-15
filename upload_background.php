<?php
session_start();

include 'connessione.php';

$idutente = $_SESSION['idutente'];

if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "Connessione fallita: " . $conn->connect_error]));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $target_dir = "background/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    // Informazioni sul file caricato
    $file = $_FILES['background_image'];
    $target_file = $target_dir . basename($file['name']);
    $uploadOk = true;
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

    // Controllo se il file è un'immagine reale o un falso
    $check = getimagesize($file['tmp_name']);
    if ($check === false) {
        echo json_encode(["status" => "error", "message" => "Il file non è un'immagine."]);
        $uploadOk = false;
    }

    // Controllo delle dimensioni del file (max 5MB)
    if ($file['size'] > 5000000) {
        echo json_encode(["status" => "error", "message" => "Il file è troppo grande."]);
        $uploadOk = false;
    }

    // Permetti solo certi formati di file
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($imageFileType, $allowed_types)) {
        echo json_encode(["status" => "error", "message" => "Solo file JPG, JPEG, PNG e GIF sono permessi."]);
        $uploadOk = false;
    }

    // Verifica se $uploadOk è false a causa di un errore
    if (!$uploadOk) {
        echo json_encode(["status" => "error", "message" => "Il file non è stato caricato."]);
    } else {
        // Prova a caricare il file
        if (move_uploaded_file($file['tmp_name'], $target_file)) {
            // Dettagli del file
            $datacreazione = date("Y-m-d");

            // Controlla se l'utente ha già un'immagine
            $sql_check = "SELECT COUNT(*) as count FROM temi WHERE idutente = '$idutente'";
            $result = $conn->query($sql_check);
            $row = $result->fetch_assoc();
            $image_count = $row['count'];

            if ($image_count > 0) {
                // Aggiorna il record esistente
                $sql_update = "UPDATE temi SET datacreazione = '$datacreazione', percorsoimg = '$target_file' WHERE idutente = '$idutente'";
                if ($conn->query($sql_update) === TRUE) {
                    echo json_encode(["status" => "success", "message" => "Il file " . basename($file['name']) . " è stato aggiornato con successo."]);
                } else {
                    echo json_encode(["status" => "error", "message" => "Errore: " . $sql_update . "<br>" . $conn->error]);
                }
            } else {
                // Inserisci un nuovo record
                $sql_insert = "INSERT INTO temi (datacreazione, idutente, percorsoimg) VALUES ('$datacreazione', '$idutente', '$target_file')";
                if ($conn->query($sql_insert) === TRUE) {
                    echo json_encode(["status" => "success", "message" => "Il file " . basename($file['name']) . " è stato caricato e registrato con successo."]);
                } else {
                    echo json_encode(["status" => "error", "message" => "Errore: " . $sql_insert . "<br>" . $conn->error]);
                }
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Si è verificato un errore durante il caricamento del file."]);
        }
    }
}

// Chiudi la connessione
$conn->close();
?>
