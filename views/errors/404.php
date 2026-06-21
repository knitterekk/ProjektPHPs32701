<?php
$motywKlasa = ($_SESSION['user_motyw'] ?? 'light') === 'dark' ? 'dark-mode' : '';
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Błąd 404 - Nie znaleziono</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="<?php echo $motywKlasa; ?>">
<div class="error-container error-404">
    <h1 class="error-code code-404">404</h1>
    <h2 class="error-title">Strona nie została znaleziona</h2>
    <p class="error-msg">Przepraszamy, ale zasób, którego szukasz, nie istnieje, został przeniesiony lub wpisałeś zły adres URL.</p>
    <a href="index.php?strona=rezerwacje" class="btn-home">Wróć do Systemu Rezerwacji</a>
</div>
</body>
</html>