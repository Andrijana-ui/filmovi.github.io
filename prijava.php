<?php
session_start();
include 'db.php';
$poruka = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT id, password, role FROM korisnici WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['korisnik_id'] = $user['id'];
            $_SESSION['username'] = $username;
            $_SESSION['role'] = $user['role'];
            header("Location: filmovi.php");
            exit();
        }
    }
    $poruka = "<p style='color:red; font-weight:bold;'>Netočne vjerodajnice.</p>";
}
?>
<!DOCTYPE html>
<html lang="hr">
<head>
    <meta charset="UTF-8">
    <title>Prijava</title>
    <link rel="stylesheet" href="public/styles/style_auth.css">
</head>
<body>
    <div class="auth-container">
        <h2>Prijava</h2>
        <?= $poruka ?>
        <form method="POST">
            <label>Korisničko ime:</label>
            <input type="text" name="username" required>
            
            <label>Lozinka:</label>
            <input type="password" name="password" required>
            
            <button type="submit">Prijavi se</button>
        </form>
        <p>Nemate račun? <a href="registracija.php">Registrirajte se</a></p>
    </div>
</body>
</html>
