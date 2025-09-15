<?php
session_start();
include('connessione.php');

header('Content-Type: application/json');

$response = array();

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_SESSION['idutente'])) {
    $new_username = trim($_POST['new_username']);
    $idutente = $_SESSION['idutente'];

    if (!empty($new_username) && strlen($new_username) >= 5) {
        // Controlla se il nuovo username esiste già
        $checkQuery = "SELECT COUNT(*) FROM utente WHERE nome = ?";
        $stmt = $conn->prepare($checkQuery);
        if ($stmt) {
            $stmt->bind_param("s", $new_username);
            $stmt->execute();
            $stmt->bind_result($count);
            $stmt->fetch();
            $stmt->close();

            if ($count > 0) {
                $response['success'] = false;
                $response['message'] = 'Il nuovo username è già in uso. Scegli un username diverso.';
            } else {
                // Se il nuovo username non esiste già, procedi con l'aggiornamento
                $updateQuery = "UPDATE utente SET nome = ? WHERE idutente = ?";
                $stmt = $conn->prepare($updateQuery);
                if ($stmt) {
                    $stmt->bind_param("si", $new_username, $idutente);
                    if ($stmt->execute()) {
                        $_SESSION['username'] = $new_username;
                        $response['success'] = true;
                        $response['message'] = 'Username aggiornato con successo.';
                    } else {
                        $response['success'] = false;
                        $response['message'] = 'Si è verificato un errore durante l\'aggiornamento dello username: ' . $stmt->error;
                    }
                } else {
                    $response['success'] = false;
                    $response['message'] = 'Si è verificato un errore nella preparazione della query: ' . $conn->error;
                }
                $stmt->close();
            }
        } else {
            $response['success'] = false;
            $response['message'] = 'Si è verificato un errore nella preparazione della query di controllo: ' . $conn->error;
        }
    } else {
        $response['success'] = false;
        $response['message'] = 'Il nuovo username non può essere vuoto e deve essere lungo almeno 5 caratteri.';
    }

    $conn->close();
} else {
    $response['success'] = false;
    $response['message'] = 'Utente non autenticato.';
}

echo json_encode($response);
?>
