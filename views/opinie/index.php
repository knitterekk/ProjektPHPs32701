<?php
$GLOBALS['lang'] = $_SESSION['lang'] ?? 'pl';

$GLOBALS['t_opinie'] = [
    'pl' => [
        'tytul' => 'Księga Opinii', 'zakladka_opinie' => '💬 Opinie Gości',
        'zarzadzanie' => 'Zarządzanie Pokojami', 'motyw' => '🌓 Motyw',
        'powrot' => 'Powrót do Rezerwacji', 'wyloguj' => 'Wyloguj'
    ],
    'en' => [
        'tytul' => 'Guestbook', 'zakladka_opinie' => '💬 Guest Reviews',
        'zarzadzanie' => 'Room Management', 'motyw' => '🌓 Theme',
        'powrot' => 'Back to Reservations', 'wyloguj' => 'Logout'
    ]
];

if (!function_exists('__o')) {
    function __o($key) {
        return $GLOBALS['t_opinie'][$GLOBALS['lang']][$key] ?? $key;
    }
}

$motywKlasa = ($_SESSION['user_motyw'] ?? 'light') === 'dark' ? 'dark-mode' : '';
$uzytkId = $_SESSION['user_id'] ?? null;
$czyAdmin = (isset($_SESSION['user_rola']) && $_SESSION['user_rola'] === 'admin');

$pokoje = [];
if (isset($opinieResult) && $opinieResult->rowCount() > 0) {
    while ($o = $opinieResult->fetch(PDO::FETCH_ASSOC)) {
        $pokoje[$o['zasob_id']]['nazwa'] = $o['pokoj_nazwa'];
        $pokoje[$o['zasob_id']]['lista'][] = $o;
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $GLOBALS['lang']; ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo __o('tytul'); ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="<?php echo $motywKlasa; ?>">
<div class="nav">
    <div class="nav-links">
        <?php if ($czyAdmin): ?>
            <a href="index.php?strona=zasoby"><?php echo __o('zarzadzanie'); ?></a>
        <?php endif; ?>
        <a href="index.php?strona=rezerwacje"><?php echo __o('powrot'); ?></a>
        <a href="index.php?strona=opinie" class="text-orange"><strong><?php echo __o('zakladka_opinie'); ?></strong></a>
    </div>
    <div class="nav-user">
        <a href="index.php?strona=zmien_motyw"><?php echo __o('motyw'); ?></a>
        <span class="opacity-30">|</span>
        <a href="index.php?strona=opinie&zmien_jezyk=pl">🇵🇱 PL</a>
        <a href="index.php?strona=opinie&zmien_jezyk=en">🇬🇧 EN</a>
        <span class="opacity-30">|</span>
        <span>Zalogowano: <strong class="text-blue"><?php echo htmlspecialchars(isset($_SESSION['user_email']) ? $_SESSION['user_email'] : 'Użytkownik'); ?></strong></span>
        <a href="index.php?strona=logout" class="text-red-bold"><?php echo __o('wyloguj'); ?></a>
    </div>
</div>

<h1><?php echo __o('tytul'); ?></h1>

<?php if (isset($_SESSION['flash_sukces'])): ?>
    <p class="success"><?php echo $_SESSION['flash_sukces']; unset($_SESSION['flash_sukces']); ?></p>
<?php endif; ?>

<div class="max-w-800 mt-25">
    <?php if (!empty($pokoje)): ?>
        <?php foreach ($pokoje as $zasobId => $danePokoju):
            $oceny = array_column($danePokoju['lista'], 'ocena');
            $srednia = array_sum($oceny) / count($oceny);
            ?>
            <div class="mb-40">

                <div class="room-header">
                    <h2>Pokój: <?php echo htmlspecialchars($danePokoju['nazwa']); ?></h2>
                    <span class="font-bold-lg">
                            Średnia ocen: ⭐ <?php echo number_format($srednia, 2); ?>
                        </span>
                </div>

                <?php foreach ($danePokoju['lista'] as $o): ?>
                    <div class="opinie-card">
                        <div class="flex-between-center mb-10">
                            <span class="opacity-80-sm">Wystawił: <strong><?php echo htmlspecialchars($o['email']); ?></strong></span>
                            <div class="stars">
                                <?php for ($i = 1; $i <= 5; $i++) echo $i <= $o['ocena'] ? '★' : '☆'; ?>
                                <span class="text-sm">(<?php echo $o['ocena']; ?>/5)</span>
                            </div>
                        </div>

                        <p class="italic-lh">"<?php echo htmlspecialchars($o['komentarz']); ?>"</p>
                        <small class="opacity-50-sm">Dodano: <?php echo $o['data_dodania']; ?></small>

                        <?php if ($o['uzytkownik_id'] == $uzytkId || $czyAdmin): ?>
                            <div class="flex-gap-10">
                                <?php if ($o['uzytkownik_id'] == $uzytkId): ?>
                                    <button class="btn-action-opinion btn-edit" onclick="document.getElementById('edit-box-<?php echo $o['id']; ?>').style.display='block';">Edytuj opinię</button>
                                <?php endif; ?>

                                <form action="index.php?strona=opinie" method="POST" class="m-0">
                                    <input type="hidden" name="akcja" value="usun_opinie">
                                    <input type="hidden" name="id" value="<?php echo $o['id']; ?>">
                                    <button type="submit" class="btn-action-opinion btn-delete" onclick="return confirm('Trwale usunąć ten wpis?');">Usuń</button>
                                </form>
                            </div>

                            <?php if ($o['uzytkownik_id'] == $uzytkId): ?>
                                <div id="edit-box-<?php echo $o['id']; ?>" class="edit-box">
                                    <form action="index.php?strona=opinie" method="POST">
                                        <input type="hidden" name="akcja" value="edytuj_opinie">
                                        <input type="hidden" name="id" value="<?php echo $o['id']; ?>">

                                        <label class="label-sm-bold">Zmień ocenę:</label><br>
                                        <select name="ocena" class="select-edit">
                                            <?php for($i=5; $i>=1; $i--) echo "<option value='$i' ".($o['ocena']==$i?'selected':'').">$i ⭐</option>"; ?>
                                        </select><br>

                                        <label class="label-sm-bold">Popraw treść:</label><br>
                                        <input type="text" name="komentarz" value="<?php echo htmlspecialchars($o['komentarz']); ?>" required class="input-edit">

                                        <button type="submit" class="btn-action-opinion btn-save-green">Zapisz zmiany</button>
                                        <button type="button" class="btn-action-opinion btn-delete" onclick="document.getElementById('edit-box-<?php echo $o['id']; ?>').style.display='none';">Anuluj</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>Brak opinii gości dla przypisanych pokoi.</p>
    <?php endif; ?>
</div>
</body>
</html>