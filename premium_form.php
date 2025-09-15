<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrazione Premium</title>
    <link rel="stylesheet" href="default.css" type="text/css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/jquery.validation/1.16.0/jquery.validate.min.js"></script>
    <script src="https://cdn.jsdelivr.net/jquery.validation/1.16.0/additional-methods.min.js"></script>
</head>
<body>
<nav>
    <a href="home.php"><img class="logo" src="logo.jpg" alt="logo"></a>
    <ul>
        <li><a href="profilo_utente_form.php">Profilo</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul> 
</nav>


<main>
    <form id="registration-form">
        <h2>Registrazione Premium</h2>
        <hr/>
        <div id="error"></div>

        <div class="form-group">
            <label for="credit-card">Numero di carta di credito:</label>
            <input type="text" id="credit-card" name="credit-card" required>
        </div>

        <div class="form-group">
            <label for="expiration-date">Data di scadenza (MM/YY):</label>
            <input type="text" id="expiration-date" name="expiration-date" required>
        </div>

        <div class="form-group">
            <label for="cvv">CVV:</label>
            <input type="text" id="cvv" name="cvv" required>
        </div>

        <button type="submit">Registrati</button>
    </form>
</main>

<script>
$(document).ready(function() {
    $("#registration-form").validate({
        rules: {
            "credit-card": {
                required: true,
                pattern: /^(\d{4}[- ]){3}\d{4}|\d{16}$/
            },
            "expiration-date": {
                required: true,
                pattern: /^\d{2}\/\d{2}$/
            },
            "cvv": {
                required: true,
                digits: true,
                minlength: 3,
                maxlength: 3
            }
        },
        messages: {
            "credit-card": "Inserisci un numero di carta di credito valido",
            "expiration-date": "Inserisci una data di scadenza valida (MM/YY)",
            "cvv": "Inserisci un CVV valido (3 cifre)"
        },
        submitHandler: function(form) {
            $.ajax({
                url: 'premium.php',
                type: 'POST',
                data: $(form).serialize(),
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        window.location.href = 'profilo_utente_form.php';
                    } else {
                        $("#error").text(response.message);
                    }
                },
                error: function(xhr, status, error) {
                    $("#error").text("Errore durante l'invio dei dati: " + error);
                }
            });
        },
        errorPlacement: function(error, element) {
            error.appendTo("#error");
        }
    });
});
</script>

</body>
</html>
