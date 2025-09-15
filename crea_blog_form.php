<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crea Categoria e Blog</title>
    <link rel="stylesheet" href="default.css" type="text/css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/jquery.validation/1.16.0/jquery.validate.min.js"></script>
    <script src="https://cdn.jsdelivr.net/jquery.validation/1.16.0/additional-methods.min.js"></script>
</head>
<body>

<nav>
    <a href="home.php"><img class="logo" src="logo.jpg" alt="logo"></a>
    <ul>
        <li><a id="profilo" href="profilo_utente_form.php">Profilo</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</nav>
<style>

/* Stile generale del modulo */
form {
    width: 400px;
    margin: 20px auto;
    padding: 20px;
    border: 1px solid #ccc;
    border-radius: 5px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    background-color: #f9f9f9;
}

/* Stile per il titolo */
form h2 {
    text-align: center;
    color: #333;
}

/* Stile per la linea di divisione */
form hr {
    margin: 20px 0;
    border: 0;
    border-top: 1px solid #ccc;
}

/* Stile per il messaggio di errore/risposte */
form #error, form #risposte {
    color: red;
    font-size: 14px;
    margin-bottom: 10px;
    display: none;
}

/* Stile per le etichette */
form label {
    display: block;
    font-weight: bold;
    margin-bottom: 5px;
    color: #333;
}

/* Stile per gli input di testo */
form input[type="text"],
form input[type="file"],
form textarea,
form select {
    width: calc(100% - 22px);
    padding: 10px;
    margin-bottom: 15px;
    border: 1px solid #ccc;
    border-radius: 3px;
    box-sizing: border-box;
}

/* Stile per l'area di testo */
form textarea {
    height: 100px;
    resize: vertical;
}

/* Stile per il pulsante di invio */
form input[type="submit"] {
    width: 100%;
    padding: 10px;
    background-color: #5cb85c;
    border: none;
    border-radius: 3px;
    color: white;
    font-size: 16px;
    cursor: pointer;
    transition: background-color 0.3s ease;
}

/* Effetto hover sul pulsante di invio */
form input[type="submit"]:hover {
    background-color: #4cae4c;
}

#search-box {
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
</style>

<form id="creaCategoriaForm" method="post">
    <h2>Crea una nuova categoria</h2>
    <hr/>
    <div id="risposte"></div>

    <label for="nomecategoria">Nome Categoria:</label><br>
    <input type="text" id="nomecategoria" name="nomecategoria" required><br>
    
    <label for="descrizione">Descrizione:</label><br>
    <textarea id="descrizione" name="descrizione" required></textarea><br>

    <label for="idcategoriapadre">Categoria Padre (opzionale):</label><br>
    <select id="idcategoriapadre" name="idcategoriapadre">
        <option value="null">Scegli una categoria</option>
        <?php
            include("connessione.php");

            $sql = "SELECT idcategoriapadre, nomecategoria FROM categoriapadre";
            $result = $conn->query($sql);

            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    echo "<option value='" . $row["idcategoriapadre"] . "'>" . $row["nomecategoria"] . "</option>";
                }
            }
        ?>
    </select><br>

    <input type="submit" value="Crea Categoria">
</form>

<form id="creaBlogForm" method="POST" action="processa_creazione_blog.php" enctype="multipart/form-data">
    <h2>Crea un nuovo blog</h2>
    <hr/>
    <div id="error"></div>
   
    <label for="titolo">Titolo:</label><br>
    <input type="text" id="titolo" name="titolo" required><br>
    
    <label for="categoria">Categoria:</label><br>
    <select id="categoria" name="categoria" required>
        <option value="null">Scegli tra le categorie</option>
        <?php
            include("connessione.php");

            $sql = "SELECT idcategoria, nomecategoria FROM categoria";
            $result = $conn->query($sql);

            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    echo "<option value='" . $row["idcategoria"] . "'>" . $row["nomecategoria"] . "</option required>";
                }
            }
        ?>
    </select><br>
    <label for="coautore">Co-autore (nome utente):</label><br>
    <input type="text" id="search-box" name="search-box" placeholder="Nome Co-autore" />
    <div id="suggestion-box"></div><br>
    
    <label for="immagine">Immagine del blog (opzionale):</label>
    <input type="file" name="immagine" id="immagine"><br>

    <input type="submit" value="Crea Blog">
</form>

<script>
// per l'autocompletamento del nome utente
$(document).ready(function() {
    $("#search-box").keyup(function() {
        $.ajax({
            type: "POST",
            url: "cerca_utenti.php",
            data: 'keyword=' + $(this).val(),
            success: function(data) {
                $("#suggestion-box").show();
                $("#suggestion-box").html(data);
                $("#search-box").css("background", "#FFF");
            }
        });
    });
});
function selectUtente(val) {
    $("#search-box").val(val);
    $("#suggestion-box").hide();
}

// per l'aggiornamento delle categorie
$(document).ready(function() {
    
    function aggiornaCategorie() {
        $.ajax({
            url: 'get_categorie.php',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                var categoriaSelect = $('#categoria');
                categoriaSelect.empty();
                categoriaSelect.append('<option value="null">Scegli tra le categorie</option>');
                $.each(data, function(index, categoria) {   // La funzione $.each itera attraverso ogni oggetto contenuto nel data per ogni oggetto categoria: Aggiunge un elemento <option> al categoriaSelect.
                    categoriaSelect.append('<option value="' + categoria.id + '">' + categoria.nome + '</option>');
                });
            },
            error: function(xhr, status, error) {
                console.error('Errore durante l\'aggiornamento delle categorie:', error);
            }
        });
    }
    // Gestione del form di creazione della categoria
    $('#creaCategoriaForm').submit(function(event) {
        event.preventDefault(); 
        var formData = $(this).serialize();
        $.ajax({
            url: 'processa_creazione_categoria.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#risposte').html('<p class="success">' + response.message + '</p>').show();
                    aggiornaCategorie(); // Aggiorna il menu a tendina delle categorie
                } else {
                    $('#risposte').html('<p class="error">' + response.message + '</p>').show();
                }
            },
            error: function(xhr, status, error) {
                console.error('Errore durante la creazione della categoria:', error);
                $('#risposte').html('<p class="error">Errore durante la creazione della categoria. Riprova.</p>').show();
            }
        });
    });

    // Gestione del form di creazione del blog
    $('#creaBlogForm').submit(function(event) {
        event.preventDefault(); // Impedisci il submit del form normale
        var formData = new FormData(this); // Per gestire i file, utilizziamo FormData

        $.ajax({
            url: 'processa_creazione_blog.php',
            type: 'POST',
            data: formData,
            processData: false, // Non processare i dati
            contentType: false, // Non impostare il tipo di contenuto
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    window.location.href = 'profilo_utente_form.php'; // Reindirizza l'utente al profilo
                } else {
                    $('#error').removeClass('success').addClass('error').text(response.message).fadeIn();
                }
            },
            error: function(xhr, status, error) {
                console.error('Errore durante la creazione del blog:', error);
                $('#error').html('<p class="error">Errore durante la creazione del blog. Riprova.</p>').show();
            }
        });
    });
});
</script>
