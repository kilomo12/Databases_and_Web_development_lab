<?php
include("connessione.php");

if ($conn->connect_error) {
    die(json_encode(array('success' => false, 'message' => "Connessione fallita: " . $conn->connect_error)));
}

$sql = "SELECT idcategoria, nomecategoria FROM categoria";
$result = $conn->query($sql);

$categorie = array();
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $categorie[] = array('id' => $row["idcategoria"], 'nome' => $row["nomecategoria"]);
    }
}

echo json_encode($categorie);

$conn->close();
?>
