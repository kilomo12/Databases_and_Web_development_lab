<?php
session_start();
include('connessione.php');

if (isset($_GET['id'])) {
    $idblog = intval($_GET['id']);
    // Recupero i dettagli del blog
    $sql = "SELECT b.titoloblog, b.datacreazione, b.idutente AS creatore_blog, b.idutentecoautore AS coautore_blog, 
                   u.nome as creatore, c.nome as coautore, b.percorsoimg
            FROM blog b
            LEFT JOIN utente u ON b.idutente = u.idutente
            LEFT JOIN utente c ON b.idutentecoautore = c.idutente
            WHERE b.idblog = $idblog";

    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $blog = $result->fetch_assoc();
    } else {
        echo "<p>Blog non trovato.</p>";
        exit;
    }

    // recupero il numero di iscritti di un blog 

    $iscritti = "SELECT COUNT(*)as numero_iscritti FROM iscritti WHERE idblog = $idblog";
    $result_num_iscritti =$conn->query($iscritti);
    $numero_iscritti =$result_num_iscritti->fetch_assoc()['numero_iscritti'];

    // controllo se l'utente è iscritto o no


    $iscritto = "SELECT idutente FROM iscritti WHERE idblog = $idblog";
    $utente_iscritto = $conn->query($iscritto);

    // Crea un array vuoto per raccogliere gli ID utenti iscritti
    $lista_idutenti = [];

    if ($utente_iscritto->num_rows > 0) {
    // Itera su tutti i risultati
        while ($row = $utente_iscritto->fetch_assoc()) {
        // Aggiungi l'ID utente alla lista
            $lista_idutenti[] = intval($row['idutente']);
        }
    }

    
    // Recupero il nome del creatore del blog
    $autore = "SELECT nome FROM utente WHERE idutente = " . intval($blog['creatore_blog']);
    $result1 = $conn->query($autore);
    $creatore = $result1->fetch_assoc()['nome'];

    // Recupero il nome del coautore del blog
    $coautore = "SELECT nome FROM utente WHERE idutente = " . intval($blog['coautore_blog']);
    $result2 = $conn->query($coautore);
    $row = $result2->fetch_assoc();
     
    if ($row) {
        $coautore = $row['nome'];
    } else {
        // Gestione del caso in cui non viene trovato nessun coautore
        $coautore = null; // oppure una stringa vuota, o un messaggio di default
    }     

    // Recupero i post del blog
    $sql_posts = "SELECT p.idpost, p.titolopost, p.contenuto, p.datadicreazione, p.percorsoimg, 
                         b.idutente AS creatore_blog, b.idutentecoautore AS coautore_blog, p.idutente AS creatore_post
                  FROM post p
                  LEFT JOIN blog b ON p.idblog = b.idblog
                  WHERE p.idblog = $idblog
                  ORDER BY p.datadicreazione DESC";

    $result_posts = $conn->query($sql_posts);

    // Recupero i commenti e i like per ogni post
    $posts = [];
    while ($post = $result_posts->fetch_assoc()) {
        $post_id = $post['idpost'];

        // Recupero i commenti del post e il nome dell'utente scrittore del commento
        $sql_comments = "SELECT c.idcommento, c.contenuto, u.nome, c.datacreazione, c.idpost
                         FROM commento c
                         LEFT JOIN utente u ON c.idutente = u.idutente
                         WHERE c.idpost = $post_id";

        $result_comments = $conn->query($sql_comments);
        $comments = $result_comments->fetch_all(MYSQLI_ASSOC);

        // Recupero il numero di like del post
        $sql_likes = "SELECT COUNT(*) as likes
                      FROM piace
                      WHERE idpost = $post_id";

        $result_likes = $conn->query($sql_likes);
        $likes = $result_likes->fetch_assoc()['likes'];

        $post['comments'] = $comments;
        $post['likes'] = $likes;
        $posts[] = $post;
    }
} else {
    echo "<p>ID del blog non specificato.</p>";
    exit;
}

?>

<?php
// per controllare se l'utente è premium o no 

if (isset($_SESSION['username'], $_SESSION['email'], $_SESSION['idutente'])) {
    $idutente = $_SESSION['idutente'];
    $sql_tipo_utente = "SELECT tipo, datascadenza FROM appartenenza WHERE idutente = $idutente";
    $result_tipo_utente = $conn->query($sql_tipo_utente);

    if ($result_tipo_utente === false) {
        echo "Errore nella query: " . $conn->error;
    } else {
    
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
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($blog['titoloblog']); ?></title>
    <link rel="stylesheet" href="default.css" type="text/css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
</head>
<body>
<nav>
  <a href="home.php"><img class="logo" src="logo.jpg" alt="logo" title="logo"></a>
  <ul>
    
    <?php
// Controllo se l'utente è autenticato
if(isset($_SESSION['idutente'])) {
    // Se l'utente è autenticato, nascondo le opzioni "Registrati" e "Login"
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
<div class="container" id="container_blog_details">
    <h2><?php echo htmlspecialchars($blog['titoloblog']); ?></h2>
    <p>Creato da: <?php echo htmlspecialchars($creatore); ?></p>
    <p>Coautore: <?php echo htmlspecialchars($coautore); ?></p>
    <p>Data di Creazione: <?php echo htmlspecialchars($blog['datacreazione']); ?></p>
    <p>Numero iscritti : <?php echo htmlspecialchars($numero_iscritti); ?></p>
    <a href="<?php echo htmlspecialchars($blog['percorsoimg']); ?>">
    <img class="blog7" src="<?php echo htmlspecialchars($blog['percorsoimg']); ?>" alt="Immagine del blog" title="<?php echo htmlspecialchars($blog['titoloblog']); ?>">
    </a>
    <?php if (!empty($_SESSION['idutente']) && in_array($_SESSION['idutente'], $lista_idutenti)): ?>
    <button class="disiscriviti-btn" data-idblog="<?= htmlspecialchars($idblog, ENT_QUOTES, 'UTF-8'); ?>">Disiscriviti</button>
    <?php endif; ?>
    <div id="disiscriviti"></div>


    <h3>Post del Blog</h3>
    <?php if (!empty($posts)): ?>
        <?php foreach ($posts as $post): ?>
            <div id="post-<?php echo $post['idpost']; ?>" class="post-entry">
                <h4><?php echo htmlspecialchars($post['titolopost']); ?></h4>
                <p><?php echo htmlspecialchars($post['contenuto']); ?></p>
                <p>Data di Creazione: <?php echo htmlspecialchars($post['datadicreazione']); ?></p>
                <a href="<?php echo htmlspecialchars($post['percorsoimg']); ?>">
                <img class="blog8" src="<?php echo htmlspecialchars($post['percorsoimg']); ?>" alt="Immagine del post" title="<?php echo htmlspecialchars($post['titolopost']); ?>">
                </a>


                <?php if (isset($_SESSION['idutente']) && ($_SESSION['idutente'] == $blog['creatore_blog'] || $_SESSION['idutente'] == $blog['coautore_blog'])): ?>
                    <button class="modifica" data-idpost="<?php echo $post['idpost']; ?>">Modifica</button> 
                    <?php if ($_SESSION['idutente'] == $post['creatore_blog'] || $_SESSION['idutente'] == $post['creatore_post']): ?>
                        <form id="delete-post-form-<?php echo $post['idpost']; ?>" action="cancella_post.php" method="post" style="display:inline;">
                            <input type="hidden" name="idpost" value="<?php echo $post['idpost']; ?>">
                            <button type="button" class="delete-post-button" data-idpost="<?php echo $post['idpost']; ?>">Cancella</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>

                <p>Likes: <span id="like-count-<?php echo $post['idpost']; ?>"><?php echo $post['likes']; ?></span></p>

                <form id="like-form-<?php echo $post['idpost']; ?>" class="like-form" data-post-id="<?php echo $post['idpost']; ?>">
                    <?php if (isset($_SESSION['idutente'])): ?>
                        <button type="button" class="like-button" data-idpost="<?php echo $post['idpost']; ?>">Mi piace</button>
                    <?php else: ?>
                        <p>Per mettere "Mi piace", devi essere <a href="login_form.php">loggato</a>.</p>
                    <?php endif; ?>
                </form>
           
                <h3>Commenti</h3>

                <div id="comments-<?php echo $post['idpost']; ?>" class="comments">
                <?php if (count($post['comments']) > 0): ?>
                    <?php foreach ($post['comments'] as $comment): ?>
                        <div class="comment-entry" data-comment-id="<?php echo htmlspecialchars($comment['idcommento'], ENT_QUOTES, 'UTF-8'); ?>">
                            <p><?php echo htmlspecialchars($comment['contenuto'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <p>Scritto da: <?php echo htmlspecialchars($comment['nome'], ENT_QUOTES, 'UTF-8'); ?> il <?php echo htmlspecialchars($comment['datacreazione'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php if (isset($_SESSION['idutente']) && $_SESSION['username'] == $comment['nome']): ?>
                                <button class="modifica_comment" data-comment-id="<?php echo htmlspecialchars($comment['idcommento'], ENT_QUOTES, 'UTF-8'); ?>">Modifica</button>
                                <button class="cancella_comment" data-comment-id="<?php echo htmlspecialchars($comment['idcommento'], ENT_QUOTES, 'UTF-8'); ?>">Elimina</button>
                            <?php else: ?>
                                <p>Devi essere loggato e autore del commento per poterlo modificare o eliminare.</p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Nessun commento trovato.</p>
                <?php endif; ?>
                </div>

                <form id="commentForm-<?php echo $post['idpost']; ?>" method="post" class="comment-form">
                    <input type="hidden" name="idpost" value="<?php echo $post['idpost']; ?>">
                    <textarea name="contenuto" placeholder="Scrivi un commento..." required></textarea>
                    <?php if (isset($_SESSION['idutente'])): ?>
                        <button type="submit">Aggiungi Commento</button>
                    <?php else: ?>
                        <p>Devi essere loggato per poter aggiungere un commento.</p>
                    <?php endif; ?>
                </form>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>Nessun post trovato.</p>
    <?php endif; ?>
</div>



<!-- Modale per la modifica del post -->

<div id="modificaPostModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <form id="modifica_post" method="post" enctype="multipart/form-data">
            <input type="hidden" id="modificaPostId" name="idpost">
            <input type="hidden" id="modificaPostBlogId" name="idblog">
            <label for="titolopost">Titolo:</label>
            <input type="text" id="titolopost" name="titolopost" required>
            <label for="contenuto">Contenuto:</label>
            <textarea id="contenuto" name="contenuto" required></textarea>
            <label for="immaginePost">Immagine:</label>
            <input type="file" id="immaginePost" name="immaginePost">
            <button type="submit">Salva Modifiche</button>
            <div id="error"></div>
        </form>
    </div>
</div>

<!-- Modal per la modifica del commento -->

<div id="editCommentModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <form id="editCommentForm">
            <input type="hidden" name="idcommento" id="editCommentId">
            <textarea name="contenuto" id="editCommentContent" required></textarea>
            <button type="submit">Salva</button>
            <button type="button" id="cancelEdit">Annulla</button>
        </form>
    </div>
</div>

<!-- Modal per la cancellazione del post -->
<div id="dialog" class="dialog" >
        <div class="dialog-content">
            <p>Sei sicuro di voler cancellare questo post?</p>
            <button id="yesButton" class="cancella_utente">Sì</button>
            <button id="noButton">No</button>
        </div>
    </div>



<script>

$(document).ready(function() {
                                 // Funzione per aprire il modale di modifica del post
                                 
    $('.modifica').click(function() {
        var postId = $(this).data('idpost');
        $.ajax({
            url: 'get_post.php',
            type: 'POST',
            data: { idpost: postId },
            dataType: 'json',
            success: function(data) {
                $('#modificaPostId').val(data.idpost);
                $('#modificaPostBlogId').val(data.idblog);
                $('#titolopost').val(data.titolopost);
                $('#contenuto').val(data.contenuto);
                $('#immaginePost').val('');

                $('#modificaPostModal').show();
            },
            error: function(xhr, status, error) {
                console.error('Errore durante il recupero dei dati del post:', error);
                alert('Si è verificato un errore durante il recupero dei dati del post.');
            }
        });
    });

    // Funzione per chiudere il modale
    $('.close').click(function() {
        $('#modificaPostModal').hide();
    });

    // Gestione del form di modifica del post
    $('#modifica_post').submit(function(event) {
        event.preventDefault(); // Impedisci il submit del form normale
        var formData = new FormData(this); // Per gestire i file, utilizziamo FormData

        $.ajax({
            url: 'modifica_post.php',
            type: 'POST',
            data: formData,
            processData: false, // per non processare i dati
            contentType: false, // per non impostare il tipo di contenuto
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#error').html('<p class="success">' + response.message + '</p>').show();
                    location.reload(); // Ricarica la pagina
                } else {
                    $('#error').html('<p class="error">' + response.message + '</p>').show();
                }
            },
            error: function(xhr, status, error) {
                console.error('Errore durante la modifica del post:', error);
                $('#error').html('<p class="error">Errore durante la modifica del post. Riprova.</p>').show();
            }
        });
    });
});

// per la cancellazione del post 

$(document).ready(function() {
    var currentPostId = null;

    $('.delete-post-button').click(function() {
        currentPostId = $(this).data('idpost');
        $('#dialog').css('display', 'flex');
    });

    $('#yesButton').click(function() {
        if (currentPostId !== null) {
            var form = $('#delete-post-form-' + currentPostId);

            $.ajax({
                type: form.attr('method'),
                url: form.attr('action'),
                data: form.serialize(),
                success: function(response) {
                    if (response.success) {
                        $('#post-' + currentPostId).remove(); 
                    } else {
                        alert(response.message);
                    }
                    $('#dialog').css('display', 'none');
                },
                error: function() {
                    alert('Errore durante la cancellazione del post.');
                    $('#dialog').css('display', 'none');
                }
            });
        }
    });

    $('#noButton').click(function() {
        $('#dialog').css('display', 'none');
    });
});




$(document).ready(function() {
    $('.comment-form').submit(function(event) {
            event.preventDefault();
            var form = $(this);
            var postId = form.find('input[name="idpost"]').val();
            var commentsDiv = $('#comments-' + postId);

            $.ajax({
                type: 'POST',
                url: 'comment.php', 
                data: form.serialize(),
                success: function(response) {
                    if (response.success) {
                        commentsDiv.append('<div class="comment-entry" data-comment-id="' + response.comment.idcommento + '">'
                            + '<p>' + response.comment.contenuto + '</p>'
                            + '<p>Scritto da: ' + response.comment.nome + ' il ' + response.comment.datacreazione + '</p>'
                            + '<button class="modifica_comment" data-comment-id="' + response.comment.idcommento + '">Modifica</button>'
                            + '<button class="cancella_comment" data-comment-id="' + response.comment.idcommento + '">Elimina</button>'
                            + '</div>');
                        form.find('textarea[name="contenuto"]').val(''); 
                    } else {
                        alert(response.message);
                    }
                },
                error: function() {
                    alert('Errore durante l\'aggiunta del commento.');
                }
            });
    });
    

    // Funzione per chiudere il modale
    $('.close').click(function() {
        $('#editCommentModal').hide();
    });

    // per modificare i commenti
    $(document).on('click', '.modifica_comment', function() {
        var commentEntry = $(this).closest('.comment-entry');
        var commentId = commentEntry.data('comment-id');
        var commentContent = commentEntry.find('p').first().text();

        $('#editCommentId').val(commentId);
        $('#editCommentContent').val(commentContent);
        $('#editCommentModal').show();
    });

    // per nascondere il modal di modifica commento
    $('#cancelEdit').click(function() {
        $('#editCommentModal').hide();
    });

    // per la modifica di un commento
    $('#editCommentForm').submit(function(event) {
        event.preventDefault();
        var formData = $(this).serialize();

        $.ajax({
            type: 'POST',
            url: 'modifica_commento.php',
            data: formData,
            success: function(response) {
                if (response.success) {
                    var commentEntry = $('.comment-entry[data-comment-id="' + response.comment.idcommento + '"]');
                    commentEntry.find('p').first().text(response.comment.contenuto);
                    $('#editCommentModal').hide();
                } else {
                    alert(response.message);
                }
            }
        });
    });

    // per cancellare un commento
    $(document).on('click', '.cancella_comment', function() {

            var commentEntry = $(this).closest('.comment-entry');
            var commentId = commentEntry.data('comment-id');

            $.ajax({
                type: 'POST',
                url: 'cancella_commento.php',
                data: { idcommento: commentId },
                success: function(response) {
                    if (response.success) {
                        commentEntry.remove();
                    } else {
                        alert(response.message);
                    }
                }
            });
        
    });
});

// per il like

$(document).ready(function() {
    $('.like-button').click(function() {
        var form = $(this).closest('.like-form');
        var postId = form.data('post-id');

        $.ajax({
            type: 'POST',
            url: 'like.php',
            data: {
                idpost: postId
            },
            success: function(response) {
                var res = JSON.parse(response);
                if (res.status === 'success') {
                    var likeCount = $('#like-count-' + postId);
                    var currentCount = parseInt(likeCount.text());

                    if (res.action === 'liked') {
                        likeCount.text(currentCount + 1);
                        
                    } else if (res.action === 'unliked') {
                        likeCount.text(currentCount - 1);
                    }
                } else {
                    alert('Si è verificato un errore. Riprova più tardi.');
                }
            }
        });
    });
});

// per il buttone di disiscrizione dell'utente ad un blog 

$(document).ready(function() {
    $('.disiscriviti-btn').on('click', function() {
        var idBlog = $(this).data('idblog');

        $.ajax({
            url: 'disiscrivi_blog.php',
            type: 'POST',
            data: { idblog: idBlog },
            dataType: 'json', 
            success: function(response) {
                
                if (response.success) {
                    $('#disiscriviti').removeClass('error').addClass('success').text(response.message).fadeIn();
                    $('.disiscriviti-btn[data-idblog="' + idBlog + '"]').hide();
                    $('<button type="button" class="disiscritto-btn" disabled>Disiscritto</button>').insertAfter('.iscriviti-btn[data-idblog="' + idBlog + '"]');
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


// per la valutazione del blog

var idblog = <?php echo $idblog ; ?>;

$(document).ready(function(){
    $('.star').on('click', function(){
        var rating = $(this).data('value');
    
        // Invia la valutazione al server
        $.ajax({
            url: 'valutazione.php',
            type: 'POST',
            data: { 
                valutazione: rating,
                idblog: idblog
            },
            success: function(response){
                $('#message').html(response);
            }
        });

        // Aggiorna la visualizzazione delle stelle
        $('.star').removeClass('selected');
        $(this).prevAll().addBack().addClass('selected');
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

<?php
// Per controllare se l'utente ha già fatto la votazione del blog

include "connessione.php";
if (isset($_SESSION['idutente']) ) {
    $idutente = $_SESSION['idutente'];


    $sql_check_votazione = "SELECT * FROM votazione WHERE idutente = $idutente AND idblog = $idblog";
    $result_votazione = $conn->query($sql_check_votazione);

    $ha_votato = ($result_votazione->num_rows > 0);

    $conn->close();
}
?>

<footer>
<?php if (!empty($_SESSION['idutente']) && in_array($_SESSION['idutente'], $lista_idutenti) && !$ha_votato): ?>
    <h1>Valuta questo blog</h1>
    <div id="stars">
        <span class="star" data-value="1">&#9733;</span>
        <span class="star" data-value="2">&#9733;</span>
        <span class="star" data-value="3">&#9733;</span>
        <span class="star" data-value="4">&#9733;</span>
        <span class="star" data-value="5">&#9733;</span>
    </div>
<?php endif; ?>
<div id="message"></div>
</footer>

<style>

.container{
    <?php if ($background_image): ?>
    background-image: url('<?php echo $background_image; ?>');
    background-size: cover;
    background-repeat: no-repeat;
    <?php endif; ?>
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
footer{
    text-align: center;
}
.star {
    font-size: 30px;
    cursor: pointer;
    color: grey;
}
.selected {
    color: gold;
}

</style>

</body>
</html>
