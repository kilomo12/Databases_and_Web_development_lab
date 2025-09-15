<?php
session_start();
include 'connessione.php'; 

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['password'], $_POST['username']) && $_POST['username'] === $_SESSION['username']) {
    $password = $_POST['password'];
    $idutente = $_SESSION['idutente'];

    if ($conn->connect_error) {
        die(json_encode(["success" => false, "message" => "Connessione fallita: " . $conn->connect_error]));
    }

    // Verifica credenziali utente
    $stmt = $conn->prepare("SELECT password FROM utente WHERE idutente = ?");
    if (!$stmt) {
        die(json_encode(["success" => false, "message" => "Errore durante la preparazione della verifica delle credenziali: " . $conn->error]));
    }
    $stmt->bind_param("i", $idutente);
    $stmt->execute();
    $stmt->bind_result($db_password);
    $stmt->fetch();
    $stmt->close();

    // Verifica della password
    
    if (password_verify($password, $db_password)) {
        // Elimina dati dalla tabella carte

        $delete_card_query = "DELETE FROM carte WHERE user_id = $idutente";
        if (!$conn->query($delete_card_query)) {
            die(json_encode(["success" => false, "message" => "Errore durante l'eliminazione della carta: " . $conn->error]));
        }

        // Aggiorna lo stato dell'utente
        $update_user_query = "UPDATE utente SET verificato = 0, data_registrazione_premium = NULL WHERE idutente = $idutente";
        if (!$conn->query($update_user_query)) {
            die(json_encode(["success" => false, "message" => "Errore durante l'aggiornamento dell'utente: " . $conn->error]));
        }

        // Elimina dati dalla tabella appartenenza
        $delete_membership_query = "DELETE FROM appartenenza WHERE idutente = $idutente";
        if (!$conn->query($delete_membership_query)) {
            die(json_encode(["success" => false, "message" => "Errore durante l'eliminazione di appartenenza: " . $conn->error]));
        }

        echo json_encode(["success" => true, "message" => "Cancellazione premium completata con successo!"]);
    } else {
        echo json_encode(["success" => false, "message" => "Credenziali non valide."]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Richiesta non valida."]);
}
?>
