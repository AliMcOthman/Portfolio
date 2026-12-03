
<?php
require_once __DIR__ . "/config/database.php";

$successMessage = "";
$errorMessage = "";

$name = "";
$email = "";
$subject = "";
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $message = trim($_POST["message"] ?? "");

    // Eingaben überprüfen
    if (
        empty($name) ||
        empty($email) ||
        empty($subject) ||
        empty($message)
    ) {
        $errorMessage = "Bitte füllen Sie alle Felder aus.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = "Bitte geben Sie eine gültige E-Mail-Adresse ein.";

    } else {

        try {
            // Nachricht in der Datenbank speichern
            $stmt = $pdo->prepare("
                INSERT INTO messages (name, email, subject, message)
                VALUES (:name, :email, :subject, :message)
            ");

            $stmt->execute([
                ":name" => $name,
                ":email" => $email,
                ":subject" => $subject,
                ":message" => $message
            ]);

            $successMessage = "Ihre Nachricht wurde erfolgreich gesendet!";

            // Formular zurücksetzen
            $name = "";
            $email = "";
            $subject = "";
            $message = "";

        } catch (PDOException $e) {
            $errorMessage = "Beim Senden ist ein Fehler aufgetreten.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kontakt - Portfolio</title>
</head>

<body>

<h1>Kontaktieren Sie mich</h1>

<p>
    Haben Sie Fragen oder Interesse an einer Zusammenarbeit?
    Schreiben Sie mir gerne eine Nachricht.
</p>

<?php if (!empty($successMessage)): ?>
    <p style="color: green;">
        <?= htmlspecialchars($successMessage) ?>
    </p>
<?php endif; ?>

<?php if (!empty($errorMessage)): ?>
    <p style="color: red;">
        <?= htmlspecialchars($errorMessage) ?>
    </p>
<?php endif; ?>

<form method="POST" action="">

    <div>
        <label for="name">Name:</label><br>
        <input
            type="text"
            id="name"
            name="name"
            value="<?= htmlspecialchars($name) ?>"
            required
        >
    </div>

    <br>

    <div>
        <label for="email">E-Mail:</label><br>
        <input
            type="email"
            id="email"
            name="email"
            value="<?= htmlspecialchars($email) ?>"
            required
        >
    </div>

    <br>

    <div>
        <label for="subject">Betreff:</label><br>
        <input
            type="text"
            id="subject"
            name="subject"
            value="<?= htmlspecialchars($subject) ?>"
            required
        >
    </div>

    <br>

    <div>
        <label for="message">Nachricht:</label><br>
        <textarea
            id="message"
            name="message"
            rows="6"
            required
        ><?= htmlspecialchars($message) ?></textarea>
    </div>

    <br>

    <button type="submit">
        Nachricht senden
    </button>

</form>

</body>
</html>
