<?php
session_start();
include('connessione.php');

if (isset($_GET['id'])) {
    $idpost = intval($_GET['id']);
    $query_id_blog = "SELECT idblog FROM post WHERE idpost = $idpost";
    $result = $conn->query($query_id_blog);
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $idblog = intval($row['idblog']);
    }

    $sql = "SELECT b.titoloblog, b.datacreazione, b.idutente AS creatore_blog, b.idutentecoautore AS coautore_blog, 
                   u.nome as creatore, c.nome as coautore, b.percorsoimg
            FROM blog b
            LEFT JOIN utente u ON b.idutente = u.idutente
            LEFT JOIN utente c ON b.idutentecoautore = c.idutente
            WHERE b.idblog = ?";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $idblog);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $blog = $result->fetch_assoc();
        } else {
            echo "<p>Blog non trovato.</p>";
            exit;
        }
    } else {
        echo "<p>Errore nella preparazione della query: " . $conn->error . "</p>";
        exit;
    }

    // Recupera il post 
    $sql_posts = "SELECT p.idpost, p.titolopost, p.contenuto, p.datadicreazione, p.percorsoimg, p.idutente AS creatore_post
                  FROM post p
                  WHERE p.idpost = ?";

    if ($stmt_posts = $conn->prepare($sql_posts)) {
        $stmt_posts->bind_param("i", $idpost);
        $stmt_posts->execute();
        $result_posts = $stmt_posts->get_result();

        // Recupera i commenti e i like per ogni post
        $posts = [];
        while ($post = $result_posts->fetch_assoc()) {
            $post_id = $post['idpost'];

            $titolopagina = $post['titolopost'];

            // Recupera i commenti del post
            $sql_comments = "SELECT c.idcommento, c.contenuto, u.nome, c.datacreazione
                             FROM commento c
                             LEFT JOIN utente u ON c.idutente = u.idutente
                             WHERE c.idpost = ?";

            if ($stmt_comments = $conn->prepare($sql_comments)) {
                $stmt_comments->bind_param("i", $post_id);
                $stmt_comments->execute();
                $result_comments = $stmt_comments->get_result();
                $comments = $result_comments->fetch_all(MYSQLI_ASSOC);
            } else {
                echo "<p>Errore nella preparazione della query per i commenti: " . $conn->error . "</p>";
                exit;
            }

            // Recupera il numero di like del post
            $sql_likes = "SELECT COUNT(*) as likes
                          FROM piace
                          WHERE idpost = ?";

            if ($stmt_likes = $conn->prepare($sql_likes)) {
                $stmt_likes->bind_param("i", $post_id);
                $stmt_likes->execute();
                $result_likes = $stmt_likes->get_result();
                $likes = $result_likes->fetch_assoc()['likes'];
            } else {
                echo "<p>Errore nella preparazione della query per i like: " . $conn->error . "</p>";
                exit;
            }

            $post['comments'] = $comments;
            $post['likes'] = $likes;
            $posts[] = $post;
        }
    } else {
        echo "<p>Errore nella preparazione della query per i post: " . $conn->error . "</p>";
        exit;
    }
} else {
    echo "<p>ID del post non specificato.</p>";
    exit;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($titolopagina); ?></title>
    <link rel="stylesheet" href="default.css" type="text/css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
</head>
<body>
<nav>
    <a href="home.php"><img class="logo" src="logo.jpg" alt="logo" title="logo"></a>
    <ul>
        <?php
        if (isset($_SESSION['idutente'])) {
            echo '<li style="display:none;"><a id="registrati" href="registrazione_form.php">Registrati</a></li>';
            echo '<li style="display:none;"><a id="login" href="login_form.php">Login</a></li>';
            echo '<li><a id="profilo" href="profilo_utente_form.php">Profilo</a>';
            echo '<li><a id="crea_blog" href="registrazione_form.php">Crea blog</a></li>';
            echo '<li><a id="logout" href="logout.php">Logout</a></li>';
        } else {
            echo '<li><a id="registrati" href="registrazione_form.php">Registrati</a></li>';
            echo '<li><a id="login" href="login_form.php">Login</a></li>';
        }
        ?>
    </ul>
</nav>
<div class="container">
    <h3>Post</h3>
    <?php if (!empty($posts)): ?>
        <?php foreach ($posts as $post): ?>
            <div class="post-entry">
                <h4><?php echo htmlspecialchars($post['titolopost']); ?></h4>
                <p><?php echo htmlspecialchars($post['contenuto']); ?></p>
                <p>Data di Creazione: <?php echo htmlspecialchars($post['datadicreazione']); ?></p>
                <a href="<?php echo htmlspecialchars($post['percorsoimg']); ?>">
                <img class="blog8" src="<?php echo htmlspecialchars($post['percorsoimg']); ?>" alt="Immagine del post" title="<?php echo htmlspecialchars($post['titolopost']); ?>">
                </a>

                <?php if (isset($_SESSION['idutente']) && ($_SESSION['idutente'] == $blog['creatore_blog'] || $_SESSION['idutente'] == $blog['coautore_blog'])): ?>
                    <button class="modifica" data-idpost="<?php echo $post['idpost']; ?>">Modifica</button>
                    <?php if ($_SESSION['idutente'] == $blog['creatore_blog'] || $_SESSION['idutente'] == $post['creatore_post']): ?>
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
                    <?php if (count($comments) > 0): ?>
                        <?php foreach ($comments as $comment): ?>
                                <div class="comment-entry" data-comment-id="<?php echo htmlspecialchars($comment['idcommento'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <p><?php echo htmlspecialchars($comment['contenuto']); ?></p>
                                    <p>Scritto da: <?php echo htmlspecialchars($comment['nome']); ?> il <?php echo htmlspecialchars($comment['datacreazione']); ?></p>
                                    <?php if (isset($_SESSION['idutente']) && $_SESSION['username'] == $comment['nome']): ?>
                                        <button class="modifica_comment" data-comment-id="<?php echo $comment['idcommento']; ?>">Modifica</button>
                                        <button class="cancella_comment" data-comment-id="<?php echo $comment['idcommento']; ?>">Elimina</button>
                                    <?php else: ?>
                                        <p>Devi essere loggato e scrittore per poter modificare un commento.</p>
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
            processData: false, // Non processare i dati
            contentType: false, // Non impostare il tipo di contenuto
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#error').html('<p class="success">' + response.message + '</p>').show();
                    location.reload(); // Ricaricare la pagina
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
                        window.location.href = 'home.php'; 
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
</script>

<?php

// per ricuperare l'immagine background dell'utente

include "connessione.php";
$background_image = '';

if (isset($_SESSION['idutente'])) {
    $idutente = $_SESSION['idutente'];

    $query_background = "SELECT percorsoimg FROM temi WHERE pubblico = 1 AND idutente = $idutente";
    $result = $conn->query($query_background);

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $background_image = $row['percorsoimg'];
    }
}

?>

<footer>

</footer>

<style>
.post-entry{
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
</style>

</body>
</html>