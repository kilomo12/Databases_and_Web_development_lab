<?php
session_start();

include 'connessione.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $query_login = "SELECT idutente, email, password FROM utente WHERE nome=?";
    $stmt_login = $conn->prepare($query_login);

    if (!$stmt_login) {
        echo json_encode(array('success' => false, 'message' => "Errore nella preparazione della query: " . $conn->error));
        exit;
    }

    $stmt_login->bind_param("s", $username);
    $stmt_login->execute();
    $result_login = $stmt_login->get_result();

    if ($result_login->num_rows > 0) {
        $row = $result_login->fetch_assoc();
        $hashed_password_db = $row['password'];
        
        if (password_verify($password, $hashed_password_db)) {
            // salvo i dati dell'utente in sessione
            $_SESSION["username"] = $username;
            $_SESSION["email"] = $row['email'];
            $_SESSION["idutente"] = $row['idutente']; // Salva l'ID dell'utente nella sessione

            echo json_encode(array('success' => true));
            exit;
        } else {
            echo json_encode(array('success' => false, 'message' => 'Password errata. Riprova.'));
            exit;
        }
    } else {
        echo json_encode(array('success' => false, 'message' => 'Utente non trovato.'));
        exit;
    }

    $stmt_login->close();
    $conn->close();
} else {
    header('Location: home.php');
    exit;
}
?>
