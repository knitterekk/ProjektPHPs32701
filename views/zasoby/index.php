<?php
$GLOBALS['lang'] = $_SESSION['lang'] ?? 'pl';
$motywKlasa = ($_SESSION['user_motyw'] ?? 'light') === 'dark' ? 'dark-mode' : '';
$czyAdmin = (isset($_SESSION['user_rola']) && $_SESSION['user_rola'] === 'admin');

function budujLinkSortowaniaAdmina($kolumna, $obecneSort, $obecnyDir) {
    $nowyDir = ($obecneSort === $kolumna && $obecnyDir === 'ASC') ? 'DESC' : 'ASC';
    $parametry = $_GET;
    $parametry['sort'] = $kolumna;
    $parametry['dir'] = $nowyDir;
    return 'index.php?' . http_build_query($parametry);
}
?>
<!DOCTYPE html>
<html lang="<?php echo $GLOBALS['lang']; ?>">
<head>
    <meta charset="UTF-8">
    <title>Panel Administratora - Zarządzanie</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="<?php echo $motywKlasa; ?>">
<div class="nav">
    <div class="nav-links">
        <?php if ($czyAdmin): ?>
            <a href="index.php?strona=zasoby" class="text-orange"><strong>Zarządzanie Pokojami</strong></a>
        <?php endif; ?>
        <a href="index.php?strona=rezerwacje">System Rezerwacji</a>
        <a href="index.php?strona=opinie">💬 Opinie Gości</a>
    </div>
    <div class="nav-user">
        <a href="index.php?strona=zmien_motyw">🌓 Motyw</a>
        <span class="opacity-30">|</span>
        <span class="text-sm">Zalogowano: <strong class="text-blue"><?php echo htmlspecialchars(isset($_SESSION['user_email']) ? $_SESSION['user_email'] : 'Administrator'); ?></strong></span>
        <a href="index.php?strona=logout" class="text-red-bold">Wyloguj</a>
    </div>
</div>

<?php if (isset($_SESSION['flash_sukces'])): ?>
    <p class="success"><?php echo $_SESSION['flash_sukces']; unset($_SESSION['flash_sukces']); ?></p>
<?php endif; ?>

<h1>Panel Administratora - Zarządzanie Obiektem</h1>

<?php if ($czyAdmin && isset($statystyki) && $statystyki !== null): ?>
    <h2>Statystyki Systemu</h2>
    <div class="stats-grid">
        <div class="stats-box"><h3>Wszystkie rezerwacje</h3><p><?php echo $statystyki['lacznie'] ?? 0; ?></p></div>
        <div class="stats-box green"><h3>Opłacone w pełni</h3><p><?php echo $statystyki['oplacone'] ?? 0; ?></p></div>
        <div class="stats-box red"><h3>Nieopłacone (oczekujące)</h3><p><?php echo $statystyki['nieoplacone'] ?? 0; ?></p></div>
        <div class="stats-box purple"><h3>Suma przychodów</h3><p><?php echo number_format($statystyki['suma_przychodow'] ?? 0, 2, ',', ' '); ?> PLN</p></div>
    </div>
<?php endif; ?>

<?php if ($czyAdmin): ?>
    <div class="form-container">
        <h2><?php echo isset($zasobDoEdycji) && $zasobDoEdycji ? 'Edytuj pokój' : 'Dodaj nowy pokój'; ?></h2>
        <form action="index.php?strona=zasoby" method="POST">
            <input type="hidden" name="akcja" value="<?php echo isset($zasobDoEdycji) && $zasobDoEdycji ? 'edytuj' : 'dodaj'; ?>">
            <?php if (isset($zasobDoEdycji) && $zasobDoEdycji): ?>
                <input type="hidden" name="id" value="<?php echo $zasobDoEdycji['id']; ?>">
            <?php endif; ?>

            <label>Nazwa pokoju:</label>
            <input type="text" name="nazwa" required value="<?php echo isset($zasobDoEdycji) && $zasobDoEdycji ? htmlspecialchars($zasobDoEdycji['nazwa']) : ''; ?>">

            <label>Cena za dobę (PLN):</label>
            <input type="number" step="0.01" name="cena" required value="<?php echo isset($zasobDoEdycji) && $zasobDoEdycji ? htmlspecialchars($zasobDoEdycji['cena']) : '0.00'; ?>">

            <label>Udogodnienia:</label>
            <div class="udogodnienia-grid">
                <?php foreach($listaUdogodnien as $udogodnienie): ?>
                    <label>
                        <input type="checkbox" name="udogodnienia[]" value="<?php echo $udogodnienie['id']; ?>" <?php echo in_array($udogodnienie['id'], $aktywneUdogodnienia ?? []) ? 'checked' : ''; ?>>
                        <?php echo htmlspecialchars($udogodnienie['nazwa']); ?>
                    </label>
                <?php endforeach; ?>
            </div>

            <label>Opis dodatkowy:</label>
            <textarea name="opis" rows="4" required><?php echo isset($zasobDoEdycji) && $zasobDoEdycji ? htmlspecialchars($zasobDoEdycji['opis']) : ''; ?></textarea>

            <button type="submit" class="w-100"><?php echo isset($zasobDoEdycji) && $zasobDoEdycji ? 'Zapisz zmiany w pokoju' : 'Dodaj pokój do bazy'; ?></button>
        </form>
    </div>
<?php endif; ?>

<h2>Baza pokoi hotelowych</h2>
<div class="table-wrapper">
    <table>
        <thead>
        <tr>
            <th>ID</th><th>Pokój</th><th>Cena (doba)</th><th>Udogodnienia</th><th>Opis</th><th>Akcje</th>
        </tr>
        </thead>
        <tbody>
        <?php if (isset($wynik) && $wynik->rowCount() > 0): ?>
            <?php while ($rzad = $wynik->fetch(PDO::FETCH_ASSOC)): ?>
                <tr>
                    <td><?php echo htmlspecialchars($rzad['id']); ?></td>
                    <td><strong><?php echo htmlspecialchars($rzad['nazwa']); ?></strong></td>
                    <td><?php echo number_format($rzad['cena'], 2, ',', ' ') . ' PLN'; ?></td>
                    <td class="text-green-sm text-bold"><?php echo htmlspecialchars(isset($rzad['udogodnienia_tekst']) ? $rzad['udogodnienia_tekst'] : 'Brak'); ?></td>
                    <td><?php echo htmlspecialchars($rzad['opis']); ?></td>
                    <td><a href="index.php?strona=zasoby&edytuj=<?php echo $rzad['id']; ?>" class="btn-action btn-edycja">Edytuj</a></td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="6">Brak pokoi w bazie danych.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($czyAdmin && isset($wszystkieRezerwacje) && $wszystkieRezerwacje !== null): ?>
    <h2 class="mt-40">Historia i zarządzanie rezerwacjami</h2>

    <form action="index.php" method="GET" class="filter-box">
        <input type="hidden" name="strona" value="zasoby">
        <div>
            <label>Szukaj pełnotekstowo (pokój, email):</label>
            <input type="text" name="szukaj_tekst" value="<?php echo htmlspecialchars($szukajTekst ?? ''); ?>" placeholder="Wpisz fragment...">
        </div>
        <div>
            <label>Filtruj po ID rezerwacji:</label>
            <input type="number" name="szukaj_id" value="<?php echo htmlspecialchars($szukajId ?? ''); ?>" placeholder="np. 12">
        </div>
        <div>
            <label>Filtruj po dacie:</label>
            <input type="date" name="szukaj_data" value="<?php echo htmlspecialchars($szukajData ?? ''); ?>">
        </div>
        <button type="submit" class="btn-padding">Filtruj wyniki</button>
        <a href="index.php?strona=zasoby" class="btn-link btn-padding-center" style="display: flex; align-items: center;">Reset</a>

        <?php
        $parametryEksportuAdmin = $_GET;
        $parametryEksportuAdmin['eksport'] = 'csv';
        $linkEksportuAdmin = 'index.php?' . http_build_query($parametryEksportuAdmin);
        ?>
        <a href="<?php echo $linkEksportuAdmin; ?>" class="btn-action btn-oplac btn-export">📥 Raport CSV</a>
    </form>

    <div class="table-wrapper">
        <table>
            <thead>
            <tr>
                <th><a href="<?php echo budujLinkSortowaniaAdmina('id', $sort ?? 'data_od', $dir ?? 'ASC'); ?>" class="th-sort">ID <?php echo ($sort ?? 'data_od') === 'id' ? (($dir ?? 'ASC') === 'ASC' ? '▲' : '▼') : ''; ?></a></th>
                <th><a href="<?php echo budujLinkSortowaniaAdmina('zasob_nazwa', $sort ?? 'data_od', $dir ?? 'ASC'); ?>" class="th-sort">Pokój <?php echo ($sort ?? 'data_od') === 'zasob_nazwa' ? (($dir ?? 'ASC') === 'ASC' ? '▲' : '▼') : ''; ?></a></th>
                <th><a href="<?php echo budujLinkSortowaniaAdmina('uzytkownik_email', $sort ?? 'data_od', $dir ?? 'ASC'); ?>" class="th-sort">Email Gościa <?php echo ($sort ?? 'data_od') === 'uzytkownik_email' ? (($dir ?? 'ASC') === 'ASC' ? '▲' : '▼') : ''; ?></a></th>
                <th><a href="<?php echo budujLinkSortowaniaAdmina('data_od', $sort ?? 'data_od', $dir ?? 'ASC'); ?>" class="th-sort">Termin <?php echo ($sort ?? 'data_od') === 'data_od' ? (($dir ?? 'ASC') === 'ASC' ? '▲' : '▼') : ''; ?></a></th>
                <th><a href="<?php echo budujLinkSortowaniaAdmina('kwota', $sort ?? 'data_od', $dir ?? 'ASC'); ?>" class="th-sort">Rozliczenie <?php echo ($sort ?? 'data_od') === 'kwota' ? (($dir ?? 'ASC') === 'ASC' ? '▲' : '▼') : ''; ?></a></th>
                <th>Status</th>
                <th>Akcje admina</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($wszystkieRezerwacje->rowCount() > 0): ?>
                <?php while ($r = $wszystkieRezerwacje->fetch(PDO::FETCH_ASSOC)):
                    $kwota = $r['kwota'];
                    $wplacono = $r['kwota_wplacona'];
                    $brakuje = $kwota - $wplacono;
                    ?>
                    <tr>
                        <td><?php echo $r['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($r['zasob_nazwa']); ?></strong></td>
                        <td><?php echo htmlspecialchars($r['uzytkownik_email']); ?></td>
                        <td>
                            Od: <?php echo explode(' ', $r['data_od'])[0]; ?><br>
                            Do: <?php echo explode(' ', $r['data_do'])[0]; ?>
                        </td>
                        <td>
                            Całość: <strong><?php echo number_format($kwota, 2, ',', ' '); ?> PLN</strong><br>
                            <span class="text-green-sm">Wpłacono: <?php echo number_format($wplacono, 2, ',', ' '); ?> PLN</span>
                        </td>
                        <td class="text-sm">
                            <strong>
                                <?php
                                if ($wplacono >= $kwota) echo '<span class="text-success">✔ Opłacone</span>';
                                elseif ($wplacono >= ($kwota * 0.3)) echo '<span class="text-warning">⏳ Depozyt</span>';
                                else echo '<span class="text-danger">❌ Oczekuje</span>';
                                ?>
                            </strong>
                        </td>
                        <td>
                            <?php if ($brakuje > 0): ?>
                                <form action="index.php?strona=zasoby" method="POST" class="mb-5">
                                    <input type="hidden" name="akcja" value="oplac_rezerwacje">
                                    <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                    <button type="submit" class="btn-action btn-oplac">Opłać (<?php echo number_format($brakuje, 2); ?>)</button>
                                </form>
                            <?php endif; ?>

                            <form action="index.php?strona=rezerwacje" method="POST" class="m-0">
                                <input type="hidden" name="akcja" value="usun">
                                <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                <button type="submit" class="btn-action btn-anuluj" onclick="return confirm('Odwołać tę rezerwację jako administrator? Operacji nie można cofnąć!');">Odwołaj rezerwację</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="7">Brak rezerwacji pasujących do wyszukiwania.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</body>
</html>