<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "ndjock_steve_landry";

// Connessione al database
$conn = new mysqli($servername, $username, $password, $dbname);

// Verifica della connessione
if ($conn->connect_error) {
    die("Connessione al database fallita: " . $conn->connect_error);
}
?>
