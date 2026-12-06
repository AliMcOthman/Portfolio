<?php

require_once __DIR__ . '/config/database.php';

// Projekte aus der Datenbank laden
$stmt = $pdo->prepare("
    SELECT *
    FROM projects
    ORDER BY COALESCE(start_date, project_datum) DESC
");

$stmt->execute();
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Meine Projekte | Ali Al-Ali</title>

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

        .projects-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 75px 25px 90px;
        }

        /* Header */

        .projects-header {
            text-align: center;
            max-width: 720px;
            margin: 0 auto 55px;
        }

        .section-label {
            display: inline-block;
            background: rgba(37, 99, 235, 0.15);
            color: #60a5fa;
            border: 1px solid rgba(59, 130, 246, 0.25);
            padding: 8px 17px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 22px;
        }

        .projects-header h1 {
            font-size: clamp(32px, 5vw, 46px);
            font-weight: 800;
            margin-bottom: 18px;
            letter-spacing: -1.5px;
            color: #f8fafc;
        }

        .projects-header h1 span {
            color: #3b82f6;
        }

        .projects-header p {
            color: #94a3b8;
            font-size: 15px;
            line-height: 1.9;
        }

        /* Projects Grid */

        .projects-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 28px;
        }

        /* Project Card */

        .project-card {
            background: #101b2d;
            border: 1px solid #1e293b;
            border-radius: 16px;
            overflow: hidden;
            transition: transform 0.3s ease, border-color 0.3s ease,
            box-shadow 0.3s ease;
        }

        .project-card:hover {
            transform: translateY(-7px);
            border-color: #2563eb;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.25);
        }

        .project-card a {
            display: block;
            height: 100%;
            color: inherit;
            text-decoration: none;
        }

        /* Image */

        .project-image {
            position: relative;
            height: 230px;
            overflow: hidden;
            background: #17243a;
        }

        .project-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.5s ease;
        }

        .project-card:hover .project-image img {
            transform: scale(1.06);
        }

        .image-placeholder {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            font-size: 14px;
            background: #17243a;
        }

        /* Content */

        .project-card-content {
            padding: 25px;
        }

        .project-card h2 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 13px;
            color: #f1f5f9;
            line-height: 1.4;
        }

        .project-card p {
            color: #94a3b8;
            font-size: 14px;
            line-height: 1.8;
        }

        /* Period */

        .project-period {
            display: inline-block;
            margin-top: 20px;
            padding: 8px 12px;
            border-radius: 7px;
            background: rgba(59, 130, 246, 0.12);
            border: 1px solid rgba(59, 130, 246, 0.2);
            color: #93c5fd !important;
            font-size: 12px !important;
            font-weight: 600;
        }

        /* More Link */

        .project-more {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 22px;
            padding-top: 17px;
            border-top: 1px solid #263449;
            color: #60a5fa;
            font-size: 14px;
            font-weight: 700;
        }

        .project-more .arrow {
            font-size: 19px;
            transition: transform 0.2s ease;
        }

        .project-card:hover .project-more .arrow {
            transform: translateX(5px);
        }

        /* Empty State */

        .no-projects {
            text-align: center;
            padding: 65px 20px;
            background: #101b2d;
            border: 1px solid #1e293b;
            border-radius: 16px;
        }

        .no-projects h2 {
            color: #f1f5f9;
            font-size: 21px;
            margin-bottom: 12px;
        }

        .no-projects p {
            color: #94a3b8;
            font-size: 14px;
        }

        /* Responsive */

        @media (max-width: 650px) {
            .projects-container {
                padding: 45px 18px 65px;
            }

            .projects-header {
                margin-bottom: 35px;
            }

            .projects-grid {
                grid-template-columns: 1fr;
                gap: 22px;
            }

            .project-image {
                height: 205px;
            }

            .project-card-content {
                padding: 21px;
            }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . "/includes/navbar.php"; ?>

<main class="projects-container">

    <header class="projects-header">

        <span class="section-label">
            My Portfolio
        </span>

        <h1>
            Meine <span>Projekte</span>
        </h1>

        <p>
            Hier findest du eine Auswahl meiner bisherigen Projekte,
            bei denen ich moderne Technologien und kreative Lösungen
            miteinander verbunden habe.
        </p>

    </header>

    <?php if (empty($projects)): ?>

        <div class="no-projects">

            <h2>Keine Projekte vorhanden</h2>

            <p>
                Zurzeit sind keine Projekte verfügbar.
            </p>

        </div>

    <?php else: ?>

        <div class="projects-grid">

            <?php foreach ($projects as $project): ?>

                <?php

                $shortDescription = $project['short_description']
                        ?: $project['pro_desc'];

                $startDate = $project['start_date']
                        ?: $project['project_datum'];

                $endDate = $project['end_date'];

                $period = '';

                if ($startDate) {
                    $period = date('m/Y', strtotime($startDate));
                }

                if ($endDate) {
                    $period .= ' - ' . date('m/Y', strtotime($endDate));
                } elseif ($startDate) {
                    $period .= ' - Heute';
                }

                ?>

                <article class="project-card">

                    <a href="project_details.php?id=<?= (int)$project['id'] ?>">

                        <div class="project-image">

                            <?php if (!empty($project['image'])): ?>

                                <img
                                        src="<?= htmlspecialchars('images/projects/' . $project['image'], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?>"
                                        loading="lazy"
                                >

                            <?php else: ?>

                                <div class="image-placeholder">
                                    Kein Projektbild vorhanden
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="project-card-content">

                            <h2>
                                <?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?>
                            </h2>

                            <p>
                                <?= htmlspecialchars($shortDescription ?? '', ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <?php if ($period): ?>

                                <p class="project-period">
                                    Zeitraum:
                                    <?= htmlspecialchars($period, ENT_QUOTES, 'UTF-8') ?>
                                </p>

                            <?php endif; ?>

                            <div class="project-more">

                                <span>Projekt ansehen</span>

                                <span class="arrow">→</span>

                            </div>

                        </div>

                    </a>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</main>

</body>
</html>
