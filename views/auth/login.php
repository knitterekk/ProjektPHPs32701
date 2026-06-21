<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logowanie - System Rezerwacji</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-body">
<div class="form-box">
    <h2 class="text-center mt-0">Logowanie do systemu</h2>

    <?php if (isset($_SESSION['flash_sukces'])): ?>
        <p class="success"><?php echo $_SESSION['flash_sukces']; unset($_SESSION['flash_sukces']); ?></p>
    <?php endif; ?>

    <?php if (!empty($blad)): ?>
        <p class="error"><?php echo $blad; ?></p>
    <?php endif; ?>

    <form action="index.php?strona=login" method="POST">
        <label>Adres E-mail:</label>
        <input type="email" name="email" required placeholder="jan.kowalski@wp.pl">

        <label>Hasło:</label>
        <input type="password" name="haslo" required placeholder="••••••••">

        <button type="submit" class="btn-block-lg">Zaloguj się</button>
    </form>

    <p class="text-center mt-25 text-sm">
        Nie masz jeszcze konta? <br>
        <a href="index.php?strona=rejestracja" class="link-bold-blue">Zarejestruj się tutaj</a>
    </p>
</div>
</body>
</html>