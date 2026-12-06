<?php

require_once __DIR__ . '/config/database.php';

// Projekt-ID aus der URL lesen
$projectId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$projectId) {
    http_response_code(404);
    exit("Projekt nicht gefunden.");
}

// Projekt laden
$stmt = $pdo->prepare("
    SELECT *
    FROM projects
    WHERE id = :id
");
$stmt->execute(['id' => $projectId]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    http_response_code(404);
    exit("Projekt nicht gefunden.");
}

// Projektbilder laden
$imageStmt = $pdo->prepare("
    SELECT *
    FROM project_images
    WHERE project_id = :project_id
    ORDER BY sort_order ASC, id ASC
");
$imageStmt->execute(['project_id' => $projectId]);
$images = $imageStmt->fetchAll(PDO::FETCH_ASSOC);

// Projektlinks laden
$linkStmt = $pdo->prepare("
    SELECT *
    FROM project_links
    WHERE project_id = :project_id
    ORDER BY id ASC
");
$linkStmt->execute(['project_id' => $projectId]);
$links = $linkStmt->fetchAll(PDO::FETCH_ASSOC);

// Mitarbeiter und Mitwirkende laden
$contributorStmt = $pdo->prepare("
    SELECT c.*
    FROM contributors c
    INNER JOIN project_contributors pc
        ON c.id = pc.contributor_id
    WHERE pc.project_id = :project_id
    ORDER BY c.name ASC
");
$contributorStmt->execute(['project_id' => $projectId]);
$contributors = $contributorStmt->fetchAll(PDO::FETCH_ASSOC);

// Zeitraum formatieren
$startDate = $project['start_date'] ?: $project['project_datum'];
$endDate = $project['end_date'];

$period = '';

if ($startDate) {
    $period = date('m/Y', strtotime($startDate));
}

if ($endDate) {
    $period .= ' – ' . date('m/Y', strtotime($endDate));
}

// HTML-Ausgabe absichern
function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="de">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($project['title']) ?> | Portfolio</title>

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
            background: #080e1a;
            color: #e2e8f0;
            min-height: 100vh;
        }

        a {
            text-decoration: none;
        }

        /* Main Container */

        .project-page {
            max-width: 1150px;
            margin: 0 auto;
            padding: 55px 25px 90px;
        }

        /* Breadcrumb */

        .breadcrumb {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            color: #64748b;
            font-size: 13px;
            margin-bottom: 35px;
        }

        .breadcrumb a {
            color: #94a3b8;
            transition: color .2s;
        }

        .breadcrumb a:hover {
            color: #60a5fa;
        }

        .breadcrumb-current {
            color: #cbd5e1;
        }

        /* Header */

        .project-header {
            margin-bottom: 35px;
        }

        .project-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(37, 99, 235, .15);
            color: #60a5fa;
            border: 1px solid rgba(59, 130, 246, .25);
            padding: 8px 15px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .7px;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        .project-header h1 {
            font-size: clamp(32px, 5vw, 52px);
            font-weight: 800;
            letter-spacing: -2px;
            line-height: 1.15;
            color: #f8fafc;
            margin-bottom: 18px;
        }

        .project-subtitle {
            color: #94a3b8;
            font-size: 15px;
            line-height: 1.9;
            max-width: 780px;
        }

        /* Main Image */

        .main-image-wrapper {
            width: 100%;
            height: 460px;
            overflow: hidden;
            border-radius: 18px;
            background: #17243a;
            border: 1px solid #263449;
            margin-bottom: 28px;
        }

        .main-image-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform .5s ease;
        }

        .main-image-wrapper:hover img {
            transform: scale(1.025);
        }

        /* Information Cards */

        .project-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 45px;
        }

        .meta-card {
            background: #101b2d;
            border: 1px solid #1e293b;
            border-radius: 14px;
            padding: 22px;
            transition: border-color .2s, transform .2s;
        }

        .meta-card:hover {
            border-color: #2563eb;
            transform: translateY(-3px);
        }

        .meta-label {
            display: block;
            color: #64748b;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .8px;
            margin-bottom: 11px;
        }

        .meta-value {
            color: #f1f5f9;
            font-size: 15px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .meta-value.highlight {
            color: #60a5fa;
        }

        /* Content Layout */

        .content-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 300px;
            gap: 28px;
            align-items: start;
        }

        .main-content {
            min-width: 0;
        }

        /* Sections */

        .project-section {
            background: #101b2d;
            border: 1px solid #1e293b;
            border-radius: 16px;
            padding: 28px;
            margin-bottom: 24px;
        }

        .section-heading {
            display: flex;
            align-items: center;
            gap: 13px;
            margin-bottom: 22px;
        }

        .section-icon {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: rgba(37, 99, 235, .15);
            color: #60a5fa;
            font-size: 18px;
        }

        .section-heading h2 {
            font-size: 19px;
            font-weight: 700;
            color: #f1f5f9;
        }

        .project-description {
            color: #94a3b8;
            font-size: 14px;
            line-height: 2;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        /* Gallery */

        .project-gallery {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        .gallery-item {
            height: 210px;
            overflow: hidden;
            border-radius: 12px;
            background: #17243a;
            border: 1px solid #263449;
        }

        .gallery-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform .4s ease;
        }

        .gallery-item:hover img {
            transform: scale(1.06);
        }

        /* Sidebar */

        .sidebar {
            position: sticky;
            top: 25px;
        }

        .sidebar-card {
            background: #101b2d;
            border: 1px solid #1e293b;
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 20px;
        }

        .sidebar-card h2 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #f1f5f9;
        }

        /* Project Links */

        .project-links {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .project-links a {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 13px 14px;
            border-radius: 9px;
            background: #17243a;
            border: 1px solid #263449;
            color: #cbd5e1;
            font-size: 13px;
            font-weight: 600;
            transition: all .2s;
            overflow-wrap: anywhere;
        }

        .project-links a:hover {
            background: rgba(37, 99, 235, .15);
            border-color: #2563eb;
            color: #60a5fa;
            transform: translateX(3px);
        }

        .external-icon {
            color: #60a5fa;
            font-size: 16px;
            flex-shrink: 0;
        }

        /* Contributors */

        .contributors-list {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .contributor {
            padding-bottom: 18px;
            border-bottom: 1px solid #263449;
        }

        .contributor:last-child {
            padding-bottom: 0;
            border-bottom: none;
        }

        .contributor-name {
            color: #f1f5f9;
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .contributor-role {
            color: #60a5fa;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 9px;
        }

        .contributor-description {
            color: #94a3b8;
            font-size: 12px;
            line-height: 1.8;
            margin-bottom: 9px;
        }

        .contributor-website {
            display: inline-block;
            color: #60a5fa;
            font-size: 12px;
            font-weight: 600;
            transition: color .2s;
        }

        .contributor-website:hover {
            color: #93c5fd;
        }

        /* Back Button */

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
            padding: 13px 20px;
            border-radius: 9px;
            background: #2563eb;
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            transition: all .2s;
        }

        .back-link:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(37, 99, 235, .2);
        }

        /* Responsive */

        @media (max-width: 800px) {

            .content-grid {
                grid-template-columns: 1fr;
            }

            .sidebar {
                position: static;
            }

            .main-image-wrapper {
                height: 350px;
            }

        }

        @media (max-width: 550px) {

            .project-page {
                padding: 35px 16px 60px;
            }

            .project-header h1 {
                letter-spacing: -1px;
            }

            .main-image-wrapper {
                height: 240px;
                border-radius: 13px;
            }

            .project-section {
                padding: 22px 18px;
            }

            .project-gallery {
                grid-template-columns: 1fr;
            }

            .gallery-item {
                height: 220px;
            }

            .meta-card {
                padding: 18px;
            }

            .sidebar-card {
                padding: 21px;
            }

        }

    </style>

</head>

<body>

<?php require_once __DIR__ . "/includes/navbar.php"; ?>

<main class="project-page">

    <!-- Breadcrumb -->

    <nav class="breadcrumb">

        <a href="index.php">Startseite</a>

        <span>/</span>

        <a href="projects.php">Projekte</a>

        <span>/</span>

        <span class="breadcrumb-current"><?= e($project['title']) ?></span>

    </nav>

    <!-- Project Header -->

    <header class="project-header">

        <span class="project-label">
            ✦ Projektübersicht
        </span>

        <h1><?= e($project['title']) ?></h1>

        <?php if (!empty($project['short_description']) || !empty($project['pro_desc'])): ?>

            <p class="project-subtitle">
                <?= e($project['short_description'] ?: $project['pro_desc']) ?>
            </p>

        <?php endif; ?>

    </header>

    <!-- Main Image -->

    <?php if (!empty($project['image'])): ?>

        <div class="main-image-wrapper">

            <img
                    src="<?= e('images/projects/' . $project['image']) ?>"
                    alt="<?= e($project['title']) ?>"
            >

        </div>

    <?php endif; ?>

    <!-- Project Information -->

    <div class="project-meta">

        <?php if ($period): ?>

            <div class="meta-card">

                <span class="meta-label">Zeitraum</span>

                <span class="meta-value highlight">
                    ◷ <?= e($period) ?>
                </span>

            </div>

        <?php endif; ?>

        <div class="meta-card">

            <span class="meta-label">Projekt</span>

            <span class="meta-value">
                <?= e($project['title']) ?>
            </span>

        </div>

        <div class="meta-card">

            <span class="meta-label">Mitwirkende</span>

            <span class="meta-value">
                <?= count($contributors) ?> Personen
            </span>

        </div>

    </div>

    <!-- Main Content + Sidebar -->

    <div class="content-grid">

        <div class="main-content">

            <?php if (!empty($project['detailed_description'])): ?>

                <section class="project-section">

                    <div class="section-heading">

                        <span class="section-icon">▤</span>

                        <h2>Über das Projekt</h2>

                    </div>

                    <p class="project-description">
                        <?= e($project['detailed_description']) ?>
                    </p>

                </section>

            <?php endif; ?>

            <?php if (!empty($images)): ?>

                <section class="project-section">

                    <div class="section-heading">

                        <span class="section-icon">▧</span>

                        <h2>Projektgalerie</h2>

                    </div>

                    <div class="project-gallery">

                        <?php foreach ($images as $image): ?>

                            <div class="gallery-item">

                                <img
                                        src="<?= e($image['image_path']) ?>"
                                        alt="<?= e($image['alt_text'] ?: $project['title']) ?>"
                                        loading="lazy"
                                >

                            </div>

                        <?php endforeach; ?>

                    </div>

                </section>

            <?php endif; ?>

        </div>

        <!-- Sidebar -->

        <aside class="sidebar">

            <?php if (!empty($links) || !empty($project['github_url'])): ?>

                <section class="sidebar-card">

                    <h2>Projektlinks</h2>

                    <ul class="project-links">

                        <?php foreach ($links as $link): ?>

                            <li>

                                <a
                                        href="<?= e($link['url']) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                >

                                    <span><?= e($link['title']) ?></span>

                                    <span class="external-icon">↗</span>

                                </a>

                            </li>

                        <?php endforeach; ?>

                        <?php if (!empty($project['github_url'])): ?>

                            <li>

                                <a
                                        href="<?= e($project['github_url']) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                >

                                    <span>GitHub Repository</span>

                                    <span class="external-icon">↗</span>

                                </a>

                            </li>

                        <?php endif; ?>

                    </ul>

                </section>

            <?php endif; ?>

            <?php if (!empty($contributors)): ?>

                <section class="sidebar-card">

                    <h2>Mitwirkende</h2>

                    <div class="contributors-list">

                        <?php foreach ($contributors as $contributor): ?>

                            <div class="contributor">

                                <div class="contributor-name">
                                    <?= e($contributor['name']) ?>
                                </div>

                                <?php if (!empty($contributor['role'])): ?>

                                    <div class="contributor-role">
                                        <?= e($contributor['role']) ?>
                                    </div>

                                <?php endif; ?>

                                <?php if (!empty($contributor['description'])): ?>

                                    <p class="contributor-description">
                                        <?= e($contributor['description']) ?>
                                    </p>

                                <?php endif; ?>

                                <?php if (!empty($contributor['website'])): ?>

                                    <a
                                            class="contributor-website"
                                            href="<?= e($contributor['website']) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                    >
                                        Webseite besuchen ↗
                                    </a>

                                <?php endif; ?>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </section>

            <?php endif; ?>

        </aside>

    </div>

    <a class="back-link" href="projects.php">
        ← Alle Projekte ansehen
    </a>

</main>

</body>
</html>
