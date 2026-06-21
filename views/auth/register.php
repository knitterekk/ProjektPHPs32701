<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rejestracja - System Rezerwacji</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-body">
<div class="form-box">
    <h2 class="text-center mt-0">Załóż nowe konto</h2>

    <?php if (!empty($blad)): ?>
        <p class="error"><?php echo $blad; ?></p>
    <?php endif; ?>

    <form action="index.php?strona=rejestracja" method="POST">
        <label>Adres E-mail:</label>
        <input type="email" name="email" required placeholder="Twój e-mail">

        <label>Hasło:</label>
        <input type="password" name="haslo" required placeholder="Wpisz bezpieczne hasło">

        <label>Powtórz hasło:</label>
        <input type="password" name="haslo2" required placeholder="Potwierdź hasło">

        <button type="submit" class="btn-block-green">Utwórz darmowe konto</button>
    </form>

    <p class="text-center mt-25 text-sm">
        Posiadasz już u nas konto? <br>
        <a href="index.php?strona=login" class="link-bold-blue">Zaloguj się</a>
    </p>
</div>
</body>
</html>