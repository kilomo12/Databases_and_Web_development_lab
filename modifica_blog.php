<?php
session_start();
include 'connessione.php';

// Verifica se la richiesta è di tipo POST e se tutti i campi necessari sono stati inviati
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['idblog'], $_POST['titolo'], $_POST['categoria'], $_POST['coautore'])) {
    $idutente = $_SESSION['idutente'];
    $idblog = $_POST['idblog'];
    $titolo = trim($_POST['titolo']);
    $categoria = $_POST['categoria'];
    $coautore = trim($_POST['coautore']);
    $datamodifica = date('Y-m-d');
    $percorsoimg = '';

    // Gestione del caricamento dell'immagine se presente
    if (isset($_FILES["immagine"]) && $_FILES["immagine"]["error"] == 0) {
        $target_dir = "uploads_update/"; // Cartella in cui salvare l'immagine
        $target_file = $target_dir . basename($_FILES["immagine"]["name"]);

        // Controlla se il file è un'immagine
        $check = getimagesize($_FILES["immagine"]["tmp_name"]);
        if ($check !== false) {
            // Sposta l'immagine nella cartella di destinazione
            if (move_uploaded_file($_FILES["immagine"]["tmp_name"], $target_file)) {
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

    // Verifica se il coautore esiste nel database
    if ($coautore) {
        $queryCoautore = "SELECT idutente FROM utente WHERE nome = ?";
        $stmtCoautore = $conn->prepare($queryCoautore);
        $stmtCoautore->bind_param('s', $coautore);
        $stmtCoautore->execute();
        $resultCoautore = $stmtCoautore->get_result();

        if ($resultCoautore->num_rows > 0) {
            $coautoreData = $resultCoautore->fetch_assoc();
            $idutentecoautore = $coautoreData['idutente'];
        } else {
            echo json_encode(['success' => false, 'message' => 'Coautore non trovato.']);
            exit;
        }
    } else {
        $idutentecoautore = null;
    }

    if (!empty($percorsoimg)) {
        // Query con l'immagine aggiornata
        $query = "UPDATE blog SET titoloblog = ?, datamodifica = ?, idcategoria = ?, idutentecoautore = ?, percorsoimg = ? WHERE idblog = $idblog AND idutente = $idutente";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('ssiss', $titolo, $datamodifica, $categoria, $idutentecoautore, $percorsoimg);
    } else {
        // Query senza l'immagine aggiornata
        $query = "UPDATE blog SET titoloblog = ?, datamodifica = ?, idcategoria = ?, idutentecoautore = ? WHERE idblog = $idblog AND idutente = $idutente";
        $stmt = $conn->prepare($query);
        $stmt->bind_param('ssii', $titolo, $datamodifica, $categoria, $idutentecoautore);
    }

    // Esecuzione della query e risposta JSON
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Blog aggiornato con successo.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Errore durante l\'aggiornamento del blog.']);
    }
} else {
    // Se la richiesta non è di tipo POST o mancano dati inviati, restituisci un messaggio di errore
    echo json_encode(['success' => false, 'message' => 'Richiesta non valida o dati mancanti.']);
}
$conn->close();
?>
