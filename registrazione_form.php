<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registrazione</title>
  <link rel="stylesheet" href="default.css" type="text/css">
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/jquery.validation/1.16.0/jquery.validate.min.js"></script>
  <script src="https://cdn.jsdelivr.net/jquery.validation/1.16.0/additional-methods.min.js"></script>
</head>
<body>

<style>
/* Stile generale del modulo */
form.regis_form {
    width: 300px;
    margin: 0 auto;
    padding: 20px;
    border: 1px solid #ccc;
    border-radius: 5px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    background-color: #f9f9f9;
}

/* Stile per il titolo */
form.regis_form h2 {
    text-align: center;
    color: #333;
}

/* Stile per la linea di divisione */
form.regis_form hr {
    margin: 20px 0;
    border: 0;
    border-top: 1px solid #ccc;
}

/* Stile per il pulsante di invio */
form.regis_form button[type="submit"] {
    width: 100%;
    padding: 10px;
    background-color: #0091ff;
    border: none;
    border-radius: 3px;
    color: white;
    font-size: 16px;
    cursor: pointer;
    transition: background-color 0.3s ease;
}

/* Effetto hover sul pulsante di invio */
form.regis_form button[type="submit"]:hover {
    background-color: #314f65;
}
</style>

  
<nav>
  <a href="home.php"><img class="logo" src="logo.jpg" alt="logo"></a>
  <ul>
    <li><a id="registrati" href="registrazione_form.php">Registrati</a></li>
    <li><a id="login" href="login_form.php">Login</a></li>
  </ul> 
</nav>

<form id="myform" name="myform" class="regis_form" method="POST">
    <h2>Registrazione Utente</h2>
    <hr/>
    <div id="error"></div>

    <div>
        <label for="username">Username:</label>
        <input type="text" id="username" name="username" required>
    </div>
    <div>
        <label for="email">Email:</label>
        <input type="email" id="email" name="email" required>
    </div>
    <div>
        <label for="cellulare">Cellulare:</label>
        <input type="text" id="cellulare" name="cellulare" required>
    </div>
    <div>
        <label for="password">Password:</label>
        <input type="password" id="password" name="password" required>
    </div>
    <div>
        <label for="confirm_password">Conferma Password:</label>
        <input type="password" id="confirm_password" name="confirm_password" required>
    </div>
    <button type="submit">Registrati</button>  
</form>

<script>
    $(document).ready(function() {
        $('#myform').validate({
            rules: {
                username: {
                    required: true,
                    minlength: 5
                },
                email: {
                    required: true,
                    email: true
                },
                cellulare: {
                    required: true,
                    digits: true, // Accetta solo numeri interi
                    minlength: 10, // Lunghezza minima 10 caratteri
                    maxlength: 15 // Lunghezza massima 15 caratteri
                },
                password: {
                    required: true,
                    minlength: 6
                },
                confirm_password: {
                    required: true,
                    equalTo: '#password'
                }
            },
            messages: {
                username: {
                    required: 'Inserisci il tuo username',
                    minlength: 'L\'username deve contenere almeno 5 caratteri'
                },
                email: {
                    required: 'Inserisci il tuo indirizzo email',
                    email: 'Inserisci un indirizzo email valido'
                },
                cellulare: {
                    required: 'Inserisci il tuo numero di cellulare',
                    digits: 'Inserisci solo numeri interi',
                    minlength: 'Il numero di cellulare deve contenere almeno 10 cifre',
                    maxlength: 'Il numero di cellulare non può superare 15 cifre'
                },
                password: {
                    required: 'Inserisci una password',
                    minlength: 'La password deve contenere almeno 6 caratteri'
                },
                confirm_password: {
                    required: 'Conferma la password',
                    equalTo: 'Le password non corrispondono'
                }
            },
            submitHandler: function(form) {
                // Serializza i dati del modulo
                var formData = $(form).serialize();
                
                // Effettua la richiesta AJAX
                $.ajax({
                    type: 'POST',
                    url: 'registrazione.php',
                    data: formData,
                    dataType: 'json', // Imposta il tipo di dati che ci si aspetta di ricevere dal server
                    success: function(response) {
                        // Se la registrazione è riuscita
                        if (response.success) {
                            window.location.href = 'profilo_utente_form.php';
                        } else {
                            // Se la registrazione ha fallito, mostra un messaggio di errore
                            $('#error').html('<p class = "error">' + response.message + '</p>').show();
                        }
                    },
                    error: function(xhr, status, error) {
                        // Gestione degli errori della richiesta AJAX
                        console.error(xhr.responseText);
                        alert('Si è verificato un errore durante la richiesta AJAX.');
                    }
                });
                
                return false; // Evita il normale invio del modulo
            }
        });
    });

    // Aggiunta della funzione per il reindirizzamento
    $('#login').click(function() {
        window.location.href = "login_form.php";
    });
</script>
</body>
</html>
