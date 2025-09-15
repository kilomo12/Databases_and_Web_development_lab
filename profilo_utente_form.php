<?php
session_start();
include('connessione.php');

// Verifico se l'utente è loggato e se ha un'immagine del profilo
if (isset($_SESSION['username'], $_SESSION['email'], $_SESSION['idutente'])) {
    $username = $_SESSION['username'];
    $email = $_SESSION['email'];
    $idutente = $_SESSION['idutente'];

    // Cerco l'immagine del profilo dell'utente nel database
    $profileImageQuery = "SELECT percorso_img_profilo FROM utente WHERE idutente = $idutente";
    $result = $conn->query($profileImageQuery);

    if ($result) {
        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();
            $_SESSION['profile_image'] = $row['percorso_img_profilo'];
        } else {
            $_SESSION['profile_image'] = 'profilo_senza_imagine.jpg';
        }
    } else {
        // Gestisci l'errore della query
        error_log("Query failed: " . $conn->error);
        $_SESSION['profile_image'] = 'profilo_senza_imagine.jpg';
    }

}

?>

<?php
if (isset($_SESSION['username'], $_SESSION['email'], $_SESSION['idutente'])) {
    $sql_tipo_utente = "SELECT tipo, datascadenza FROM appartenenza WHERE idutente = $idutente";
    $result_tipo_utente = $conn->query($sql_tipo_utente);

// Verifica se la query è stata eseguita correttamente
    if ($result_tipo_utente === false) {
        echo "Errore nella query: " . $conn->error;
    } else {
    // Verifica se ci sono righe restituite
        if ($result_tipo_utente->num_rows > 0) {
        // Ottieni la prima riga di risultato come array associativo
            $row_tipo_utente = $result_tipo_utente->fetch_assoc();

        // Verifica il tipo e la data di scadenza
            if ($row_tipo_utente['tipo'] === 'Premium' && $row_tipo_utente['datascadenza'] != date('Y-m-d')) {
                $tipo_utente = 'Premium';
            } else {
                $query = "UPDATE appartenenza SET tipo = 'Standard', datascadenza = NULL WHERE idutente = $idutente";
                if ($conn->query($query) === TRUE) {
                    $tipo_utente = 'Standard';
                    echo json_encode(array('success' => true, 'message' => "Tipo utente aggiornato a Standard."));
                } else {
                    echo json_encode(array('success' => false, 'message' => "Errore durante l'aggiornamento del tipo utente: " . $conn->error));
                }
            }
        } else {
        // Nessuna riga trovata per l'utente, gestire di conseguenza
            $tipo_utente = 'Standard';
        }
    } 

// Controllo se l'utente è di tipo premium
    if ($tipo_utente == 'Premium') {
        $_SESSION['tipo_premium'] = $tipo_utente;
    // Gli utenti premium sono verificati 
        $tipo_icon = '<img src="verificato.png" style="width: 45px; height: 30px; vertical-align: middle;">';
    } else {
    // Gli utenti standard non sono verificati 
        $tipo_icon = '<img src="emoticon.jpg" style="width: 45px; height: 30px; vertical-align: middle;">';
    }

}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Profilo Utente</title>
    <link rel="stylesheet" type="text/css" href="default.css">
    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            padding-top: 100px;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.4);
        }

        .modal-content {
            background-color: #fefefe;
            margin: auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-width: 500px;
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }

        .close:hover,
        .close:focus {
            color: black;
            text-decoration: none;
            cursor: pointer;
        }
    </style>
</head>
<body>
<nav id="container">
  <a href="home.php"><img class="logo" src="logo.jpg" alt="logo"></a>
  <ul>
<?php
// Controllo se l'utente è autenticato
if(isset($_SESSION['idutente'])) {
    // Se l'utente è autenticato, nascondo le opzioni "Registrati" e "Login"
    echo '<li style="display:none;"><a id="registrati" href="registrazione_form.php">Registrati</a></li>';
    echo '<li style="display:none;"><a id="login" href="login_form.php">Login</a></li>';
    echo '<li><a id="crea_blog" href="crea_blog_form.php">Crea blog</a></li>';
    echo '<li><a id="logout" href="logout.php">Logout</a></li>';
    if($tipo_utente == "Premium"){
        echo '<li style="display:none;"><a id="premium" href="premium_form.php">Premium</a></li>';
        echo '<li><a id="premium" href="stop_premium_form.php">Premium</a></li>';
    } else{
        echo '<li><a id="premium" href="premium_form.php">Premium</a></li>';
    }
} else {
    // Se l'utente non è autenticato, mostro le opzioni "Registrati" e "Login"
    echo '<li><a id="registrati" href="registrazione_form.php">Registrati</a></li>';
    echo '<li><a id="login" href="login_form.php">Login</a></li>';
}
?>
  </ul>
</nav>



<div class="profile-container">
    <div id="commento"></div>
<div class="profile-image">
    <?php if (isset($_SESSION['profile_image'])): ?>
        <img id="immagine_Profilo" class="clickable" src="<?php echo htmlspecialchars($_SESSION['profile_image']); ?>" alt="Profile Image" title="Profile Image">
    <?php else: ?>
        <img id="immagine_Profilo" class="clickable" src="profilo_senza_imagine.jpg" alt="Immagine di profilo default" title="Immagine di profilo default">
    <?php endif; ?>
</div>


    <div class="profile-details">
        <?php if (isset($_SESSION['username'], $_SESSION['email'])): ?>
            <p class="username">Benvenuto Username: <?php echo htmlspecialchars($username); ?> <?php echo $tipo_icon; ?></p>
            <p class="email">Email: <?php echo htmlspecialchars($email); ?></p>
        <?php else: ?>
            <p class="not-logged-in">Sessione non inizializzata.</p>
        <?php endif; ?>
    </div>  
</div>

<?php
// Verifico se l'utente è autenticato
if (isset($_SESSION['idutente']) && !empty($_SESSION['idutente'])) { ?>

    <div id="carica_profilo" class="dialog">
        <form id="profileImageForm" class="profilo_immagine" action="upload_image_profilo.php" method="POST" enctype="multipart/form-data">
            <input type="file" class="image" name="profile_image" accept="image/*">
            <button type="submit">Carica Immagine Profilo</button>
            </br>
            <button id="exit_button">Annulla</button>
        </form>
    </div>
<?php
if (isset($_SESSION['idutente'])) {
    echo '<button id="modificaProfiloBtn" class="modifica_profilo">Modifica profilo</button>';
} else {
    echo '<button id="modificaProfiloBtn" class="modifica_profilo" style="display: none;">Modifica profilo</button>';
}
?>
<?php 
    if (isset($tipo_utente) && $tipo_utente == "Premium") {
?>
    <form id="backgroundForm" class="profilo_immagine" action="upload_background.php" method="POST" enctype="multipart/form-data">
        <input type="file" class="image" name="background_image" accept="image/*">
        <button type="submit">Carica Immagine di background</button>
    </form>
    <div id="response"></div>    
<?php
}
?>

</div>
    <?php
}
?>

<?php 

if(isset($_SESSION['idutente'])) {
    if ($tipo_utente === "Premium") {
        $sql = "SELECT percorsoimg FROM temi WHERE idutente = " . intval($idutente);
        $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        echo '<div class="box_background">
            <h2>Background</h2>
            <ul class="temi">';
        while ($row = $result->fetch_assoc()) {
            echo '<li class="profile-image">
                <img id="immagine_background" src="' . htmlspecialchars($row['percorsoimg'], ENT_QUOTES, 'UTF-8') . '" alt="Immagine di background" title="Immagine Background">
              </li>';
        }
        echo '  </ul>
          </div>';
    } else {
        echo '<div class="box_background">
            <h2>Backgrounds</h2>
            <p>Nessun background trovato.</p>
          </div>';
    }
    } 
}
?>



<div id="modificaProfiloModal" class="modal">
  <div class="modal-content">
    <span class="close">&times;</span>
    <div id="rslt"></div>
    <form id="passwordForm1" name="passwordForm1" action="modifica_profilo/cambia_password.php" method="POST">
        <button type="button" onclick="showPasswordForm()">Modifica password</button>
        <div id="passwordForm" style="display: none;">
            <input type="password" name="old_password" placeholder="Vecchia password" required>
            <input type="password" id="new_password" name="new_password" placeholder="Nuova password" required>
            <button type="submit">Salva</button>
        </div>
    </form>
    <form class="formModifica_pseudo" id="updatePseudoForm" action="modifica_profilo/modif_pseudo.php" method="POST">
        <button type="button" onclick="showPseudoForm()">Modifica pseudo</button>
        <div id="pseudoForm" style="display: none;">
            <input type="text" name="new_username" id="new_username" placeholder="Nuovo pseudo" required>
            <button type="submit">Salva</button>
        </div>
    </form>
    <form class="formModifica_email" id="updateEmailForm" action="modifica_profilo/modif_email.php" method="POST">
        <button type="button" id="email" onclick="showEmailForm()">Modifica email</button>
        <div id="emailForm" style="display: none;">
            <input type="email" name="new_email" id="new_email" placeholder="Nuova email" required>
            <button type="submit">Salva</button>
        </div>
    </form>
    <form id="deleteForm" method="POST" action="modifica_profilo/delete.php">
        <button type="button" class="cancella_utente" id="openDialog">Cancella conto</button>
    </form>
  </div>
</div>

<!-- Modale di conferma cancellazione dell'utente -->

<div id="dialog" class="dialog">
        <div class="dialog-content">
            <p>Sei sicuro di voler cancellare il tuo conto?</p>
            <button id="yesButton" class="cancella_utente">Sì</button>
            <button id="noButton">No</button>
        </div>
</div>


<!-- Modale di conferma cancellazione del blog -->

<div id="dialog2" class="dialog">
        <div class="dialog-content">
            <p>Sei sicuro di voler cancellare questo blog?</p>
            <button id="yesButton2" class="cancella_utente">Sì</button>
            <button id="noButton2">No</button>
        </div>
</div>

<!-- Modale di cancellazione e pubblicazione del background  -->

<div id="dialog3" class="dialog">
        <div class="dialog-content">
            <p>Che vuoi fare del background ?</p>
            <button id="cancella_background" class="cancella_utente">Cancellare</button>
            <button id="pubblica_background">Pubblicare</button>
            <button id="exit">Niente</button>

        </div>
</div>


<hr/>
<h3 class="center">Blog creati</h3>
<div>
<p style="background-color: #f9f9f9; border-left: 6px solid #007BFF; padding: 10px 20px; margin: 20px 0; font-size: 16px; color: #333; text-align: center">
    Nota: per creare un post per un blog bisogna fare un click sul blog stesso
</p>

</div>
<div class="container">
<?php


// Esecuzione della query per ottenere i blog creati dall'utente

if(isset($_SESSION['idutente'])) {
    $idutente = $_SESSION['idutente'];

    // Mostra i blog creati dall'utente
    $sql = "SELECT idblog, titoloblog, datacreazione 
            FROM blog 
            WHERE idutente = $idutente 
            ORDER BY datacreazione DESC";
    
    if ($result = $conn->query($sql)) {
        if ($result->num_rows > 0) {
            echo '<div id="blog" class="blog">';
            while ($row = $result->fetch_assoc()) {
                echo '<div id="blog" class="blog-entry">';
                echo '<div id="feedback"> </div>';
                echo '<h3><a href="post.php?idblog=' . htmlspecialchars($row['idblog']) . '">' . htmlspecialchars($row['titoloblog']) . '</a></h3>';
                echo '<button class="publica" data-id="' . $row['idblog'] . '">Pubblica</button>';
                echo '<button class="nascondi" data-id="' . $row['idblog'] . '">Nascondi</button>';
                echo '<button class="modifica" data-id="' . $row['idblog'] . '">Modifica</button>';
                echo '<button class="cancella" data-id="' . $row['idblog'] . '">Cancella</button>';
                echo '<p>Data Di Creazione: ' . htmlspecialchars($row['datacreazione']) . '</p>';
                echo '</div>';
            }
            echo '</div>';
        } else {
            echo "Non hai ancora creato nessun blog.";
        }
    } else {
        echo "Errore nella preparazione della query.";
    }

    echo "<h3 class='center'>Blog di cui sono co-autore</h3>";

    // Mostra i blog per cui l'utente è co-autore
    $coautoreQuery = "SELECT idblog, titoloblog, datacreazione 
                      FROM blog 
                      WHERE idutentecoautore = $idutente";
    
    if ($result = $conn->query($coautoreQuery)) {
        if ($result->num_rows > 0) {
            echo '<div id="blog" class="blog">';
            while ($row = $result->fetch_assoc()) {
                echo '<div class="blog-entry">';
                echo '<div id="feedback"> </div>';
                echo '<div>';
                echo '<h3><a href="post.php?idblog=' . htmlspecialchars($row['idblog']) . '">' . htmlspecialchars($row['titoloblog']) . '</a></h3>';
                echo '<button class="publica" data-id="' . $row['idblog'] . '">Pubblica</button>';
                echo '<button class="nascondi" data-id="' . $row['idblog'] . '">Nascondi</button>';
                echo '</div>';
                echo '<p>Data Di Creazione: ' . htmlspecialchars($row['datacreazione']) . '</p>';
                echo '</div>';
            }
            echo '</div>';
        } else {
            echo "Non sei coautore di nessun blog.";
        }
    } else {
        echo "Errore nella preparazione della query.";
    }

    echo "<h3 class='center'>Blog di cui sono iscritto</h3>";

    // Mostra i blog a cui l'utente è iscritto
    $iscrittiQuery = "SELECT b.idblog, b.titoloblog, b.datacreazione, b.percorsoimg 
                      FROM blog b 
                      JOIN iscritti i ON b.idblog = i.idblog 
                      WHERE i.idutente = $idutente";
    
    if ($result = $conn->query($iscrittiQuery)) {
        if ($result->num_rows > 0) {
            echo '<div id="blog" class="blog">';
            while ($row = $result->fetch_assoc()) {
                echo '<div class="blog-entry">';
                echo '<div>';
                echo '<a href="blog_details.php?id=' . htmlspecialchars($row['idblog']) . '"><h3>' . htmlspecialchars($row['titoloblog']) . '</h3></a>';
                echo '</div>';
                echo '<a href="' . htmlspecialchars($row['percorsoimg']) . '">';
                echo '<img src="' . htmlspecialchars($row['percorsoimg']) . '" alt="Immagine del blog" title="' . htmlspecialchars($row['titoloblog']) . '">';
                echo '</a>';
                echo '<p>Data Di Creazione: ' . htmlspecialchars($row['datacreazione']) . '</p>';
                echo '<button class="disiscriviti" data-idblog="' . htmlspecialchars($row['idblog']) . '">Disiscriviti</button>';
                echo '<div id="disiscriviti"></div>';
                echo '</div>';
            }
            echo '</div>';
        } else {
            echo "Non sei iscritto a nessun blog.";
        }
    } else {
        echo "Errore nella preparazione della query.";
    }
}

?>


</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>

// per il caricamento dell'immagine background dell'utente nel database 

    $(document).ready(function() {
        $('#backgroundForm').on('submit', function(e) {
            e.preventDefault();

            var formData = new FormData(this);

            $.ajax({
                url: 'upload_background.php',
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function(response) {
                    var res = JSON.parse(response);
                    if (res.status === 'success') {
                        $('#response').html('<p style="color: green;">' + res.message + '</p>');
                        location.reload();
                    } else {
                        $('#response').html('<p style="color: red;">' + res.message + '</p>');
                    }
                },
                error: function(jqXHR, textStatus, errorThrown) {
                    $('#response').html('<p style="color: red;">Si è verificato un errore durante la richiesta: ' + textStatus + '</p>');
                }
            });
        });
    });


    function showPasswordForm() {
        $("#passwordForm").toggle();
    }

    function showPseudoForm() {
        $("#pseudoForm").toggle();
    }

    function showEmailForm() {
        $("#emailForm").toggle();
    }


// per il caricamento dell'immagine di profilo dell'utente

    $(document).ready(function() {
            $('#profileImageForm').on('submit', function(e) {
                e.preventDefault();
                var formData = new FormData(this);

                $.ajax({
                    url: 'upload_image_profilo.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        var res = JSON.parse(response);
                        if (res.status === 'success') {
                            location.reload();
                        }
                        else{
                            $('#commento').removeClass('success').addClass('error').text(response.message).fadeIn();
                        }
                    },
                    error: function() {
                        $('#commento').removeClass('success').addClass('error').text('Errore nella richiesta.').fadeIn();
                    }
                });
            });
        });

// per la modifica delle informazioni che riguardano l'utente

    $(document).ready(function() {
        var modal = $("#modificaProfiloModal");
        var btn = $("#modificaProfiloBtn");
        var span = $(".close");

        btn.click(function() {
            modal.show();
        });

        span.click(function() {
            modal.hide();
        });

        $(window).click(function(event) {
            if (event.target == modal[0]) {
                modal.hide();
            }
        });

// per la  Gestione dell'invio del form per la modifica della password

    $("#passwordForm1").submit(function(event) {
        event.preventDefault(); 

        var newPassword = $("#new_password").val();
        if (newPassword.length < 6) {
            alert("La password deve contenere almeno 6 caratteri.");
            return; 
        }

        var formData = $(this).serialize(); 

        $.ajax({
            type: "POST",
            url: 'modifica_profilo/cambia_password.php',
            data: formData,
            success: function(response) {
                if (response.success) {
                    $('#rslt').removeClass('error').addClass('success').text(response.message).fadeIn();
                    $("#emailForm").hide();         
                } else {
                    $('#rslt').removeClass('success').addClass('error').text(response.message).fadeIn();
                }
            },
            error: function() {
                $('#rslt').removeClass('success').addClass('error').text('Errore nella richiesta.').fadeIn();
            }
        });
    });

     // Gestione dell'invio del form per la modifica dell'email
    $("#updateEmailForm").submit(function(event) {
        event.preventDefault(); 

        var newEmail = $("#new_email").val();
        var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (!emailPattern.test(newEmail)) {
            alert("Inserisci un'email valida.");
            return; 
        }

        var formData = $(this).serialize();

        $.ajax({
            type: "POST",
            url: "modifica_profilo/modif_email.php", 
            data: formData,
            success: function(response) {
                if (response.success) {
                    location.reload();
                    $('#rslt').removeClass('error').addClass('success').text(response.message).fadeIn();
                    $("#emailForm").hide();         
                } else {
                    $('#rslt').removeClass('success').addClass('error').text(response.message).fadeIn();
                }
            },
            error: function() {
                $('#rslt').removeClass('success').addClass('error').text('Errore nella richiesta.').fadeIn();
            }
        });
    });


//per la Gestione dell'invio del form per la modifica del pseudo(nome utente)

    $("#updatePseudoForm").submit(function(event) {
        event.preventDefault();

        var new_username = $("#new_username").val();

        if (new_username.length < 5) {
            alert("Inserisci un nome utente più lungo.");
            return; 
        }

        var formData = $(this).serialize();

        $.ajax({
            type: "POST",
            url: 'modifica_profilo/modif_pseudo.php', 
            data: formData,
            success: function(response) {

                if (response.success) {
                    location.reload();
                    $('#rslt').removeClass('error').addClass('success').text(response.message).fadeIn();
                    $("#pseudoForm").hide();         
                } else {
                    $('#rslt').removeClass('success').addClass('error').text(response.message).fadeIn();
                }
            },
            error: function() {
                $('#rslt').removeClass('success').addClass('error').text('Errore nella richiesta.').fadeIn();
            }
        });
    });


// per la publicazione del blog

document.querySelectorAll('.publica').forEach(function(button) {
    button.addEventListener('click', function() {
        var blogId = this.getAttribute('data-id');
        $.ajax({
            url: 'publica_blog.php',
            type: 'POST',
            data: { idblog: blogId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#feedback').removeClass('error').addClass('success').text(response.message).fadeIn();
                } else {
                    $('#feedback').removeClass('success').addClass('error').text(response.message).fadeIn();
                }
            },
            error: function() {
                $('#feedback').removeClass('success').addClass('error').text('Errore nella richiesta.').fadeIn();
            }
        });
    });
});


// per il nascondimento del blog sulla home del sito 

        document.querySelectorAll('.nascondi').forEach(function(button) {
            button.addEventListener('click', function() {
                var blogId = this.getAttribute('data-id');
                    $.ajax({
                        url: 'nascondi_blog.php',
                        type: 'POST',
                        data: { idblog: blogId },
                        success: function(response) {
                    if (response.success) {
                        $('#feedback').removeClass('error').addClass('success').text(response.message).fadeIn();
                    } else {
                        $('#feedback').removeClass('success').addClass('error').text(response.message).fadeIn();
                    }
                },
                error: function() {
                    $('#feedback').removeClass('success').addClass('error').text('Errore nella richiesta.').fadeIn();
                }
            });
        
        });
    });
});



//per la cancellazione del blog

var currentBlogId = null;

document.querySelectorAll('.cancella').forEach(function(button) {
    button.addEventListener('click', function() {
        currentBlogId = this.getAttribute('data-id');
        document.getElementById('dialog2').style.display = 'flex';
    });
});

document.getElementById('yesButton2').addEventListener('click', function() {
    if (currentBlogId !== null) {
        $.ajax({
            url: 'cancella_blog.php',
            type: 'POST',
            data: { idblog: currentBlogId },
            success: function(response) {
                if (response.success) {
                    $('#feedback').removeClass('error').addClass('success').text(response.message).fadeIn();
                    $('button[data-id="' + currentBlogId + '"]').closest('.blog').remove();
                    location.reload();
                } else {
                    $('#feedback').removeClass('success').addClass('error').text(response.message).fadeIn();
                }
                document.getElementById('dialog2').style.display = 'none';
                currentBlogId = null;
            },
            error: function() {
                $('#feedback').removeClass('success').addClass('error').text('Errore nella richiesta.').fadeIn();
                document.getElementById('dialog2').style.display = 'none';
                currentBlogId = null;
            }
        });
    }
});

document.getElementById('noButton2').addEventListener('click', function() {
    document.getElementById('dialog2').style.display = 'none';
    currentBlogId = null;
});


$(document).ready(function() {

    // Per la cancellazione dell'utente

    $('#openDialog').on('click', function() {
        $('#dialog').css('display', 'flex');
        $('#modificaProfiloModal').css('display', 'none');
    });

    $('#yesButton').on('click', function() {
        $('#deleteForm').submit();
    });

    $('#noButton').on('click', function() {
        $('#dialog').css('display', 'none');
    });

    // Per il caricamento dell'immagine di profilo dell'utente

    $('#immagine_Profilo').on('click', function() {
        $('#carica_profilo').css('display', 'flex');
    });

    $('#exit_button').on('click', function() {
        $('#carica_profilo').css('display', 'none');
    });

    // cancellazione o pubblicazione dell'immagine di background

    $('#immagine_background').on('click', function() {
        $('#dialog3').css('display', 'flex');
    });

    $('#exit').on('click', function() {
        $('#dialog3').css('display', 'none');
    });

});

// per la cancellazione dell'imagine background dell'utente

$(document).ready(function() {
    $("#cancella_background").click(function() {
        $.ajax({
            url: "cancella_background.php", 
            type: "POST", 
            success: function(response) {
               location.reload(); 
            },
            error: function(xhr, status, error) {        
                console.error("Si è verificato un errore: " + error);
            }
        });
    });

    // per la pubblicazione dell'immagine background 

    $("#pubblica_background").click(function() {
        $.ajax({
            url: "pubblica_background.php", 
            type: "POST", 
            success: function(response) {
               location.reload(); 
            },
            error: function(xhr, status, error) {        
                console.error("Si è verificato un errore: " + error);
            }
        });
    });

    // Disiscrivere un utente ad un blog 

    $('.disiscriviti').on('click', function() {
        var idBlog = $(this).data('idblog');

        $.ajax({
            url: 'disiscrivi_blog.php',
            type: 'POST',
            data: { idblog: idBlog },
            dataType: 'json', 
            success: function(response) {
                
                if (response.success) {
                    $('.disiscriviti[data-idblog="' + idBlog + '"]').hide();
                    location.reload();
                } else {
                
                    $('#disiscriviti').removeClass('success').addClass('error').text(response.message).fadeIn();
                }
            },
            error: function() {
                $('#disiscriviti').removeClass('success').addClass('error').text('Errore nella richiesta.').fadeIn();
            }
        });
    });
});


</script>

<?php

// per ricuperare l'immagine background dell'utente

include "connessione.php";
$background_image = '';

if (isset($_SESSION['idutente']) && $tipo_utente == 'Premium') {
    $idutente = $_SESSION['idutente'];

    $query_background = "SELECT percorsoimg FROM temi WHERE pubblico = 1 AND idutente = $idutente";
    $result = $conn->query($query_background);

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $background_image = $row['percorsoimg'];
    }
}

?>


<div id="modificaBlogModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <form id="modifica_blog" method="post" action="modifica_blog.php" enctype="multipart/form-data">
            <h2>Aggiorna blog</h2>
            <hr/>
            <div id="error"></div>

            <input type="hidden" id="modificaBlogId" name="idblog">
           
            <label for="titolo">Titolo:</label><br>
            <input type="text" id="titolo" name="titolo" required><br>
            
            <label for="categoria">Categoria:</label><br>
            <select id="categoria" name="categoria" required>
                <option value="null">scegli tra le categorie</option>
                <?php
                    // Query per ottenere tutte le categorie esistenti
                    $sql = "SELECT idcategoria, nomecategoria FROM categoria";
                    $result = $conn->query($sql);

                    // Genera le opzioni per il menu a discesa
                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            echo "<option value='" . $row["idcategoria"] . "'>" . $row["nomecategoria"] . "</option>";
                        }
                    }
                ?>
            </select><br>

            <label for="coautore">Co-autore (nome utente):</label><br>
            <input type="text" id="coautore" name="coautore" placeholder="Nome Co-autore" />
            <div id="suggestion-box"></div><br>
            
            <label for="immagine">Immagine del blog (opzionale):</label><br>
            <input type="file" name="immagine" id="immagine"><br>

            <button type="submit" >Aggiorna Blog</button>
        </form>
    </div>
</div>

<script>
$(document).ready(function() {
    
    // Funzione per aggiornare il menu a tendina delle categorie

    function aggiornaCategorie() {
        $.ajax({
            url: 'get_categorie.php',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                var categoriaSelect = $('#categoria');
                categoriaSelect.empty();
                categoriaSelect.append('<option value="null">scegli tra le categorie</option>');
                $.each(data, function(index, categoria) {
                    categoriaSelect.append('<option value="' + categoria.id + '">' + categoria.nome + '</option>');
                });
            },
            error: function(xhr, status, error) {
                console.error('Errore durante l\'aggiornamento delle categorie:', error);
            }
        });
    }
});

 // per l'autocompletamento del nome utente

$(document).ready(function() {
    $("#coautore").keyup(function() {
        $.ajax({
            type: "POST",
            url: "cerca_utenti.php",
            data: 'keyword=' + $(this).val(),
            success: function(data) {
                $("#suggestion-box").show();
                $("#suggestion-box").html(data);
                $("#coautore").css("background", "#FFF");
            }
        });
    });
});
function selectUtente(val) {
    $("#coautore").val(val);
    $("#suggestion-box").hide();
}

$(document).ready(function() {
    // per aggiornare le categorie

    $('#aggiornaCategorie').click(function() {
        aggiornaCategorie();
    });

    // Funzione per aprire il modale di modifica del blog

    $('.modifica').click(function() {
        var blogId = this.getAttribute('data-id');
        $.ajax({
            url: 'get_blog.php',
            type: 'POST',
            data: { idblog: blogId },
            dataType: 'json',
            success: function(data) {
                $('#modificaBlogModal').show();
                $('#modificaBlogId').val(data.idblog);
                $('#titolo').val(data.titoloblog);
                $('#categoria').val(data.idcategoria);
                $('#coautore').val(data.idutentecoautore ? data.idutentecoautore : '');
                $('#immagine').val('');
                
            },
            error: function(xhr, status, error) {
                console.error('Errore durante il recupero dei dati del blog:', error);
                alert('Si è verificato un errore durante il recupero dei dati del blog.');
            }
        });
    });

    // Funzione per chiudere il modale

    $('.close').click(function() {
        $('#modificaBlogModal').hide();
    });

    // Per la gestione del form di modifica del blog

    $('#modifica_blog').submit(function(event) {
        event.preventDefault(); 
        var formData = new FormData(this); 

        $.ajax({
            url: 'modifica_blog.php',
            type: 'POST',
            data: formData,
            processData: false, 
            contentType: false, 
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#error').removeClass('error').addClass('success').text(response.message).fadeIn();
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

<?php 
    if (isset($tipo_utente) && $tipo_utente == "Premium") {
?>
<footer>

<?php
include('connessione.php');

if ($conn->connect_error) {
    die("Connessione fallita: " . $conn->connect_error);
}

// Query per ottenere i top 3 blog con i loro autori
$idutente = $_SESSION['idutente'];
$sql = "SELECT b.idblog, b.titoloblog, AVG(v.voto) AS media_voti, u.nome AS creatore_blog
    FROM blog b
    JOIN votazione v ON b.idblog = v.idblog
    JOIN utente u ON u.idutente = b.idutente
    WHERE b.idutente = $idutente
    GROUP BY b.idblog, b.titoloblog
    ORDER BY media_voti DESC
    LIMIT 3";

$result_top3 = $conn->query($sql);

$conn->close();

?>

<div class="top-blogs">
    <h2>Blog a sucesso</h2>
    <div id="blog-list">
        <?php
        if ($result_top3->num_rows > 0) {
            // Mostra ogni blog nella lista dei top 3
            while($row = $result_top3->fetch_assoc()) {
                echo "<div class=\"blog-item\">";
                echo '<a href="blog_details.php?id=' . htmlspecialchars($row['idblog']) . '"><h3>' . htmlspecialchars($row['titoloblog']) . '</h3></a>';
                echo "<p>Voto medio: " . number_format($row["media_voti"], 2) . "</p>";
                echo "<p>Creato da: me  </p>";
                echo "</div>";
            }
        } else {
            echo "<p>Nessun blog a successo per il momento.</p>";
        }
        ?>
    </div>
</div>
    

</footer>
<?php
}
?>
<style>

body {
    <?php if ($background_image): ?>
    background-image: url('<?php echo $background_image; ?>');
    background-size: cover;
    background-repeat: no-repeat;
    <?php endif; ?>
}

#coautore {
    padding: 10px;
    border: #a8d4b1 1px solid;
    border-radius: 4px;
}
#lista-utenti li {
  padding: 10px;
  background: #f0f0f0;
  border-bottom: #bbb9b9 1px solid;
}

#lista-utenti li:hover {
  background: #ece3d2;
  cursor: pointer;
}

.modal {
    display: none; 
    position: fixed; 
    z-index: 1; 
    left: 0;
    top: 0;
    width: 100%; 
    height: 100%; 
    overflow: auto; 
    background-color: rgb(0,0,0); 
    background-color: rgba(0,0,0,0.4); 
}

.modal-content {
    background-color: #fefefe;
    margin: 15% auto; 
    padding: 20px;
    border: 1px solid #888;
    width: 80%; 
}

/* Stili per il pulsante di chiusura */
.close {
    color: #aaa;
    float: right;
    font-size: 28px;
    font-weight: bold;
}

.close:hover,
.close:focus {
    color: black;
    text-decoration: none;
    cursor: pointer;
}
.dialog {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    justify-content: center;
    align-items: center;
}
.dialog-content {
    background-color: white;
    padding: 20px;
    border-radius: 5px;
    text-align: center;
}
.cari_immagine{
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    justify-content: center;
    align-items: center;  
}
.clickable {
    cursor: pointer;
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
