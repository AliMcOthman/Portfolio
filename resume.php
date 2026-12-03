<?php

require_once __DIR__ . "/config/database.php";

$experienceStmt = $pdo->query(
    "SELECT * FROM experiences ORDER BY start_date DESC"
);
$experiences = $experienceStmt->fetchAll(PDO::FETCH_ASSOC);

$educationStmt = $pdo->query(
    "SELECT * FROM education ORDER BY start_date DESC"
);
$educations = $educationStmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lebenslauf - Ali Al-Ali</title>
</head>

<body>

<h1>Mein Lebenslauf</h1>

<h2>Berufserfahrung</h2>

<?php if (!empty($experiences)): ?>

    <?php foreach ($experiences as $experience): ?>

        <h3><?= htmlspecialchars($experience['position']) ?></h3>

        <p>
            <strong><?= htmlspecialchars($experience['company']) ?></strong>
            -
            <?= htmlspecialchars($experience['location'] ?? '') ?>
        </p>

        <p>
            <?= htmlspecialchars($experience['start_date'] ?? '') ?>
            -
            <?= htmlspecialchars($experience['end_date'] ?? 'Heute') ?>
        </p>

        <p><?= nl2br(htmlspecialchars($experience['description'] ?? '')) ?></p>

        <hr>

    <?php endforeach; ?>

<?php else: ?>

    <p>Keine Berufserfahrung vorhanden.</p>

<?php endif; ?>


<h2>Weiterbildung</h2>

<?php if (!empty($educations)): ?>

    <?php foreach ($educations as $education): ?>

        <h3><?= htmlspecialchars($education['degree'] ?? '') ?></h3>

        <p>
            <strong><?= htmlspecialchars($education['institution']) ?></strong>
        </p>

        <p>
            <?= htmlspecialchars($education['field_of_study'] ?? '') ?>
        </p>

        <p>
            <?= htmlspecialchars($education['start_date'] ?? '') ?>
            -
            <?= htmlspecialchars($education['end_date'] ?? 'Heute') ?>
        </p>

        <p><?= nl2br(htmlspecialchars($education['description'] ?? '')) ?></p>

        <hr>

    <?php endforeach; ?>

<?php else: ?>

    <p>Keine Ausbildungsdaten vorhanden.</p>

<?php endif; ?>

</body>
</html>
