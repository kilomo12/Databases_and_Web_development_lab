<?php
session_start();

include 'connessione.php'; // Include il file di connessione al database

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Prendi i dati inviati dalla form e applica la funzione trim()
    $pseudo = trim($_POST['username']);
    $email = trim($_POST['email']);
    $cellulare = trim($_POST['cellulare']); // Aggiungi la variabile per il cellulare
    $password = trim($_POST['password']);

    // Hash della password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Verifica se l'utente esiste già nel database
    $query1 = "SELECT * FROM utente WHERE nome=?";
    $query2 = "SELECT * FROM utente WHERE email=?";
    $query3 = "SELECT * FROM utente WHERE cellulare=?"; 

    // Prepared statement per la query1
    $stmt1 = $conn->prepare($query1);
    $stmt1->bind_param("s", $pseudo);
    $stmt1->execute();
    $result1 = $stmt1->get_result();

    // Prepared statement per la query2
    $stmt2 = $conn->prepare($query2);
    $stmt2->bind_param("s", $email);
    $stmt2->execute();
    $result2 = $stmt2->get_result();

    // Prepared statement per la query3
    $stmt3 = $conn->prepare($query3);
    $stmt3->bind_param("s", $cellulare);
    $stmt3->execute();
    $result3 = $stmt3->get_result();

    if ($result1->num_rows > 0) {
        echo json_encode(array('success' => false, 'message' => 'Username già in uso.'));
    } elseif ($result2->num_rows > 0) {
        echo json_encode(array('success' => false, 'message' => 'Email già in uso.'));
    } elseif ($result3->num_rows > 0) { // Aggiungi la verifica per il cellulare
        echo json_encode(array('success' => false, 'message' => 'Numero di cellulare già in uso.'));
    } else {
        // Query per inserire i dati nel database
        $insert_query = "INSERT INTO utente (nome, email, cellulare, password) VALUES (?, ?, ?, ?)";
        $stmt_insert = $conn->prepare($insert_query);
        $stmt_insert->bind_param("ssss", $pseudo, $email, $cellulare, $hashed_password); // Aggiungi il cellulare

        if ($stmt_insert->execute()) {
            // Ottieni l'id dell'utente appena registrato
            $id_query = "SELECT idutente FROM utente WHERE email=?";
            $stmt_id = $conn->prepare($id_query);
            $stmt_id->bind_param("s", $email);
            $stmt_id->execute();
            $result_id = $stmt_id->get_result();
            $row = $result_id->fetch_assoc();
            $idutente = $row['idutente'];

            // Salvataggio delle informazioni dell'utente nella sessione
            $_SESSION["username"] = $pseudo;
            $_SESSION["email"] = $email;
            $_SESSION["idutente"] = $idutente;

            echo json_encode(array('success' => true));
        } else {
            echo json_encode(array('success' => false, 'message' => 'Errore durante la registrazione: ' . $conn->error));
        }
    }

    // Chiudi la connessione al database
    $conn->close();
} else {
    // Se l'utente prova ad accedere direttamente a registrazione.php senza inviare la form
    header('Location: home.php');
    exit;
}

?>
