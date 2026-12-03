<?php

require_once __DIR__ . "/config/database.php";

// Persönliche Daten aus der Datenbank laden
$stmt = $pdo->query("SELECT * FROM personal_info LIMIT 1");
$personalInfo = $stmt->fetch(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Portfolio - Ali Al-Ali</title>
</head>

<body>

<h1>Willkommen in meinem Portfolio</h1>

<?php if ($personalInfo): ?>

    <!-- Profilbild -->
    <?php if (!empty($personalInfo['profile_image'])): ?>
        <img
                src="<?= htmlspecialchars($personalInfo['profile_image']) ?>"
                alt="Profilbild"
                width="180"
        >
    <?php endif; ?>

    <!-- Persönliche Informationen -->
    <h2><?= htmlspecialchars($personalInfo['full_name']) ?></h2>

    <h3><?= htmlspecialchars($personalInfo['job_title']) ?></h3>

    <!-- Über mich -->
    <h3>Über mich</h3>

    <p>
        <?= nl2br(htmlspecialchars($personalInfo['about'])) ?>
    </p>

    <!-- Kontaktinformationen -->
    <h3>Kontaktinformationen</h3>

    <p>
        <strong>E-Mail:</strong>
        <a href="mailto:<?= htmlspecialchars($personalInfo['email']) ?>">
            <?= htmlspecialchars($personalInfo['email']) ?>
        </a>
    </p>

<!--    <p>-->
<!--        <strong>Telefon:</strong>-->
<!--        <a href="tel:--><?php //= htmlspecialchars($personalInfo['phone']) ?><!--">-->
<!--            --><?php //= htmlspecialchars($personalInfo['phone']) ?>
<!--        </a>-->
<!--    </p>-->

    <p>
        <strong>Adresse:</strong>
        <?= htmlspecialchars($personalInfo['address']) ?>
    </p>

    <!-- Social Media -->
    <h3>Social Media</h3>

    <p>
        <?php if (!empty($personalInfo['github_url'])): ?>
            <a
                    href="<?= htmlspecialchars($personalInfo['github_url']) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
            >
                GitHub
            </a>
        <?php endif; ?>

        |

        <?php if (!empty($personalInfo['linkedin_url'])): ?>
            <a
                    href="<?= htmlspecialchars($personalInfo['linkedin_url']) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
            >
                LinkedIn
            </a>
        <?php endif; ?>
    </p>

<?php else: ?>

    <p>Keine persönlichen Daten gefunden.</p>

<?php endif; ?>

</body>
</html>
