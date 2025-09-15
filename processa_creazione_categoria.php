<?php
include("connessione.php");

if ($conn->connect_error) {
    die(json_encode(array('success' => false, 'message' => "Connessione fallita: " . $conn->connect_error)));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nomecategoria = $_POST['nomecategoria'];
    $descrizione = $_POST['descrizione'];
    $idcategoriapadre = $_POST['idcategoriapadre'] === "null" ? null : intval($_POST['idcategoriapadre']);

    // Controlla se il nome della categoria esiste già
    $control_exist_categoria = "SELECT COUNT(*) as count FROM categoria WHERE nomecategoria = ?";
    $stato = $conn->prepare($control_exist_categoria);
    if ($stato) {
        $stato->bind_param("s", $nomecategoria);
        $stato->execute();
        $stato->bind_result($count);
        $stato->fetch();
        $stato->close();

        if ($count > 0) {
            echo json_encode(array('success' => false, 'message' => "Categoria già presente."));
            exit;
        }
    } else {
        // Preparazione dello statement fallita
        echo json_encode(array('success' => false, 'message' => "Errore durante la preparazione della query di controllo: " . $conn->error));
        exit;
    }

    // Se la categoria non esiste già, procedi con l'inserimento
    $sql = "INSERT INTO categoria (nomecategoria, descrizione, idcategoriapadre) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("ssi", $nomecategoria, $descrizione, $idcategoriapadre);
        if ($stmt->execute()) {
            // Esecuzione riuscita
            echo json_encode(array('success' => true, 'message' => "Categoria inserita con successo."));
        } else {
            // Esecuzione fallita
            echo json_encode(array('success' => false, 'message' => "Errore durante l'inserimento della categoria: " . $stmt->error));
        }
        $stmt->close();
    } else {
        // Preparazione dello statement fallita
        echo json_encode(array('success' => false, 'message' => "Errore durante la preparazione della query: " . $conn->error));
    }
}

$conn->close();
?>
