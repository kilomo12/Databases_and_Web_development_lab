<?php
session_start();
include('connessione.php');

header('Content-Type: application/json');

$response = array();

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_SESSION['idutente'])) {
    $new_email = trim($_POST['new_email']);
    $idutente = $_SESSION['idutente'];

    if (!empty($new_email) && filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        // Esegui l'aggiornamento dell'email nel database
        $updateQuery = "UPDATE utente SET email = ? WHERE idutente = ?";
        $stmt = $conn->prepare($updateQuery);
        if ($stmt) {
            $stmt->bind_param("si", $new_email, $idutente);
            if ($stmt->execute()) {
                $_SESSION['email'] = $new_email;
                $response['success'] = true;
                $response['message'] = 'Email aggiornata con successo!';
            } else {
                $response['success'] = false;
                $response['message'] = 'Errore durante l\'aggiornamento dell\'email: ' . $stmt->error;
            }
        } else {
            $response['success'] = false;
            $response['message'] = 'Errore nella preparazione della query: ' . $conn->error;
        }
        $stmt->close();
    } else {
        $response['success'] = false;
        $response['message'] = 'Inserisci un\'email valida.';
    }
    $conn->close();
} else {
    $response['success'] = false;
    $response['message'] = 'Utente non autenticato.';
}

echo json_encode($response);
?>
