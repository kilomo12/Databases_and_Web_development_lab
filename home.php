<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Home Page</title>
  <link rel="stylesheet" href="default.css" type="text/css">
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/jquery.validation/1.16.0/jquery.validate.min.js"></script>
  <script src="https://cdn.jsdelivr.net/jquery.validation/1.16.0/additional-methods.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <style>
        #suggestion-box {
            display: none;
            border: 1px solid #ccc;
            background-color: #fff;
            max-height: 200px;
            overflow-y: auto;
            position: absolute;
            width: calc(50% - 22px);
        }
        #suggestion-box a {
            display: block;
            padding: 8px;
            text-decoration: none;
            color: #007BFF;
        }
        #suggestion-box a:hover {
            background-color: #f0f0f0;
        }
    </style>
</head>
<body>

<?php
include 'connessione.php';


if ($conn->connect_error) {
    die("Connessione fallita: " . $conn->connect_error);
}

// Recupera le categorie dal database
$sql_categoria = "SELECT idcategoria, nomecategoria FROM categoria";
$result_categorie = $conn->query($sql_categoria);

$conn->close();
?>


<nav>
  <a href="home.php"><img class="logo" src="logo.jpg" alt="logo" title="logo"></a>
  <ul>
    
<?php
// Controlla se l'utente è autenticato
session_start();

if(isset($_SESSION['idutente'])) {
    // Se l'utente è autenticato, nascondi l'opzione "Registrati" e "Login"
    echo '<li style="display:none;"><a id="registrati" href="registrazione_form.php">Registrati</a></li>';
    echo '<li style="display:none;"><a id="login" href="login_form.php">Login</a></li>';
    echo '<li><a id="profilo" href="profilo_utente_form.php">Profilo</a>';
    echo '<li><a id="crea_blog" href="crea_blog_form.php">Crea blog</a></li>';
    echo '<li><a id="logout" href="logout.php">Logout</a></li>';
} else {
    // Se l'utente non è autenticato, mostra l'opzione "Registrati" e "Login"
    echo '<li><a id="registrati" href="registrazione_form.php">Registrati</a></li>';
    echo '<li><a id="login" href="login_form.php">Login</a></li>';
}
?>
  </ul>
</nav>
<div class="container" >
    <!-- Contenuto della home page -->
    <h2>Benvenuto su Viaggiare!</h2>
    <p>Qui puoi trovare articoli, guide e consigli per pianificare i tuoi viaggi in modo facile e divertente.</p>

    <div class="search-container">
        <form class="categorie">
            <select id="searchType">
                <option value="blog">Blog</option>
                <option value="post">Post</option>
            </select>

            <select id="categoria" name="categoria">
                <option value="">Categorie</option>
                <?php
                if ($result_categorie->num_rows > 0) {
                    // Mostra ogni categoria in una nuova opzione
                    while($row = $result_categorie->fetch_assoc()) {
                        echo "<option value=\"" . $row["idcategoria"] . "\">" . $row["nomecategoria"] . "</option>";
                    }
                } else {
                    echo "<option value=\"\">Nessuna categoria trovata</option>";
                }
                ?>
            </select>
        </form>
        <div id="blogList"></div>
    </div>
        <input type="text" id="searchInput" class="searchinput" placeholder="Cerca...">
    </div>
    <div id="suggestion-box"></div>

    <script>

        $(document).ready(function() {
            $('#searchInput').on('keyup', function() {
                const keyword = $(this).val();
                const searchType = $('#searchType').val();

                if (keyword.length >= 2) { 
                    $.ajax({
                        type: "POST",
                        url: "search.php",
                        data: { keyword: keyword, searchType: searchType },
                        success: function(data) {
                            $('#suggestion-box').show().html(data);
                        },
                        error: function(xhr, status, error) {
                            console.error("AJAX error:", status, error);
                            $('#suggestion-box').hide();
                        }
                    });
                } else {
                    $('#suggestion-box').hide();
                }
            });

            $('#searchInput').on('focusout', function() {
                setTimeout(function() { // Delay to allow click on suggestion
                    $('#suggestion-box').hide();
                }, 200);
            });
        });

      // categorie

        $(document).ready(function() {
            $('#categoria').change(function() {
                var idCategoria = $(this).val();
                if (idCategoria) {
                    $.ajax({
                        type: 'POST',
                        url: 'get_blog_categoria.php',
                        data: {idcategoria: idCategoria},
                        success: function(response) {
                            $('#blogList').html(response);
                        }
                    });
                } else {
                    $('#blogList').html('');
                }
            });
        });


    </script>


    <div class="blog" id="blogs">
    <?php
    include('connessione.php');

    $sql = "SELECT b.idblog, b.titoloblog, b.datacreazione, u.nome as creatore, c.nome as coautore, b.percorsoimg
    FROM blog b
    LEFT JOIN utente u ON b.idutente = u.idutente
    LEFT JOIN utente c ON b.idutentecoautore = c.idutente
    WHERE b.pubblicato = 1
    ORDER BY b.datacreazione DESC";

if ($result = $conn->query($sql)) {
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo '<div id="blog" class="blog-entry">';
        echo '<a href="blog_details.php?id=' . htmlspecialchars($row['idblog']) . '"><h3>' . htmlspecialchars($row['titoloblog']) . '</h3></a>';
        echo '<p>Data di Creazione: ' . htmlspecialchars($row['datacreazione']) . '</p>';
        echo '<p>Creato da: ' . htmlspecialchars($row['creatore']) . '</p>';
        echo '<p>Coautore: ' . htmlspecialchars($row['coautore']) . '</p>';
    
        // Mostra il pulsante "Iscriviti" solo se l'utente è loggato e non è il creatore del blog
        if (isset($_SESSION['idutente']) && $_SESSION['username'] != $row['creatore']) {
            $idutente = $_SESSION['idutente'];
            $idblog = $row['idblog'];
            
            // Verifica se l'utente è già iscritto al blog
            $sql2 = "SELECT idutente FROM iscritti WHERE idutente = '$idutente' AND idblog = '$idblog'";
            $result2 = $conn->query($sql2);

            if ($result2 && $result2->num_rows == 0) {
                // L'utente non è iscritto, mostra il pulsante "Iscriviti"
                echo '<button type="button" class="iscriviti-btn" data-idblog="' . htmlspecialchars($row['idblog']) . '">Iscriviti</button>';
            } else {
                // L'utente è già iscritto, non mostrare il pulsante
                echo '<button type="button" style="display:none; class="iscritto-btn" data-idblog="' . htmlspecialchars($row['idblog']) . '">Iscritto</button>';
            }
        }

        echo '<a href="' . htmlspecialchars($row['percorsoimg']) . '">';
        echo '<img src="' . htmlspecialchars($row['percorsoimg']) . '" alt="Immagine del blog" title="' . htmlspecialchars($row['titoloblog']) . '">';
        echo '</a>';
        echo '<div id="error"></div>';
        echo '</div>';
        
    }
} else {
    echo '<p>Nessun blog pubblicato trovato.</p>';
}
} else {
echo '<p>Errore durante il recupero dei blog.</p>';
}

$conn->close();
?>
    </div>
</div>


<?php

// per ricuperare l'immagine background dell'utente

include "connessione.php";
$background_image = '';


if (isset($_SESSION['idutente'])) {
    $idutente = (int)$_SESSION['idutente'];  

    $sql_tipo_utente = "SELECT tipo, datascadenza FROM appartenenza WHERE idutente = $idutente";
    $result_tipo_utente = $conn->query($sql_tipo_utente);

    
    if ($result_tipo_utente === false) {
        echo "Errore nella query: " . $conn->error;
    } else {
        if ($result_tipo_utente->num_rows > 0) {
            $row_tipo_utente = $result_tipo_utente->fetch_assoc();
            if ($row_tipo_utente['tipo'] == 'Premium') {
                $tipo_utente = 'Premium';
                global $tipo_utente;
                $query_background = "SELECT percorsoimg FROM temi WHERE pubblico = 1 AND idutente = $idutente";
                $result = $conn->query($query_background);
                if ($result && $result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    $background_image = $row['percorsoimg'];
                }
            }
        }
    }
}

?>

<script>
    
// per il buttone di iscrizione al blog

$(document).ready(function() {
    $('.iscriviti-btn').on('click', function() {
        var idBlog = $(this).data('idblog');

        $.ajax({
            url: 'iscrivi_blog.php',
            type: 'POST',
            data: { idblog: idBlog },
            dataType: 'json', 
            success: function(response) {
                
                if (response.success) {
                    $('#error').removeClass('error').addClass('success').text(response.message).fadeIn();
                    $('.iscriviti-btn[data-idblog="' + idBlog + '"]').hide();
                    $('<button type="button" class="iscritto-btn" disabled>Iscritto</button>').insertAfter('.iscriviti-btn[data-idblog="' + idBlog + '"]');
                    location.reload();
                } else {
                
                    $('#error').removeClass('success').addClass('error').text(response.message).fadeIn();
                }
            },
            error: function() {
                $('#error').removeClass('success').addClass('error').text('Errore nella richiesta.').fadeIn();
            }
        });
    });
});
</script>


<footer>

<?php

include('connessione.php');

if ($conn->connect_error) {
    die("Connessione fallita: " . $conn->connect_error);
}

// Query per ottenere i top 3 blog
$sql = "SELECT b.idblog, b.titoloblog, AVG(v.voto) AS media_voti
    FROM blog b
    JOIN votazione v ON b.idblog = v.idblog
    WHERE b.pubblicato = 1
    GROUP BY b.idblog, b.titoloblog
    ORDER BY media_voti DESC
    LIMIT 3";

$result_top3 = $conn->query($sql);

$conn->close();

?>

<div class="top-blogs">
    <h2>Top 3 Blogs</h2>
    <div id="blog-list">
        <?php
        if ($result_top3->num_rows > 0) {
            // Mostra ogni blog nella lista dei top 3
            while($row = $result_top3->fetch_assoc()) {
                echo "<div class=\"blog-item\">";
                echo '<a href="blog_details.php?id=' . htmlspecialchars($row['idblog']) . '"><h3>' . htmlspecialchars($row['titoloblog']) . '</h3></a>';
                echo "<p>Voto medio: " . number_format($row["media_voti"], 2) . "</p>";
                echo "</div>";
            }
        } else {
            echo "<p>Nessun blog trovato.</p>";
        }
        ?>
    </div>
</div>

</footer>


<style>
.container{
    <?php if ($background_image): ?>
    background-image: url('<?php echo $background_image; ?>');
    background-size: cover;
    background-repeat: no-repeat;
    <?php endif; ?>
}
.blog-entry{
    <?php if ($background_image): ?>
    background-image: url('<?php echo $background_image; ?>');
    background-size: cover;
    background-repeat: no-repeat;
    <?php endif; ?>
}
footer{
	text-align: center;
}

.top-blogs {
    background-color: #f8f9fa;
    border-radius: 8px;
    box-shadow: 0 3px 6px rgba(0, 0, 0, 0.1);
    padding: 5px;  
    max-width: auto;  
    height: 200px; 
    margin: 15px auto;
    font-family: 'Arial', sans-serif;
    overflow-y: auto; 
}

.top-blogs h2 {
    font-size: 20px;  
    color: #343a40;
    margin: 5px 0;  
}

#blog-list {
    display: flex;
    flex-direction: column;
    gap: 10px;  
}

.blog-item {
    background-color: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 5px;
    padding: 5px;  
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    font-size: 15px;  
    text-align: left; 
}

.blog-item h3 {
    font-size: 17px; 
    color: #007bff;
    margin-bottom: 3px;  
}

.blog-item p {
    font-size: 15px;  
    color: #495057;
    margin: 0;
}



</style>

</body>
</html>
