<?php
    session_start();
    include "service/database.php";

    $login_message = "";

    if (isset($_POST['login'])) {
        $username = $_POST['username'];
        $password = $_POST['password'];

        $stmt = $db->prepare("SELECT username FROM users WHERE username=? AND password=?");
        $stmt->bind_param("ss", $username, $password);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $data = $result->fetch_assoc();
            session_regenerate_id(true);
            $_SESSION['username'] = $data['username'];

            header("location: dashboard.php");
            exit;
        } else {
            $login_message = "Akun Tidak Ditemukan";
        }
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TRITAMA</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login">
    <form action="login.php" method="POST">
        <img src="img/Logo.png" alt="Logo Tritama">
        <h1>Login</h1>

        <?php if ($login_message): ?>
            <p class="galat"><?= htmlspecialchars($login_message) ?></p>
        <?php endif; ?>

        <div class="isian">
            <input type="text" placeholder="Username" name="username" required>
        </div>
        <div class="isian">
            <input type="password" placeholder="Password" name="password" required>
        </div>

        <button type="submit" name="login">Login</button>
    </form>

    <?php include "layout/footer.html" ?>
</body>

</html>