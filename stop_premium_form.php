<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancellazione Premium</title>
    <link rel="stylesheet" href="default.css" type="text/css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/jquery.validation/1.16.0/jquery.validate.min.js"></script>
    <script src="https://cdn.jsdelivr.net/jquery.validation/1.16.0/additional-methods.min.js"></script>
</head>
<body>

<style>
/* Stile generale del modulo */
form#cancella_premiumForm {
    width: 300px;
    margin: 20px auto;
    padding: 20px;
    border: 1px solid #ccc;
    border-radius: 5px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    background-color: #f9f9f9;
}

/* Stile per il titolo */
form#cancella_premiumForm h2 {
    text-align: center;
    color: #333;
}

/* Stile per la linea di divisione */
form#cancella_premiumForm hr {
    margin: 20px 0;
    border: 0;
    border-top: 1px solid #ccc;
}

/* Stile per il messaggio di errore */
form#cancella_premiumForm #error {
    color: red;
    font-size: 14px;
    margin-bottom: 10px;
    display: none;
}

/* Stile per le etichette */
form#cancella_premiumForm label {
    display: block;
    font-weight: bold;
    margin-bottom: 5px;
    color: #333;
}

/* Stile per gli input di testo e password */
form#cancella_premiumForm input[type="text"],
form#cancella_premiumForm input[type="password"] {
    width: calc(100% - 22px);
    padding: 10px;
    margin-bottom: 15px;
    border: 1px solid #ccc;
    border-radius: 3px;
    box-sizing: border-box;
}

/* Stile per il pulsante di invio */
form#cancella_premiumForm button[type="submit"] {
    width: 100%;
    padding: 10px;
    background-color: #d9534f;
    border: none;
    border-radius: 3px;
    color: white;
    font-size: 16px;
    cursor: pointer;
    transition: background-color 0.3s ease;
}

/* Effetto hover sul pulsante di invio */
form#cancella_premiumForm button[type="submit"]:hover {
    background-color: #c9302c;
}
</style>


<nav>
    <a href="home.php"><img class="logo" src="logo.jpg" alt="logo"></a>
    <ul>
        <li><a href="profilo_utente_form.php">Profilo</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul> 
</nav>


<form id="cancella_premiumForm" method="POST">
    <h2>Cancellazione Premium</h2>
    <hr/>
    <div id="error"></div>

    <label for="login_username">Username:</label>
    <input type="text" id="login_username" name="username" required><br>

    <label for="login_password">Password:</label>
    <input type="password" id="login_password" name="password" required><br>

    <button type="submit" id="loginBtn">cancella</button>
</form>

<script>
    $(document).ready(function() {
        $('#cancella_premiumForm').validate({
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
                    url: 'stop_premium.php',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            window.location.href = 'profilo_utente_form.php';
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

