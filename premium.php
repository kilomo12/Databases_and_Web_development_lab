<?php
session_start();
include 'connessione.php'; 

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['idutente'])) {
        die(json_encode(["success" => false, "message" => "Utente non autenticato."]));
    }

    $idutente = $_SESSION['idutente'];
    $creditCard = $_POST['credit-card']; 
    $expirationDate = $_POST['expiration-date'];
    $cvv = $_POST['cvv'];

    $secretKey = 'your_secret_key';
    $iv = '1234567890123456';

    $encryptedCard = openssl_encrypt($creditCard, 'aes-256-cbc', $secretKey, 0, $iv);
    $encryptedCvv = openssl_encrypt($cvv, 'aes-256-cbc', $secretKey, 0, $iv);

    if ($conn->connect_error) {
        die(json_encode(["success" => false, "message" => "Connessione fallita: " . $conn->connect_error]));
    }

    $stmt = $conn->prepare("INSERT INTO carte (user_id, numero_carta, data_scadenza, cvv) VALUES (?, ?, ?, ?)");
    if (!$stmt) {
        die(json_encode(["success" => false, "message" => "Errore durante la preparazione dell'inserimento della carta: " . $conn->error]));
    }
    $stmt->bind_param("isss", $idutente, $encryptedCard, $expirationDate, $encryptedCvv);
    if (!$stmt->execute()) {
        $stmt->close();
        die(json_encode(["success" => false, "message" => "Errore durante l'inserimento dei dati della carta: " . $stmt->error]));
    }
    $stmt->close();

    $update_user_query = "UPDATE utente SET verificato = 1, data_registrazione_premium = NOW() WHERE idutente = $idutente";
    if (!$conn->query($update_user_query)) {
        die(json_encode(["success" => false, "message" => "Errore durante l'aggiornamento dell'utente: " . $conn->error]));
    }

    $tipo = "Premium";
    $datascadenza = date('Y-m-d', strtotime('+1 year'));

    $insert_membership_query = "INSERT INTO appartenenza (idutente, tipo, datascadenza) VALUES ($idutente, '$tipo', '$datascadenza')";
    if (!$conn->query($insert_membership_query)) {
        die(json_encode(["success" => false, "message" => "Errore durante l'inserimento dei dati di appartenenza: " . $conn->error]));
    }

    echo json_encode(["success" => true, "message" => "Registrazione premium completata con successo!"]);

    $conn->close();
} else {
    echo json_encode(["success" => false, "message" => "Richiesta non valida."]);
}
?>
