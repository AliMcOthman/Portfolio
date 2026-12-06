<?php

session_start();

require_once __DIR__ . "/../config/database.php";

// Already logged in?
if (isset($_SESSION["admin_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $sql = "SELECT * FROM admin_users WHERE username = :username";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
            ":username" => $username
    ]);

    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($password, $admin["password_hash"])) {

        session_regenerate_id(true);

        $_SESSION["admin_id"] = $admin["id"];
        $_SESSION["admin_username"] = $admin["username"];

        header("Location: dashboard.php");
        exit;

    } else {
        $error = "Benutzername oder Passwort ist falsch!";
    }
}

?>

<!DOCTYPE html>
<html lang="de">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Login | Portfolio</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background:
                    radial-gradient(circle at 15% 20%, rgba(37, 99, 235, 0.18), transparent 35%),
                    radial-gradient(circle at 85% 80%, rgba(79, 70, 229, 0.16), transparent 35%),
                    #0b1120;
            padding: 20px;
            color: #fff;
        }

        .login-container {
            width: 100%;
            max-width: 430px;
        }

        .brand {
            text-align: center;
            margin-bottom: 30px;
        }

        .brand-icon {
            width: 65px;
            height: 65px;
            margin: 0 auto 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #2563eb, #6366f1);
            border-radius: 18px;
            font-size: 30px;
            font-weight: 800;
            box-shadow: 0 10px 35px rgba(37, 99, 235, 0.35);
        }

        .brand h1 {
            font-size: 27px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .brand p {
            color: #94a3b8;
            font-size: 14px;
        }

        .login-card {
            background: rgba(30, 41, 59, 0.85);
            border: 1px solid rgba(148, 163, 184, 0.13);
            border-radius: 18px;
            padding: 35px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.35);
            backdrop-filter: blur(15px);
        }

        .login-title {
            margin-bottom: 28px;
        }

        .login-title h2 {
            font-size: 21px;
            margin-bottom: 8px;
        }

        .login-title p {
            font-size: 13px;
            color: #94a3b8;
        }

        .form-group {
            margin-bottom: 21px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #cbd5e1;
            margin-bottom: 9px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper input {
            width: 100%;
            padding: 14px 15px;
            background: #0f172a;
            border: 1px solid #334155;
            border-radius: 9px;
            color: white;
            font-size: 14px;
            outline: none;
            transition: 0.2s;
        }

        .input-wrapper input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.13);
        }

        .input-wrapper input::placeholder {
            color: #64748b;
        }

        .password-input {
            padding-right: 75px !important;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: none;
            color: #60a5fa;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
        }

        .toggle-password:hover {
            color: #93c5fd;
        }

        .error-message {
            background: rgba(220, 38, 38, 0.12);
            border: 1px solid rgba(248, 113, 113, 0.3);
            color: #fca5a5;
            padding: 13px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .login-btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 9px;
            background: linear-gradient(135deg, #2563eb, #4f46e5);
            color: white;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.25s;
            margin-top: 5px;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(37, 99, 235, 0.3);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .security {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            color: #64748b;
            font-size: 12px;
            margin-top: 23px;
        }

        .security span {
            color: #22c55e;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 25px;
            color: #94a3b8;
            font-size: 13px;
            text-decoration: none;
            transition: 0.2s;
        }

        .back-link:hover {
            color: white;
        }

        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 11px;
            color: #475569;
        }

        @media (max-width: 480px) {

            .login-card {
                padding: 25px 20px;
            }

            .brand h1 {
                font-size: 23px;
            }

        }

    </style>

</head>

<body>

<div class="login-container">

    <div class="brand">

        <div class="brand-icon">A</div>

        <h1>Portfolio Admin</h1>

        <p>Welcome back to your dashboard</p>

    </div>


    <div class="login-card">

        <div class="login-title">

            <h2>Sign in</h2>

            <p>Please enter your credentials to continue.</p>

        </div>


        <?php if (!empty($error)): ?>

            <div class="error-message">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php endif; ?>


        <form method="POST" action="login.php">

            <div class="form-group">

                <label for="username">
                    Benutzername
                </label>

                <div class="input-wrapper">

                    <input
                            type="text"
                            id="username"
                            name="username"
                            placeholder="Enter your username"
                            autocomplete="username"
                            required
                    >

                </div>

            </div>


            <div class="form-group">

                <label for="password">
                    Passwort
                </label>

                <div class="input-wrapper">

                    <input
                            type="password"
                            id="password"
                            name="password"
                            class="password-input"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                    >

                    <button
                            type="button"
                            class="toggle-password"
                            id="togglePassword"
                    >
                        Show
                    </button>

                </div>

            </div>


            <button type="submit" class="login-btn">
                Sign In →
            </button>

        </form>


        <div class="security">
            <span>●</span>
            Secure Admin Access
        </div>

    </div>


    <a href="../index.php" class="back-link">
        ← Back to Website
    </a>


    <div class="footer">
        © <?= date("Y") ?> Portfolio Admin Panel. All rights reserved.
    </div>

</div>


<script>

    const passwordInput = document.getElementById("password");
    const toggleButton = document.getElementById("togglePassword");

    toggleButton.addEventListener("click", function () {

        const isPassword = passwordInput.type === "password";

        passwordInput.type = isPassword ? "text" : "password";

        toggleButton.textContent = isPassword ? "Hide" : "Show";

    });

</script>

</body>
</html>
