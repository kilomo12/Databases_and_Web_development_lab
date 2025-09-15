<?php
session_start();
include('connessione.php');


if (!isset($_SESSION['idutente'])) {
    echo json_encode(['success' => false, 'message' => 'Utente non loggato']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['titolo'], $_POST['contenuto'], $_POST['idblog'])) {
        $titolo = trim($_POST['titolo']);
        $contenuto = trim($_POST['contenuto']);
        $idutente = $_SESSION['idutente'];
        $idblog = $_POST['idblog'];

        $defaultImagePath = "post/post.jpg";
        $targetFilePath = $defaultImagePath;

        if (isset($_FILES['immagine']) && $_FILES['immagine']['error'] === UPLOAD_ERR_OK) {
            $uploadDirectory = "post/";
            $fileName = basename($_FILES["immagine"]["name"]);
            $targetFilePath = $uploadDirectory . $fileName;
            $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);
            $isValid = true;

            $check = getimagesize($_FILES["immagine"]["tmp_name"]);
            if ($check === false) {
                echo json_encode(['success' => false, 'message' => 'Il file non è un\'immagine valida.']);
                $isValid = false;
            }

            if ($_FILES["immagine"]["size"] > 30000000) {
                echo json_encode(['success' => false, 'message' => 'Il file è troppo grande.']);
                $isValid = false;
            }

            $allowedExtensions = ["jpg", "jpeg", "png", "gif"];
            if (!in_array($fileType, $allowedExtensions)) {
                echo json_encode(['success' => false, 'message' => 'Sono consentiti solo file JPG, JPEG, PNG e GIF.']);
                $isValid = false;
            }

            if ($isValid) {
                if (move_uploaded_file($_FILES["immagine"]["tmp_name"], $targetFilePath)) {
                    $sql = "INSERT INTO post (idutente, idblog, titolopost, contenuto, percorsoimg, datadicreazione) VALUES (?, ?, ?, ?, ?, NOW())";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("iisss", $idutente, $idblog, $titolo, $contenuto, $targetFilePath);

                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'idblog' => $idblog]);
                        exit();
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Errore durante il salvataggio del post nel database: ' . $stmt->error]);
                    }

                    $stmt->close();
                } else {
                    echo json_encode(['success' => false, 'message' => 'Si è verificato un errore durante il caricamento dell\'immagine.']);
                }
            }
        } else {
            $sql = "INSERT INTO post (idutente, idblog, titolopost, contenuto, percorsoimg, datadicreazione) VALUES (?, ?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iisss", $idutente, $idblog, $titolo, $contenuto, $targetFilePath);

            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'idblog' => $idblog]);
                exit();
            } else {
                echo json_encode(['success' => false, 'message' => 'Errore durante il salvataggio del post nel database: ' . $stmt->error]);
            }

            $stmt->close();
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Assicurati di compilare tutti i campi.']);
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <title>Crea Nuovo Post</title>
    <link rel="stylesheet" type="text/css" href="default.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    $(document).ready(function() {
        $('form').on('submit', function(event) {
            event.preventDefault();
            var formData = new FormData(this);

        // Mostra un'animazione di caricamento
        
            $('#loading').fadeIn();

            $.ajax({
                url: 'post.php',
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function(response) {
                    $('#loading').fadeOut(); // Nascondi l'animazione di caricamento
                    var jsonResponse = JSON.parse(response);

                    if (jsonResponse.success) {
                        $('#error').removeClass('error').addClass('success').text('Post creato con successo!').fadeIn();
                        setTimeout(function() {
                        window.location.href = 'blog_details.php?id=' + jsonResponse.idblog;
                        }, 2000); // Aspetta 2 secondi prima di reindirizzare

                    // Pulisce i campi del form
                       $('form')[0].reset();
                    } else {
                        $('#error').removeClass('success').addClass('error').text(jsonResponse.message).fadeIn();
                    }
                },
                error: function() {
                    $('#loading').fadeOut(); // Nascondi l'animazione di caricamento
                    $('#error').removeClass('success').addClass('error').text('Errore nella richiesta.').fadeIn();
                }
            });
        });
    });

    </script>
</head>
<body>
<nav>
    <a href="home.php"><img class="logo" src="logo.jpg" alt="logo"></a>
    <ul>
        <li><a id="profilo" href="profilo_utente_form.php">Profilo</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</nav>

<div id="loading" style="display:none;">Caricamento in corso...</div>
<div id="error" style="display:none;"></div>


<div class="container">
    <h2>Crea Nuovo Post</h2>
    <form method="POST" action="post.php" enctype="multipart/form-data">
        <input type="hidden" name="idblog" value="<?php echo isset($_GET['idblog']) ? htmlspecialchars($_GET['idblog']) : ''; ?>">
        <hr>
        <div id="error"></div>
        <div>
            <label for="titolo">Titolo del Post:</label><br>
            <input type="text" id="titolo" name="titolo" required><br>
        </div>
        <div>
            <label for="contenuto">Contenuto del Post:</label><br>
            <textarea id="contenuto" name="contenuto" rows="8" cols="50" required></textarea><br>
        </div>
        <div>
            <label for="immagine">Immagine del Post:</label><br>
            <input type="file" id="immagine" name="immagine" accept="image/*"><br>
        </div>
        <button type="submit">Pubblica Post</button>
    </form>
</div>

</body>
</html>
