<?php
session_start();
include 'db.php';

if (!isset($_SESSION['korisnik_id'])) {
    header("Location: prijava.php");
    exit();
}

$korisnik_id = $_SESSION['korisnik_id'];
$poruka_upozorenja = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['dodaj_u_kosaricu'])) {
    $film_id = (int)$_POST['film_id'];
    
    $stmt_ocjena = $conn->prepare("SELECT COALESCE(AVG(o.ocjena), f.ocjena, 0) as prosjek FROM filmovi f LEFT JOIN ocjene o ON f.id = o.id_film WHERE f.id = ? GROUP BY f.id");
    $stmt_ocjena->bind_param("i", $film_id);
    $stmt_ocjena->execute();
    $res_ocjena = $stmt_ocjena->get_result()->fetch_assoc();
    $stmt_ocjena->close();
    
    if ($res_ocjena['prosjek'] > 0 && $res_ocjena['prosjek'] < 5.0) {
        $poruka_upozorenja = "Ovaj film ima nisku ocjenu (" . number_format($res_ocjena['prosjek'], 1) . ") – jeste li sigurni da ga želite dodati u košaricu?";
    }

    $provjera = $conn->prepare("SELECT id FROM zeljeni_filmovi WHERE korisnik_id = ? AND film_id = ?");
    $provjera->bind_param("ii", $korisnik_id, $film_id);
    $provjera->execute();
    if ($provjera->get_result()->num_rows == 0) {
        $upis = $conn->prepare("INSERT INTO zeljeni_filmovi (korisnik_id, film_id) VALUES (?, ?)");
        $upis->bind_param("ii", $korisnik_id, $film_id);
        $upis->execute();
        $upis->close();
    }
    $provjera->close();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ukloni_iz_kosarice'])) {
    $film_id = (int)$_POST['film_id'];
    $obrisi = $conn->prepare("DELETE FROM zeljeni_filmovi WHERE korisnik_id = ? AND film_id = ?");
    $obrisi->bind_param("ii", $korisnik_id, $film_id);
    $obrisi->execute();
    $obrisi->close();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ocijeni_film'])) {
    $film_id = (int)$_POST['film_id'];
    $ocjena = (int)$_POST['nova_ocjena'];
    if ($ocjena >= 1 && $ocjena <= 5) {
        $ocjenjivanje = $conn->prepare("INSERT INTO ocjene (id_korisnik, id_film, ocjena) VALUES (?, ?, ?) 
                                        ON DUPLICATE KEY UPDATE ocjena = ?");
        $ocjenjivanje->bind_param("iiii", $korisnik_id, $film_id, $ocjena, $ocjena);
        $ocjenjivanje->execute();
        $ocjenjivanje->close();
    }
}

$filter_naslov = $_GET['naslov'] ?? '';
$filter_zanr = $_GET['zanr'] ?? '';
$filter_drzava = $_GET['drzava'] ?? '';
$filter_ocjena = isset($_GET['ocjena']) ? (float)$_GET['ocjena'] : 0.0;

$sql = "SELECT f.*, COALESCE(AVG(o.ocjena), f.ocjena, 0) AS trenutna_ocjena 
        FROM filmovi f 
        LEFT JOIN ocjene o ON f.id = o.id_film 
        WHERE 1=1";

$params = [];
$types = "";

if (!empty($filter_naslov)) { $sql .= " AND f.naslov LIKE ?"; $params[] = "%$filter_naslov%"; $types .= "s"; }
if (!empty($filter_zanr)) { $sql .= " AND f.zanr LIKE ?"; $params[] = "%$filter_zanr%"; $types .= "s"; }
if (!empty($filter_drzava)) { $sql .= " AND f.drzava LIKE ?"; $params[] = "%$filter_drzava%"; $types .= "s"; }

$sql .= " GROUP BY f.id HAVING trenutna_ocjena >= ?";
$params[] = $filter_ocjena;
$types .= "d";

$stmt = $conn->prepare($sql);
if (!empty($params)) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$svi_filmovi = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <title>Filmovi</title>
    <link rel="stylesheet" href="public/styles/style.css">
    <link rel="stylesheet" href="public/styles/style_filmovi.css">
    <script src="scripts.js" defer></script>
    <style>
        .session-header {
            padding: 10px 20px; background: #eee; display:flex; justify-content: space-between; font-family: Arial, sans-serif; font-size: 14px; border-bottom: 1px solid #ccc;
        }
        .session-header a { text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

    <header style="display: flex !important; justify-content: space-between !important; align-items: center !important; padding: 15px 30px !important; background-color: #e9ecef !important; border-bottom: 2px solid #dee2e6 !important; font-family: Arial, sans-serif !important; font-size: 15px !important; width: 100% !important; box-sizing: border-box !important; position: relative !important; z-index: 99999 !important;">
        <span style="color: #495057 !important; font-weight: normal !important; display: inline !important;">
            Prijavljeni ste kao: <b style="color: #212529 !important; font-weight: bold !important; display: inline !important;"><?= htmlspecialchars($_SESSION['username']) ?></b> (<?= htmlspecialchars($_SESSION['role']) ?>)
        </span>
        <nav role="navigation" aria-label="Glavni izbornik" style="display: block !important;">
            <ul style="list-style: none !important; margin: 0 !important; padding: 0 !important; display: flex !important; gap: 20px !important;">
                <li><a href="index.html" style="color: #495057 !important; text-decoration: none !important; font-weight: bold !important; display: inline !important;">Početna</a></li>
                <li><a href="public/grafikon.html" style="color: #495057 !important; text-decoration: none !important; font-weight: bold !important; display: inline !important;">Grafikoni</a></li>
                <li><a href="http://localhost:3000/slike" style="color: #495057 !important; text-decoration: none !important; font-weight: bold !important; display: inline !important;">Galerija</a></li>
                <?php if($_SESSION['role'] === 'admin'): ?>
                    <li><a href="dashboard.php" style="color: #007bff !important; text-decoration: none !important; font-weight: bold !important; display: inline !important;">Admin Panel</a></li>
                <?php endif; ?>
                <li><a href="odjava.php" style="color: #dc3545 !important; text-decoration: none !important; font-weight: bold !important; display: inline !important;">Odjava</a></li>
            </ul>
        </nav>
    </header>


    <main role="main" class="content">
        <div class="flex-container">
            <h1>Popis filmova</h1>
            <div style="margin: 15px 0 !important; display: block !important; visibility: visible !important;">
                <a href="odjava.php" style="display: inline-block !important; background-color: #dc3545 !important; color: white !important; padding: 10px 20px !important; text-decoration: none !important; font-weight: bold !important; border-radius: 4px !important; font-family: Arial, sans-serif !important; font-size: 14px !important; box-shadow: 0 2px 5px rgba(0,0,0,0.2) !important;">
                    🔴 ODJAVI SE IZ SUSTAVA
                </a>
            </div>

            <?php if (!empty($poruka_upozorenja)): ?>
                <div style="border: 2px solid red; background: #f8d7da; color: #721c24; padding: 12px; margin: 15px 0; border-radius: 4px; font-weight: bold;">
                    ⚠️ <?= $poruka_upozorenja ?>
                </div>
            <?php endif; ?>

            <form method="GET" action="filmovi.php" id="filteri">
                <input type="text" name="naslov" id="filter-naslov" placeholder="Pretraži naslov" value="<?= htmlspecialchars($filter_naslov) ?>" onchange="this.form.submit()">

                <div class="zanrovi-filter">
                    <?php 
                    $zanrovi = ["" => "Svi žanrovi", "Drama" => "Drama", "Comedy" => "Comedy", "Action" => "Action", "Crime" => "Crime", "Biography" => "Biography", "Adventure" => "Adventure", "Western" => "Western", "Sci-Fi" => "Sci-Fi", "War" => "War", "Thriller" => "Thriller", "Mystery" => "Mystery", "Horror" => "Horror"];
                    foreach($zanrovi as $val => $name): ?>
                        <label>
                            <input type="radio" name="zanr" value="<?= $val ?>" <?= $filter_zanr === $val ? 'checked' : '' ?> onchange="this.form.submit()">
                            <?= $name ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <select id="filter-drzava" name="drzava" onchange="this.form.submit()">
                    <option value="">Sve države</option>
                    <?php
                    $drzave = ["USA", "UK", "NZ", "Italy", "Japan", "Brazil", "South Korea", "France", "Poland"];
                    foreach($drzave as $d): ?>
                        <option value="<?= $d ?>" <?= $filter_drzava === $d ? 'selected' : '' ?>><?= $d ?></option>
                    <?php endforeach; ?>
                </select>

                <label>Minimalna ocjena: <span id="rating-value"><?= $filter_ocjena ?></span></label>
                <input type="range" name="ocjena" id="filter-ocjena" min="0" max="10" step="0.1" value="<?= $filter_ocjena ?>" onchange="this.form.submit()">
                <br><br>
                <button type="submit" style="padding: 5px 10px;">Filtriraj podatke</button>
                <a href="filmovi.php" style="margin-left: 10px; font-size: 14px; text-decoration: none; color: #666;">Očisti filtre</a>
            </form>

            <table border="1">
                <thead>
                    <tr>
                        <th>Naslov</th>
                        <th>Žanr</th>
                        <th>Godina</th>
                        <th>Trajanje</th>
                        <th>Ocjena</th>
                        <th>Zemlja porijekla</th>
                        <th>Košarica</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $svi_filmovi->fetch_assoc()): ?>
                    <tr>
                        <td><b><?= htmlspecialchars($row['naslov']) ?></b></td>
                        <td><?= htmlspecialchars($row['zanr']) ?></td>
                        <td><?= $row['godina'] ?></td>
                        <td><?= $row['trajanje'] ?> min</td>
                        <td>
                            ★ <?= number_format($row['trenutna_ocjena'], 1) ?>
                            <form method="POST" style="margin-top: 5px;">
                                <input type="hidden" name="film_id" value="<?= $row['id'] ?>">
                                <select name="nova_ocjena" style="font-size:11px; padding: 2px;">
                                    <option value="5">5 zvjezdica</option>
                                    <option value="4">4 zvjezdice</option>
                                    <option value="3">3 zvjezdice</option>
                                    <option value="2">2 zvjezdice</option>
                                    <option value="1">1 zvjezdica</option>
                                </select>
                                <button type="submit" name="ocijeni_film" style="font-size:10px; padding: 2px 5px;">Ocijeni</button>
                            </form>
                        </td>
                        <td><?= htmlspecialchars($row['drzava']) ?></td>
                        <td>
                            <form method="POST">
                                <input type="hidden" name="film_id" value="<?= $row['id'] ?>">
                                <button type="submit" name="dodaj_u_kosaricu">Dodaj</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if($svi_filmovi->num_rows === 0): ?>
                        <tr><td colspan="7" style="text-align:center; padding: 20px;">Nema filmova u bazi s odabranim kriterijima.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <aside id="kosarica">
        <h2>Moja košarica</h2>
        <ul id="lista-kosarice" style="list-style-type: none; padding: 0;">
            <?php
            $stmt_kosarica = $conn->prepare("SELECT f.id, f.naslov FROM filmovi f 
                                             JOIN zeljeni_filmovi z ON f.id = z.film_id 
                                             WHERE z.korisnik_id = ?");
            $stmt_kosarica->bind_param("i", $korisnik_id);
            $stmt_kosarica->execute();
            $kosarica_res = $stmt_kosarica->get_result();
            
            while($k_row = $kosarica_res->fetch_assoc()): ?>
                <li style="margin-bottom: 12px; display:flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #ddd; padding-bottom: 5px;">
                    <span><?= htmlspecialchars($k_row['naslov']) ?></span>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="film_id" value="<?= $k_row['id'] ?>">
                        <button type="submit" name="ukloni_iz_kosarice" style="color:red; background:none; border:none; font-weight:bold; cursor:pointer; font-size:14px;">X</button>
                    </form>
                </li>
            <?php endwhile; ?>
        </ul>
        <button id="potvrdi-kosaricu" onclick="alert('Posudba filmova je uspješno spremljena na poslužitelju!')">
            Potvrdi posudbu
        </button>
    </aside>

</body>
</html>
