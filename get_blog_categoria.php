<?php
include 'connessione.php';


if ($conn->connect_error) {
    die("Connessione fallita: " . $conn->connect_error);
}

// Recupera i titoli dei blog in base alla categoria selezionata

if (isset($_POST['idcategoria'])) {
    $idcategoria = intval($_POST['idcategoria']);
    $sql_blogs = "SELECT idblog, titoloblog  FROM blog WHERE idcategoria = $idcategoria AND pubblicato = 1";
    $result_blogs = $conn->query($sql_blogs);

    if ($result_blogs->num_rows > 0) {
        while($row = $result_blogs->fetch_assoc()) {
            echo '<a href="blog_details.php?id=' . htmlspecialchars($row['idblog']) . '"><h3>' . htmlspecialchars($row['titoloblog']) . '</h3></a>';

        }
    } else {
        echo "<p>Nessun blog trovato</p>";
    }
}


$conn->close();
?>
