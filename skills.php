<?php

require_once __DIR__ . '/config/database.php';

// Sortierung auslesen
$sort = $_GET['sort'] ?? 'order';

$allowedSorts = [
        'order' => 'sort_order ASC, name ASC',
        'name'  => 'name ASC',
        'level' => 'level ASC'
];

$orderBy = $allowedSorts[$sort] ?? $allowedSorts['order'];

// Kategorie-Filter auslesen
$category = trim($_GET['category'] ?? '');

// Alle Kategorien laden
$categoryStmt = $pdo->query("
    SELECT DISTINCT category
    FROM skills
    WHERE category IS NOT NULL AND category != ''
    ORDER BY category ASC
");

$categories = $categoryStmt->fetchAll(PDO::FETCH_COLUMN);

// Skills laden
$sql = "SELECT * FROM skills";
$params = [];

if ($category !== '') {
    $sql .= " WHERE category = :category";
    $params['category'] = $category;
}

$sql .= " ORDER BY " . $orderBy;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$skills = $stmt->fetchAll(PDO::FETCH_ASSOC);

// HTML-Ausgabe absichern
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Meine Fähigkeiten | Portfolio</title>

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
            font-family: 'Inter', sans-serif;
            background: #080e1a;
            color: #f1f5f9;
            min-height: 100vh;
        }

        .container {
            width: min(1150px, 92%);
            margin: 0 auto;
        }

        .skills-section {
            padding: 75px 0 90px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 48px;
        }

        .eyebrow {
            display: inline-block;
            color: #60a5fa;
            background: rgba(37, 99, 235, 0.12);
            border: 1px solid rgba(59, 130, 246, 0.25);
            padding: 8px 15px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 18px;
        }

        .page-header h1 {
            font-size: clamp(32px, 5vw, 46px);
            font-weight: 800;
            margin-bottom: 15px;
            color: #f8fafc;
        }

        .page-header h1 span {
            color: #3b82f6;
        }

        .page-header p {
            color: #94a3b8;
            font-size: 15px;
            line-height: 1.8;
            max-width: 650px;
            margin: 0 auto;
        }

        /* Filters */

        .filter-box {
            background: #101b2d;
            border: 1px solid #1e293b;
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 35px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: 1fr 1fr auto auto;
            gap: 15px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        .form-group label {
            color: #cbd5e1;
            font-size: 13px;
            font-weight: 600;
        }

        .form-group select {
            width: 100%;
            padding: 13px 15px;
            background: #17243a;
            color: #f1f5f9;
            border: 1px solid #263449;
            border-radius: 9px;
            font-family: inherit;
            font-size: 14px;
            outline: none;
            cursor: pointer;
        }

        .form-group select:focus {
            border-color: #3b82f6;
        }

        .btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            padding: 13px 22px;
            border-radius: 9px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: 0.25s;
            border: none;
            white-space: nowrap;
        }

        .btn-primary {
            background: #2563eb;
            color: #fff;
        }

        .btn-primary:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #17243a;
            color: #cbd5e1;
            border: 1px solid #263449;
        }

        .btn-secondary:hover {
            background: #263449;
            color: #fff;
        }

        /* Results */

        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 22px;
        }

        .results-header h2 {
            font-size: 20px;
            font-weight: 700;
            color: #f8fafc;
        }

        .results-count {
            color: #94a3b8;
            font-size: 13px;
            background: #17243a;
            padding: 7px 13px;
            border-radius: 20px;
        }

        /* Skills Grid */

        .skills-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .skill-card {
            background: #101b2d;
            border: 1px solid #1e293b;
            border-radius: 15px;
            padding: 23px;
            transition: 0.3s;
        }

        .skill-card:hover {
            transform: translateY(-5px);
            border-color: #3b82f6;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.2);
        }

        .skill-category {
            display: inline-block;
            color: #60a5fa;
            background: rgba(37, 99, 235, 0.12);
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 17px;
        }

        .skill-card h3 {
            font-size: 18px;
            font-weight: 700;
            color: #f8fafc;
            margin-bottom: 10px;
        }

        .skill-description {
            color: #94a3b8;
            font-size: 13px;
            line-height: 1.7;
            min-height: 44px;
            margin-bottom: 20px;
        }

        .skill-level {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding-top: 15px;
            border-top: 1px solid #263449;
        }

        .skill-level span:first-child {
            color: #94a3b8;
            font-size: 12px;
        }

        .level-value {
            color: #60a5fa;
            font-size: 13px;
            font-weight: 700;
        }

        /* Empty State */

        .empty-state {
            text-align: center;
            background: #101b2d;
            border: 1px dashed #334155;
            border-radius: 15px;
            padding: 55px 20px;
            color: #94a3b8;
            grid-column: 1 / -1;
        }

        .empty-state h3 {
            color: #f1f5f9;
            font-size: 18px;
            margin-bottom: 10px;
        }

        .empty-state p {
            font-size: 14px;
            line-height: 1.7;
        }

        /* Responsive */

        @media (max-width: 850px) {
            .skills-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .filter-form {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 550px) {
            .skills-section {
                padding: 45px 0 60px;
            }

            .skills-grid {
                grid-template-columns: 1fr;
            }

            .filter-form {
                grid-template-columns: 1fr;
            }

            .filter-form .btn {
                width: 100%;
            }

            .results-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .page-header {
                margin-bottom: 32px;
            }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<main class="skills-section">

    <div class="container">

        <header class="page-header">
            <span class="eyebrow">MY EXPERTISE</span>

            <h1>Meine <span>Fähigkeiten</span></h1>

            <p>
                Hier findest du einen Überblick über meine technischen Fähigkeiten,
                Kenntnisse und Erfahrungen in der Webentwicklung.
            </p>
        </header>

        <!-- Filter -->
        <section class="filter-box">

            <form method="GET" action="skills.php" class="filter-form">

                <div class="form-group">
                    <label for="category">Kategorie</label>

                    <select name="category" id="category">
                        <option value="">Alle Kategorien</option>

                        <?php foreach ($categories as $cat): ?>
                            <option
                                    value="<?= e($cat) ?>"
                                    <?= $category === $cat ? 'selected' : '' ?>
                            >
                                <?= e($cat) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="sort">Sortieren nach</label>

                    <select name="sort" id="sort">
                        <option value="order" <?= $sort === 'order' ? 'selected' : '' ?>>
                            Standard
                        </option>

                        <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>
                            Name
                        </option>

                        <option value="level" <?= $sort === 'level' ? 'selected' : '' ?>>
                            Niveau
                        </option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">
                    Filter anwenden
                </button>

                <a href="skills.php" class="btn btn-secondary">
                    Zurücksetzen
                </a>

            </form>

        </section>

        <!-- Skills -->
        <section>

            <div class="results-header">
                <h2>Technische Kenntnisse</h2>

                <span class="results-count">
                    <?= count($skills) ?> Fähigkeiten
                </span>
            </div>

            <div class="skills-grid">

                <?php if (count($skills) > 0): ?>

                    <?php foreach ($skills as $skill): ?>

                        <article class="skill-card">

                            <span class="skill-category">
                                <?= e($skill['category']) ?>
                            </span>

                            <h3>
                                <?= e($skill['name']) ?>
                            </h3>

                            <p class="skill-description">
                                <?= !empty($skill['description'])
                                        ? e($skill['description'])
                                        : 'Keine Beschreibung vorhanden.' ?>
                            </p>

                            <div class="skill-level">
                                <span>Selbsteinschätzung</span>

                                <span class="level-value">
                                    <?= e($skill['level']) ?>
                                </span>
                            </div>

                        </article>

                    <?php endforeach; ?>

                <?php else: ?>

                    <div class="empty-state">
                        <h3>Keine Fähigkeiten gefunden</h3>

                        <p>
                            Für diese Kategorie sind momentan keine Fähigkeiten vorhanden.
                            Bitte wähle eine andere Kategorie.
                        </p>
                    </div>

                <?php endif; ?>

            </div>

        </section>

    </div>

</main>

</body>
</html>
