<?php
session_start();
include('connessione.php');

header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $old_password = trim($_POST['old_password']);
    $new_password = trim($_POST['new_password']);
    $idutente = $_SESSION['idutente'];

    if (!empty($new_password) && strlen($new_password) >= 6) {
        $passwordQuery = "SELECT password FROM utente WHERE idutente = ?";
        $stmt = $conn->prepare($passwordQuery);
        $stmt->bind_param("i", $idutente);
        $stmt->execute();
        $stmt->bind_result($hashed_password);
        $stmt->fetch();
        $stmt->close();

        if (password_verify($old_password, $hashed_password)) {
            $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $updateQuery = "UPDATE utente SET password = ? WHERE idutente = ?";
            $stmt = $conn->prepare($updateQuery);
            if ($stmt) {
                $stmt->bind_param("si", $new_hashed_password, $idutente);
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => 'Password aggiornata con successo!']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Errore durante l\'aggiornamento della password: ' . $stmt->error]);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Errore nella preparazione della query: ' . $conn->error]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'La vecchia password non è corretta.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'La nuova password deve contenere almeno 6 caratteri.']);
    }
    $stmt->close();
    $conn->close();
}
?>
