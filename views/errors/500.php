<?php
$motywKlasa = ($_SESSION['user_motyw'] ?? 'light') === 'dark' ? 'dark-mode' : '';
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Błąd 500 - Błąd Serwera</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="<?php echo $motywKlasa; ?>">
<div class="error-container error-500">
    <h1 class="error-code code-500">500</h1>
    <h2 class="error-title">Wewnętrzny Błąd Serwera</h2>
    <p class="error-msg">Oj! Coś poszło nie tak po stronie serwera (np. przerwa w działaniu bazy danych). Problem został odnotowany w logach, a administrator pracuje nad jego rozwiązaniem.</p>
    <a href="index.php?strona=login" class="btn-home">Zaloguj się ponownie</a>
</div>
</body>
</html>