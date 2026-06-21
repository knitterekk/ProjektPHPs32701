<?php
$GLOBALS['lang'] = isset($_SESSION['lang']) ? $_SESSION['lang'] : 'pl';

if (!function_exists('__')) {
    function __($key) {
        return isset($GLOBALS['t'][$key]) ? $GLOBALS['t'][$key] : $key;
    }
}

$motywKlasa = (isset($_SESSION['user_motyw']) ? $_SESSION['user_motyw'] : 'light') === 'dark' ? 'dark-mode' : '';

function budujLinkSortowania($kolumna, $obecneSort, $obecnyDir) {
    $nowyDir = ($obecneSort === $kolumna && $obecnyDir === 'ASC') ? 'DESC' : 'ASC';
    $parametry = $_GET;
    $parametry['sort'] = $kolumna;
    $parametry['dir'] = $nowyDir;
    $parametry['p'] = 1;
    return 'index.php?' . http_build_query($parametry);
}
?>
<!DOCTYPE html>
<html lang="<?php echo $GLOBALS['lang']; ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo __('tytul'); ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <?php if($GLOBALS['lang'] == 'pl'): ?>
        <script src="https://npmcdn.com/flatpickr/dist/l10n/pl.js"></script>
    <?php endif; ?>
</head>
<body class="<?php echo $motywKlasa; ?>">
<div class="nav">
    <div class="nav-links">
        <?php if ($czyAdmin): ?>
            <a href="index.php?strona=zasoby"><?php echo __('zarzadzanie'); ?></a>
        <?php endif; ?>
        <a href="index.php?strona=rezerwacje" class="text-lg"><strong><?php echo __('tytul'); ?></strong></a>
        <a href="index.php?strona=opinie" class="text-orange"><strong><?php echo __('zakladka_opinie'); ?></strong></a>
    </div>
    <div class="nav-user">
        <a href="index.php?strona=zmien_motyw"><?php echo __('motyw'); ?></a>
        <span class="opacity-30">|</span>
        <a href="index.php?strona=rezerwacje&zmien_jezyk=pl">🇵🇱 PL</a>
        <a href="index.php?strona=rezerwacje&zmien_jezyk=en">🇬🇧 EN</a>
        <span class="opacity-30">|</span>
        <span>Zalogowano: <strong class="text-blue"><?php echo htmlspecialchars(isset($_SESSION['user_email']) ? $_SESSION['user_email'] : 'Użytkownik'); ?></strong></span>
        <a href="index.php?strona=logout" class="text-red-bold"><?php echo __('wyloguj'); ?></a>
    </div>
</div>

<?php if (!empty($powiadomieniaKolejki)): ?>
    <div class="alert-success-queue">
        <strong class="alert-title">🎉 Zwolnił się termin z Twojej listy oczekujących!</strong>
        <ul class="alert-list">
            <?php foreach($powiadomieniaKolejki as $pow): ?>
                <li>Pokój <strong><?php echo htmlspecialchars($pow['zasob_nazwa']); ?></strong> w terminie <strong><?php echo explode(' ', $pow['data_od'])[0]; ?> do <?php echo explode(' ', $pow['data_do'])[0]; ?></strong> jest teraz wolny.</li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['flash_sukces'])): ?>
    <p class="success"><?php echo $_SESSION['flash_sukces']; unset($_SESSION['flash_sukces']); ?></p>
<?php endif; ?>

<h1><?php echo __('tytul'); ?></h1>

<div class="flex-container">

    <div class="form-container form-side">
        <h2><?php echo $rezerwacjaDoEdycji ? 'Edytuj daty' : __('rezerwuj_pobyt'); ?></h2>

        <?php if ($blad): ?>
            <p class="error"><?php echo $blad; ?></p>
        <?php endif; ?>

        <form action="index.php?strona=rezerwacje" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="akcja" value="<?php echo $rezerwacjaDoEdycji ? 'edytuj' : 'dodaj'; ?>">

            <?php if ($rezerwacjaDoEdycji): ?>
                <input type="hidden" name="id" value="<?php echo $rezerwacjaDoEdycji['id']; ?>">
            <?php endif; ?>

            <label><?php echo __('wybierz_pokoj'); ?>:</label>
            <select name="zasob_id" id="wyborZasobu" required>
                <option value="">-- Wybierz --</option>
                <?php foreach ($zasobyList as $z): ?>
                    <option value="<?php echo $z['id']; ?>" <?php echo (isset($zachowaneDane['zasob_id']) && $zachowaneDane['zasob_id'] == $z['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($z['nazwa']) . ' (' . number_format($z['cena'], 2, ',', ' ') . ' PLN) - ⭐ ' . number_format($z['srednia_ocen'], 1); ?>
                        <?php echo !empty($z['udogodnienia_tekst']) ? ' | ' . htmlspecialchars($z['udogodnienia_tekst']) : ''; ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div class="checkbox-container mb-15">
                <input type="checkbox" id="trybKolejki">
                <label for="trybKolejki">Odblokuj terminy (Zapisz do kolejki)</label>
            </div>

            <label><?php echo __('zameldowanie'); ?>:</label>
            <input type="text" id="data_od" name="data_od" required value="<?php echo htmlspecialchars(isset($zachowaneDane['data_od']) ? $zachowaneDane['data_od'] : ''); ?>" placeholder="Wybierz datę...">

            <label><?php echo __('wymeldowanie'); ?>:</label>
            <input type="text" id="data_do" name="data_do" required value="<?php echo htmlspecialchars(isset($zachowaneDane['data_do']) ? $zachowaneDane['data_do'] : ''); ?>" placeholder="Wybierz datę...">

            <?php if (!$rezerwacjaDoEdycji): ?>
                <label class="label-orange"><?php echo __('kod_rab'); ?>:</label>
                <input type="text" name="kod_rabatowy" placeholder="Wpisz np. START10">

                <label>Załącznik (np. PDF z potwierdzeniem):</label>
                <input type="file" name="zalacznik" accept=".pdf,.jpg,.jpeg,.png" class="input-file">
            <?php endif; ?>

            <button type="submit" class="w-100" id="submitBtn"><?php echo __('btn_rezerwuj'); ?></button>
        </form>
    </div>

    <div class="flex-grow-1">
        <h2><?php echo __('moje_pobyty'); ?></h2>

        <form action="index.php" method="GET" class="filter-box">
            <input type="hidden" name="strona" value="rezerwacje">
            <div>
                <label>Szukaj pełnotekstowo (pokój):</label>
                <input type="text" name="szukaj_tekst" value="<?php echo htmlspecialchars($szukajTekst); ?>" placeholder="Wpisz fragment nazwy...">
            </div>
            <div>
                <label>Filtruj po ID rezerwacji:</label>
                <input type="number" name="szukaj_id" value="<?php echo htmlspecialchars($szukajId); ?>" placeholder="np. 12">
            </div>
            <div>
                <label>Filtruj po dacie (od/do):</label>
                <input type="date" name="szukaj_data" value="<?php echo htmlspecialchars($szukajData); ?>">
            </div>
            <button type="submit" class="btn-padding">Filtruj</button>
            <a href="index.php?strona=rezerwacje" class="btn-link btn-padding-center">Reset</a>

            <?php
            $parametryEksportu = $_GET;
            $parametryEksportu['eksport'] = 'csv';
            $linkEksportu = 'index.php?' . http_build_query($parametryEksportu);
            ?>
            <a href="<?php echo $linkEksportu; ?>" class="btn-action btn-oplac btn-export">📥 CSV</a>
        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th><a href="<?php echo budujLinkSortowania('id', $sort, $dir); ?>" class="th-sort">ID <?php echo $sort === 'id' ? ($dir === 'ASC' ? '▲' : '▼') : ''; ?></a></th>
                    <th><a href="<?php echo budujLinkSortowania('zasob_nazwa', $sort, $dir); ?>" class="th-sort">Pokój <?php echo $sort === 'zasob_nazwa' ? ($dir === 'ASC' ? '▲' : '▼') : ''; ?></a></th>
                    <th><a href="<?php echo budujLinkSortowania('data_od', $sort, $dir); ?>" class="th-sort">Od <?php echo $sort === 'data_od' ? ($dir === 'ASC' ? '▲' : '▼') : ''; ?></a></th>
                    <th><a href="<?php echo budujLinkSortowania('data_do', $sort, $dir); ?>" class="th-sort">Do <?php echo $sort === 'data_do' ? ($dir === 'ASC' ? '▲' : '▼') : ''; ?></a></th>
                    <th><a href="<?php echo budujLinkSortowania('kwota', $sort, $dir); ?>" class="th-sort">Rozliczenie <?php echo $sort === 'kwota' ? ($dir === 'ASC' ? '▲' : '▼') : ''; ?></a></th>
                    <th>Status i Akcje</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($rezerwacje && $rezerwacje->rowCount() > 0): ?>
                    <?php while ($r = $rezerwacje->fetch(PDO::FETCH_ASSOC)):
                        $kwota = $r['kwota'];
                        $wplacono = $r['kwota_wplacona'];
                        $brakuje_calosc = $kwota - $wplacono;
                        $brakuje_zadatek = ($kwota * 0.3) - $wplacono;
                        ?>
                        <tr>
                            <td><?php echo $r['id']; ?></td>
                            <td><?php echo htmlspecialchars($r['zasob_nazwa']); ?></td>
                            <td><?php echo $r['data_od']; ?></td>
                            <td><?php echo $r['data_do']; ?></td>
                            <td>
                                <strong>Całość: <?php echo number_format($kwota, 2, ',', ' '); ?> PLN</strong><br>
                                <span class="text-green-sm">Wpłacono: <?php echo number_format($wplacono, 2, ',', ' '); ?> PLN</span><br>
                                <?php if ($brakuje_zadatek > 0): ?>
                                    <span class="text-red-sm">Wymagany zadatek: <?php echo number_format($brakuje_zadatek, 2, ',', ' '); ?> PLN</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="status-box">
                                    <strong>
                                        <?php
                                        if ($wplacono >= $kwota) echo '<span class="text-success">✔ Opłacone w pełni</span>';
                                        elseif ($wplacono >= ($kwota*0.3)) echo '<span class="text-warning">⏳ Zadatek wpłacony</span>';
                                        else echo '<span class="text-danger">❌ Brak wpłaty</span>';
                                        ?>
                                    </strong>
                                </div>

                                <div class="action-buttons">
                                    <?php if ($brakuje_calosc > 0): ?>
                                        <?php if ($brakuje_zadatek > 0): ?>
                                            <form action="index.php?strona=rezerwacje" method="POST">
                                                <input type="hidden" name="akcja" value="oplac_depozyt"><input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                                <button type="submit" class="btn-action btn-depozyt">Opłać zadatek</button>
                                            </form>
                                        <?php endif; ?>
                                        <form action="index.php?strona=rezerwacje" method="POST">
                                            <input type="hidden" name="akcja" value="oplac_calosc"><input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                            <button type="submit" class="btn-action btn-oplac">Opłać resztę</button>
                                        </form>
                                    <?php endif; ?>

                                    <a href="index.php?strona=rezerwacje&edytuj=<?php echo $r['id']; ?>" class="btn-action btn-edycja">Edytuj daty</a>
                                    <form action="index.php?strona=rezerwacje" method="POST">
                                        <input type="hidden" name="akcja" value="usun">
                                        <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                        <button type="submit" class="btn-action btn-anuluj">Anuluj</button>
                                    </form>
                                </div>

                                <div class="file-section">
                                    <?php if (!empty($r['plik_sciezka']) && file_exists($r['plik_sciezka'])): ?>
                                        <div class="mb-5">
                                            <a href="<?php echo htmlspecialchars($r['plik_sciezka']); ?>" target="_blank" class="link-file">📄 Zobacz załączony plik</a>
                                        </div>
                                    <?php endif; ?>
                                    <form action="index.php?strona=rezerwacje" method="POST" enctype="multipart/form-data" class="file-form">
                                        <input type="hidden" name="akcja" value="wgraj_plik">
                                        <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                        <input type="file" name="nowy_zalacznik" required accept=".pdf,.jpg,.png" class="file-input-sm">
                                        <button type="submit" class="btn-upload">Wyślij plik</button>
                                    </form>
                                </div>

                                <?php if ($wplacono >= $kwota): ?>
                                    <?php if ($r['opinia_wystawiona'] == 1): ?>
                                        <div class="opinion-success">
                                            <strong>✔ Opinia dodana pomyślnie</strong>
                                        </div>
                                    <?php else: ?>
                                        <form action="index.php?strona=rezerwacje" method="POST" class="opinion-form">
                                            <input type="hidden" name="akcja" value="dodaj_opinie">
                                            <input type="hidden" name="id" value="<?php echo $r['id']; ?>">
                                            <select name="ocena" class="select-sm">
                                                <option value="5">5 ⭐</option><option value="4">4 ⭐</option><option value="3">3 ⭐</option><option value="2">2 ⭐</option><option value="1">1 ⭐</option>
                                            </select>
                                            <input type="text" name="komentarz" placeholder="Wpisz komentarz..." required class="input-sm">
                                            <button type="submit" class="btn-sm">Oceń</button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6">Brak rezerwacji pasujących do wybranych kryteriów.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($liczbaStron > 1): ?>
            <div class="pagination-container">
                <?php for ($i = 1; $i <= $liczbaStron; $i++):
                    $parametryStrony = $_GET;
                    $parametryStrony['p'] = $i;
                    $linkStrony = 'index.php?' . http_build_query($parametryStrony);
                    ?>
                    <a href="<?php echo $linkStrony; ?>" class="pagination-link <?php echo $p === $i ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

        <h2 class="mt-40"><?php echo __('lista_rez'); ?></h2>
        <div class="table-wrapper">
            <table>
                <thead>
                <tr>
                    <th>Pokój</th>
                    <th>Zameldowanie</th>
                    <th>Wymeldowanie</th>
                    <th>Zgłoszenie</th>
                    <th>Akcje</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($kolejka && $kolejka->rowCount() > 0): ?>
                    <?php while ($k = $kolejka->fetch(PDO::FETCH_ASSOC)): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($k['zasob_nazwa']); ?></td>
                            <td><?php echo $k['data_od']; ?></td>
                            <td><?php echo $k['data_do']; ?></td>
                            <td><?php echo isset($k['data_zgloszenia']) ? $k['data_zgloszenia'] : ''; ?></td>
                            <td>
                                <form action="index.php?strona=rezerwacje" method="POST">
                                    <input type="hidden" name="akcja" value="usun_z_kolejki">
                                    <input type="hidden" name="id" value="<?php echo $k['id']; ?>">
                                    <button type="submit" class="btn-action btn-anuluj">Zrezygnuj</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5">Brak wpisów w kolejce.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    const wszystkieRezerwacje = <?php echo $zajeteDaty; ?>;
    const idEdycji = <?php echo $rezerwacjaDoEdycji ? $rezerwacjaDoEdycji['id'] : 'null'; ?>;
    const config = {
        enableTime: false,
        dateFormat: "Y-m-d",
        minDate: "today",
        locale: "<?php echo $GLOBALS['lang']; ?>",
        disable: []
    };

    const kalendarzOd = flatpickr("#data_od", config);
    const kalendarzDo = flatpickr("#data_do", config);
    const wyborZasobu = document.getElementById("wyborZasobu");
    const trybKolejki = document.getElementById("trybKolejki");
    const btnFormularza = document.getElementById("submitBtn");
    const formularz = trybKolejki.closest('form');

    function aktualizujKalendarze() {
        const zasobId = wyborZasobu.value;
        let zablokowane = [];

        if (!trybKolejki.checked) {
            btnFormularza.innerText = "<?php echo __('btn_rezerwuj'); ?>";
            formularz.querySelector('input[name="akcja"]').value = "<?php echo $rezerwacjaDoEdycji ? 'edytuj' : 'dodaj'; ?>";
            zablokowane = wszystkieRezerwacje
                .filter(function(rez) { return rez.zasob_id == zasobId && rez.rezerwacja_id != idEdycji; })
                .map(function(rez) { return { from: rez.data_od.split(' ')[0], to: rez.data_do.split(' ')[0] }; });
        } else {
            btnFormularza.innerText = "Zapisz do kolejki (Zajęty termin)";
            formularz.querySelector('input[name="akcja"]').value = "zapisz_kolejka";
        }
        kalendarzOd.set("disable", zablokowane);
        kalendarzDo.set("disable", zablokowane);
    }

    wyborZasobu.addEventListener("change", aktualizujKalendarze);
    trybKolejki.addEventListener("change", aktualizujKalendarze);
    aktualizujKalendarze();
</script>
</body>
</html>