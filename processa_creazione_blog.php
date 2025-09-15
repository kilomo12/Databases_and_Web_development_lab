<?php
session_start();
include("connessione.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $titoloblog = $_POST['titolo'];
    $idcategoria = $_POST['categoria'];
    $coautore = isset($_POST['search-box']) ? $_POST['search-box'] : NULL;

    if ($idcategoria === "null") {
        echo json_encode(array('success' => false, 'message' => 'Devi scegliere una categoria.'));
        exit;
    }

    $idutente = $_SESSION['idutente'];
    $email = $_SESSION['email'];
    $username = $_SESSION['username'];
    $_SESSION['idcategoria'] = $idcategoria;
    $_SESSION['titoloblog'] = $titoloblog;

    // Controlla se l'utente è premium o standard
    $sql_tipo_utente = "SELECT tipo, datascadenza FROM appartenenza WHERE idutente = ?";
    $stmt_tipo_utente = $conn->prepare($sql_tipo_utente);
    $stmt_tipo_utente->bind_param("i", $idutente);
    $stmt_tipo_utente->execute();
    $result_tipo_utente = $stmt_tipo_utente->get_result();
    
    if ($result_tipo_utente) {
        if ($result_tipo_utente->num_rows > 0) {
            $row_tipo_utente = $result_tipo_utente->fetch_assoc();
            if ($row_tipo_utente['tipo'] === 'Premium' && $row_tipo_utente['datascadenza'] >= date('Y-m-d')) {
                $tipo_utente = 'Premium';
            } else {
                $query = "UPDATE appartenenza SET tipo = 'Standard', datascadenza = NULL WHERE idutente = ?";
                $stmt_update = $conn->prepare($query);
                $stmt_update->bind_param("i", $idutente);
                if ($stmt_update->execute()) {
                    $tipo_utente = 'Standard';
                    echo json_encode(array('success' => true, 'message' => "Tipo utente aggiornato a Standard."));
                } else {
                    echo json_encode(array('success' => false, 'message' => "Errore durante l'aggiornamento del tipo utente: " . $stmt_update->error));
                }
            }
        } else {
            $tipo_utente = 'Standard';
        }
        $stmt_tipo_utente->close();
    } else {
        echo json_encode(array('success' => false, 'message' => 'Errore nella query per ottenere il tipo di utente.'));
        exit;
    }

    $limite_blog = ($tipo_utente == 'Premium') ? PHP_INT_MAX : 3;
    $sql_num_blog = "SELECT COUNT(*) AS num_blog FROM blog WHERE idutente = ?";
    $stmt_num_blog = $conn->prepare($sql_num_blog);
    $stmt_num_blog->bind_param("i", $idutente);
    $stmt_num_blog->execute();
    $result_num_blog = $stmt_num_blog->get_result();
    
    if ($result_num_blog) {
        $num_blog = $result_num_blog->fetch_assoc()['num_blog'];
        if ($num_blog >= $limite_blog) {
            echo json_encode(array('success' => false, 'message' => 'Hai raggiunto il limite massimo di blog che puoi creare. Diventa Premium per creare ulteriori blog.'));
            exit;
        }
    } else {
        echo json_encode(array('success' => false, 'message' => 'Errore nella query per contare il numero di blog.'));
        exit;
    }

    // Inizializzazione del percorso immagine di default
    $percorsoimg = "uploads/blog.jpg";
    
    // Controllo se è stata caricata un'immagine
    if (isset($_FILES["immagine"]) && $_FILES["immagine"]["error"] == 0) {
        $target_dir = "uploads/";
        $target_file = $target_dir . basename($_FILES["immagine"]["name"]);
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Controlla se il file è un'immagine
        $check = getimagesize($_FILES["immagine"]["tmp_name"]);
        if ($check === false) {
            echo json_encode(array('success' => false, 'message' => "Il file non è un'immagine."));
            exit;
        }

        // Limita il tipo di file e le dimensioni
        $allowed_types = array("jpg", "jpeg", "png", "gif");
        if (!in_array($imageFileType, $allowed_types)) {
            echo json_encode(array('success' => false, 'message' => "Tipo di file non supportato. Usa JPG, JPEG, PNG o GIF."));
            exit;
        }

        if ($_FILES["immagine"]["size"] > 30000000) { 
            echo json_encode(array('success' => false, 'message' => "Il file è troppo grande."));
            exit;
        }

        // Sposta l'immagine nella cartella di destinazione
        if (move_uploaded_file($_FILES["immagine"]["tmp_name"], $target_file)) {
            $percorsoimg = $target_file;
        } else {
            echo json_encode(array('success' => false, 'message' => "Spiacenti, si è verificato un errore durante il caricamento del file."));
            exit;
        }
    }

    // Data corrente
    $datacreazione = date('Y-m-d');

    // Ottieni l'ID del co-autore dal nome
    $idutentecoautore = NULL;
    if (!empty($coautore)) {
        $stmt = $conn->prepare("SELECT idutente FROM utente WHERE nome = ?");
        $stmt->bind_param("s", $coautore);
        $stmt->execute();
        $stmt->bind_result($idutentecoautore);
        $stmt->fetch();
        $stmt->close();

        if ($idutentecoautore === NULL) {
            echo json_encode(array('success' => false, 'message' => "Errore: Il co-autore specificato non esiste."));
            exit;
        }
    }

    // Query per l'inserimento del blog nel database
    $sql = "INSERT INTO blog (titoloblog, datacreazione, idcategoria, idutente, idutentecoautore, percorsoimg) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("ssiiis", $titoloblog, $datacreazione, $idcategoria, $idutente, $idutentecoautore, $percorsoimg);
        if ($stmt->execute()) {
            echo json_encode(array('success' => true, 'message' => "Blog creato con successo!"));
        } else {
            echo json_encode(array('success' => false, 'message' => "Errore durante la creazione del blog: " . $stmt->error));
        }
        $stmt->close();
    } else {
        echo json_encode(array('success' => false, 'message' => "Errore nella preparazione della query: " . $conn->error));
    }

    $conn->close();
} else {
    echo json_encode(array('success' => false, 'message' => "Richiesta non valida."));
}
?>
