<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include_once('connessione.php');

if (!empty($_POST["keyword"])) {
    $stmt = $conn->prepare("SELECT * FROM utente WHERE nome LIKE ? ORDER BY nome LIMIT 0,5");
    if ($stmt) {
        $search = $_POST['keyword'] . "%";
        $stmt->bind_param("s", $search);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
        ?>
            <ul id="lista-utenti">
            <?php
                foreach ($result as $utente) {
            ?>
            <li onClick="selectUtente('<?php echo $utente["nome"]; ?>');">
            <?php echo $utente["nome"]; ?>
        </li>
    <?php
        }// end for
    ?>
    </ul>
    <?php
    } else {
            echo "Nessun risultato trovato.";
        }
        $stmt->close();
    } else {
        echo "Errore nella preparazione della query.";
    }
}

$conn->close();
?>