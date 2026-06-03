<?php
include 'db.php';
$poruka = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role = $_POST['role'];

    if (!empty($username) && !empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO korisnici (username, password, role) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $hashed_password, $role);

        if ($stmt->execute()) {
            $poruka = "<p style='color:green; font-weight:bold;'>Uspješna registracija! <a href='prijava.php'>Prijavite se</a></p>";
        } else {
            $poruka = "<p style='color:red; font-weight:bold;'>Korisničko ime je već zauzeto.</p>";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <title>Registracija</title>
    <link rel="stylesheet" href="public/styles/style_auth.css">
</head>
<body>
    <div class="auth-container">
        <h2>Registracija</h2>
        <?= $poruka ?>
        <form method="POST">
            <label>Korisničko ime:</label>
            <input type="text" name="username" required>
            
            <label>Lozinka:</label>
            <input type="password" name="password" required>
            
            <label>Uloga:</label>
            <select name="role">
                <option value="korisnik">Korisnik</option>
                <option value="admin">Administrator</option>
            </select>
            
            <button type="submit">Registriraj se</button>
        </form>
        <p>Već imate račun? <a href="prijava.php">Prijavite se</a></p>
    </div>
</body>
</html>
