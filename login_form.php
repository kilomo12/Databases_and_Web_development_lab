<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Utente</title>
    <link rel="stylesheet" href="default.css" type="text/css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.2/jquery.validate.min.js"></script>
</head>
<body>

<style>
/* Stile generale del modulo */
form.login_form {
    width: 300px;
    margin: 0 auto;
    padding: 20px;
    border: 1px solid #ccc;
    border-radius: 5px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    background-color: #f9f9f9;
}

/* Stile per il titolo */
form.login_form h2 {
    text-align: center;
    color: #333;
}

/* Stile per la linea di divisione */
form.login_form hr {
    margin: 20px 0;
    border: 0;
    border-top: 1px solid #ccc;
}

/* Stile per il messaggio di errore */
form.login_form #error {
    color: red;
    font-size: 14px;
    margin-bottom: 10px;
    display: none;
}

/* Stile per le etichette */
form.login_form label {
    display: block;
    font-weight: bold;
    margin-bottom: 5px;
    color: #333;
}

/* Stile per gli input */
form.login_form input[type="text"],
form.login_form input[type="password"] {
    width: calc(100% - 22px);
    padding: 10px;
    margin-bottom: 15px;
    border: 1px solid #ccc;
    border-radius: 3px;
    box-sizing: border-box;
}

/* Stile per il pulsante di invio */
form.login_form button[type="submit"] {
    width: 100%;
    padding: 10px;
    background-color: #007bff;
    border: none;
    border-radius: 3px;
    color: white;
    font-size: 16px;
    cursor: pointer;
    transition: background-color 0.3s ease;
}

/* Effetto hover sul pulsante di invio */
form.login_form button[type="submit"]:hover {
    background-color: #0056b3;
}
</style>


<nav>
  <a href="home.php"><img class="logo" src="logo.jpg" alt="logo"></a>
  <ul>
    <li><a id="registrati" href="registrazione_form.php">Registrati</a></li>
  </ul>
</nav>
<form id="loginForm" class="login_form" method="POST">
    <h2>Login Utente</h2>
    <hr/>
    <div id="error"></div>

    <label for="login_username">Username:</label>
    <input type="text" id="login_username" name="username" required><br>

    <label for="login_password">Password:</label>
    <input type="password" id="login_password" name="password" required><br>

    <button type="submit" id="loginBtn">Login</button>
</form>

<script>
    $(document).ready(function() {
        
        $('#loginForm').validate({
            rules: {
                username: {
                    required: true
                },
                password: {
                    required: true
                }
            },
            messages: {
                username: {
                    required: 'Inserisci il tuo username'
                },
                password: {
                    required: 'Inserisci la tua password'
                }
            },
            errorPlacement: function(error, element) {
                error.appendTo($('#error'));
            },
            
            submitHandler: function(form) {
                var formData = $(form).serialize();
                $.ajax({
                    type: 'POST',
                    url: 'login.php',
                    data: formData,
                    dataType: 'json', 
                    success: function(response) {
                        if (response.success) { 
                            $("#loginBtn").html('<img src="Bouncing_rotation.gif" width="50" height="50" alt="carica"/> ');
                            setTimeout(function() {
                                window.location.href = 'profilo_utente_form.php'; 
                            }, 4000);
                        } else {
                            $('#error').html('<p class="error">' + response.message + '</p>').show();
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error(xhr.responseText);
                        alert('Si è verificato un errore durante la richiesta AJAX.');
                    }
                });
                return false;
            }
        });
    });
</script>

</body>
</html>
