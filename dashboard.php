<?php
session_start();
include 'db.php';

if (!isset($_SESSION['korisnik_id']) || $_SESSION['role'] !== 'admin') {
    die("Pristup dopušten samo administratorima.");
}

$poruka = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['csv_uvoz'])) {
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] == 0) {
        $file = $_FILES['csv_file']['tmp_name'];
        if (($handle = fopen($file, "r")) !== FALSE) {
            fgetcsv($handle, 1000, ","); 
            
            $brojac = 0;
            $conn->query("SET FOREIGN_KEY_CHECKS = 0;");
            $conn->query("TRUNCATE TABLE filmovi;");
            $conn->query("SET FOREIGN_KEY_CHECKS = 1;");

            $stmt = $conn->prepare("INSERT INTO filmovi (naslov, zanr, godina, trajanje, ocjena, rezisery, drzava) VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if(count($data) >= 7) {
                    $naslov = trim($data[0]); 
                    $zanr = trim($data[1]); 
                    $godina = (int)$data[2];
                    $trajanje = (int)$data[3]; 
                    $ocjena = (float)$data[4];
                    $rezisery = trim($data[5]);
                    $drzava = trim($data[6]);
                    
                    $stmt->bind_param("ssiidss", $naslov, $zanr, $godina, $trajanje, $ocjena, $rezisery, $drzava);
                    $stmt->execute();
                    $brojac++;
                }
            }
            fclose($handle);
            $stmt->close();
            $poruka = "<p style='color:green; font-weight:bold;'>Uspješno uvezeno $brojac filmova sa svim stupcima!</p>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel</title>
    <link rel="stylesheet" href="public/styles/style_auth.css">
</head>
<body>
    <div class="auth-container">
        <a href="filmovi.php" style="font-size: 13px; text-decoration: none; color: #007bff;">← Natrag na filmove</a>
        <h2 style="margin-top: 15px;">Uvoz CSV podataka</h2>
        <?= $poruka ?>
        <form method="POST" enctype="multipart/form-data">
            <label>Odaberite datoteku (<code>movies.csv</code>):</label>
            <input type="file" name="csv_file" accept=".csv" required><br>
            <button type="submit" name="csv_uvoz">Pokreni novi uvoz</button>
        </form>
    </div>
</body>
</html>
