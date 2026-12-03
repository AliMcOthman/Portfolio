<?php
require_once __DIR__ . "/config/database.php";

// Alle Skills aus der Datenbank laden
$stmt = $pdo->query("
    SELECT * FROM skills
    ORDER BY category ASC, name ASC
");

$skills = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Skills nach Kategorien gruppieren
$groupedSkills = [];

foreach ($skills as $skill) {
    $category = $skill['category'] ?? 'Sonstiges';
    $groupedSkills[$category][] = $skill;
}
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meine Skills - Portfolio</title>
</head>
<body>

<h1>Meine Fähigkeiten</h1>

<?php if (!empty($groupedSkills)): ?>

    <?php foreach ($groupedSkills as $category => $categorySkills): ?>

        <h2><?= htmlspecialchars($category) ?></h2>

        <ul>
            <?php foreach ($categorySkills as $skill): ?>

                <li>
                    <strong>
                        <?= htmlspecialchars($skill['name']) ?>
                    </strong>

                    <?php if (!empty($skill['level'])): ?>
                        - <?= htmlspecialchars($skill['level']) ?>
                    <?php endif; ?>
                </li>

            <?php endforeach; ?>
        </ul>

    <?php endforeach; ?>

<?php else: ?>

    <p>Keine Fähigkeiten vorhanden.</p>

<?php endif; ?>

</body>
</html>
