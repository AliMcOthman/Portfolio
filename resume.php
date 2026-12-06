<?php

require_once __DIR__ . "/config/database.php";

// Load work experience with related data
$experienceSql = "
    SELECT
        e.id,
        e.start_date,
        e.end_date,
        e.sort_order,
        em.name AS company,
        em.website AS company_website,
        a.title AS position,
        a.description AS activity_description,
        l.name AS location,
        l.description AS location_description
    FROM experiences e
    LEFT JOIN employers em ON e.employer_id = em.id
    LEFT JOIN activities a ON e.activity_id = a.id
    LEFT JOIN locations l ON e.location_id = l.id
    ORDER BY e.sort_order ASC, e.start_date DESC
";

$experienceStmt = $pdo->query($experienceSql);
$experiences = $experienceStmt->fetchAll(PDO::FETCH_ASSOC);

// Load education
$educationStmt = $pdo->query(
        "SELECT * FROM education ORDER BY start_date DESC"
);

$educations = $educationStmt->fetchAll(PDO::FETCH_ASSOC);

// Escape HTML output
function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Date formatting
function formatDate($date)
{
    if (empty($date)) {
        return '';
    }

    return date('m/Y', strtotime($date));
}

?>

<!DOCTYPE html>
<html lang="de">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lebenslauf | Ali Al-Ali</title>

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

        .resume-page {
            max-width: 1150px;
            margin: 0 auto;
            padding: 75px 25px 90px;
        }

        /* Header */

        .resume-header {
            text-align: center;
            max-width: 720px;
            margin: 0 auto 65px;
        }

        .section-label {
            display: inline-block;
            background: rgba(37, 99, 235, .15);
            color: #60a5fa;
            border: 1px solid rgba(59, 130, 246, .25);
            padding: 8px 17px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 22px;
        }

        .resume-header h1 {
            font-size: clamp(32px, 5vw, 46px);
            font-weight: 800;
            letter-spacing: -1.5px;
            color: #f8fafc;
            margin-bottom: 18px;
        }

        .resume-header h1 span {
            color: #3b82f6;
        }

        .resume-header p {
            color: #94a3b8;
            font-size: 15px;
            line-height: 1.9;
        }

        /* Sections */

        .resume-section {
            margin-bottom: 70px;
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 30px;
        }

        .section-icon {
            width: 52px;
            height: 52px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(37, 99, 235, .15);
            border: 1px solid rgba(59, 130, 246, .2);
            color: #60a5fa;
            border-radius: 14px;
            font-size: 23px;
        }

        .section-header h2 {
            color: #f1f5f9;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -.5px;
        }

        .section-header p {
            color: #64748b;
            font-size: 13px;
            margin-top: 6px;
        }

        /* Timeline */

        .timeline {
            position: relative;
            padding-left: 35px;
        }

        .timeline::before {
            content: "";
            position: absolute;
            left: 7px;
            top: 10px;
            bottom: 10px;
            width: 2px;
            background: #263449;
        }

        .timeline-item {
            position: relative;
            margin-bottom: 24px;
        }

        .timeline-item:last-child {
            margin-bottom: 0;
        }

        .timeline-dot {
            position: absolute;
            left: -35px;
            top: 27px;
            width: 16px;
            height: 16px;
            background: #101b2d;
            border: 4px solid #3b82f6;
            border-radius: 50%;
            z-index: 1;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, .08);
        }

        /* Resume Cards */

        .resume-card {
            background: #101b2d;
            border: 1px solid #1e293b;
            border-radius: 15px;
            padding: 27px 30px;
            transition: transform .3s ease,
            border-color .3s ease,
            box-shadow .3s ease;
        }

        .resume-card:hover {
            transform: translateY(-4px);
            border-color: #2563eb;
            box-shadow: 0 15px 35px rgba(0, 0, 0, .2);
        }

        .card-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            margin-bottom: 12px;
        }

        .card-title {
            color: #f1f5f9;
            font-size: 19px;
            font-weight: 700;
            line-height: 1.5;
        }

        .card-company {
            margin-top: 8px;
            color: #60a5fa;
            font-size: 14px;
            font-weight: 600;
        }

        .card-company a {
            color: #60a5fa;
            transition: color .2s;
        }

        .card-company a:hover {
            color: #93c5fd;
            text-decoration: underline;
        }

        /* Date */

        .date-badge {
            display: inline-block;
            white-space: nowrap;
            background: #17243a;
            border: 1px solid #263449;
            color: #60a5fa;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
        }

        /* Location */

        .card-location {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #94a3b8;
            font-size: 13px;
            margin-top: 13px;
        }

        /* Details */

        .details-group {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 20px;
        }

        details {
            flex: 1 1 190px;
            min-width: 0;
            background: #17243a;
            border: 1px solid #263449;
            border-radius: 10px;
            overflow: hidden;
            transition: border-color .2s;
        }

        details[open] {
            border-color: #2563eb;
        }

        summary {
            cursor: pointer;
            list-style: none;
            padding: 14px 15px;
            color: #cbd5e1;
            font-size: 12px;
            font-weight: 600;
            transition: background .2s, color .2s;
        }

        summary::-webkit-details-marker {
            display: none;
        }

        summary::after {
            content: "+";
            float: right;
            color: #60a5fa;
            font-size: 16px;
        }

        details[open] summary::after {
            content: "−";
        }

        summary:hover {
            background: rgba(37, 99, 235, .12);
            color: #60a5fa;
        }

        .details-content {
            padding: 15px;
            border-top: 1px solid #263449;
            color: #94a3b8;
            font-size: 13px;
            line-height: 1.9;
            white-space: pre-line;
        }

        /* Education */

        .education-institution {
            color: #60a5fa;
            font-size: 14px;
            font-weight: 600;
            margin-top: 8px;
        }

        .education-field {
            display: inline-block;
            color: #cbd5e1;
            background: #17243a;
            border: 1px solid #263449;
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 12px;
            margin-top: 15px;
        }

        .education-description {
            color: #94a3b8;
            font-size: 13px;
            line-height: 1.9;
            margin-top: 15px;
            white-space: pre-line;
        }

        /* Empty State */

        .empty-state {
            background: #101b2d;
            border: 1px dashed #334155;
            border-radius: 15px;
            padding: 45px 20px;
            text-align: center;
            color: #94a3b8;
            font-size: 14px;
        }

        .empty-state h3 {
            color: #f1f5f9;
            font-size: 19px;
            margin-bottom: 10px;
        }

        /* Responsive */

        @media (max-width: 650px) {

            .resume-page {
                padding: 45px 18px 65px;
            }

            .resume-header {
                margin-bottom: 45px;
            }

            .resume-section {
                margin-bottom: 50px;
            }

            .section-header h2 {
                font-size: 20px;
            }

            .card-top {
                flex-direction: column;
                gap: 13px;
            }

            .resume-card {
                padding: 22px 18px;
            }

            .date-badge {
                white-space: normal;
            }

            .details-group {
                flex-direction: column;
            }

            details {
                flex: auto;
                width: 100%;
            }

        }

    </style>

</head>

<body>

<?php require_once __DIR__ . "/includes/navbar.php"; ?>

<main class="resume-page">

    <!-- Header -->

    <header class="resume-header">

        <span class="section-label">
            My Professional Journey
        </span>

        <h1>
            Mein <span>Lebenslauf</span>
        </h1>

        <p>
            Ein Überblick über meine beruflichen Erfahrungen,
            meine Ausbildung und meine bisherige Entwicklung
            im Bereich der Software- und Webentwicklung.
        </p>

    </header>


    <!-- Work Experience -->

    <section class="resume-section">

        <div class="section-header">

            <div class="section-icon">💼</div>

            <div>
                <h2>Berufserfahrung</h2>
                <p>Meine bisherigen beruflichen Stationen</p>
            </div>

        </div>

        <?php if (!empty($experiences)): ?>

            <div class="timeline">

                <?php foreach ($experiences as $experience): ?>

                    <?php
                    $startDate = formatDate($experience['start_date']);
                    $endDate = !empty($experience['end_date'])
                            ? formatDate($experience['end_date'])
                            : 'Heute';
                    ?>

                    <article class="timeline-item">

                        <span class="timeline-dot"></span>

                        <div class="resume-card">

                            <div class="card-top">

                                <div>

                                    <h3 class="card-title">
                                        <?= e($experience['position'] ?: 'Berufliche Tätigkeit') ?>
                                    </h3>

                                    <div class="card-company">

                                        <?php if (!empty($experience['company_website'])): ?>

                                            <a
                                                    href="<?= e($experience['company_website']) ?>"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                            >
                                                <?= e($experience['company']) ?> ↗
                                            </a>

                                        <?php else: ?>

                                            <?= e($experience['company']) ?>

                                        <?php endif; ?>

                                    </div>

                                </div>

                                <?php if ($startDate): ?>

                                    <span class="date-badge">
                                        <?= e($startDate) ?> – <?= e($endDate) ?>
                                    </span>

                                <?php endif; ?>

                            </div>

                            <?php if (!empty($experience['location'])): ?>

                                <div class="card-location">
                                    <span>📍</span>
                                    <?= e($experience['location']) ?>
                                </div>

                            <?php endif; ?>

                            <?php if (
                                    !empty($experience['activity_description']) ||
                                    !empty($experience['location_description'])
                            ): ?>

                                <div class="details-group">

                                    <?php if (!empty($experience['activity_description'])): ?>

                                        <details>

                                            <summary>
                                                Tätigkeit näher ansehen
                                            </summary>

                                            <div class="details-content">
                                                <?= e($experience['activity_description']) ?>
                                            </div>

                                        </details>

                                    <?php endif; ?>

                                    <?php if (!empty($experience['location'])): ?>

                                        <details>

                                            <summary>
                                                Informationen zum Ort
                                            </summary>

                                            <div class="details-content">
                                                <?= e($experience['location_description'] ?: 'Keine weiteren Informationen vorhanden.') ?>
                                            </div>

                                        </details>

                                    <?php endif; ?>

                                </div>

                            <?php endif; ?>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-state">
                <h3>Keine Berufserfahrung vorhanden</h3>
                <p>Berufliche Stationen werden hier angezeigt.</p>
            </div>

        <?php endif; ?>

    </section>


    <!-- Education -->

    <section class="resume-section">

        <div class="section-header">

            <div class="section-icon">🎓</div>

            <div>
                <h2>Ausbildung & Weiterbildung</h2>
                <p>Meine akademische und berufliche Ausbildung</p>
            </div>

        </div>

        <?php if (!empty($educations)): ?>

            <div class="timeline">

                <?php foreach ($educations as $education): ?>

                    <?php
                    $startDate = formatDate($education['start_date'] ?? '');
                    $endDate = !empty($education['end_date'])
                            ? formatDate($education['end_date'])
                            : 'Heute';
                    ?>

                    <article class="timeline-item">

                        <span class="timeline-dot"></span>

                        <div class="resume-card">

                            <div class="card-top">

                                <div>

                                    <h3 class="card-title">
                                        <?= e($education['degree'] ?? '') ?>
                                    </h3>

                                    <div class="education-institution">
                                        <?= e($education['institution'] ?? '') ?>
                                    </div>

                                </div>

                                <?php if ($startDate): ?>

                                    <span class="date-badge">
                                        <?= e($startDate) ?> – <?= e($endDate) ?>
                                    </span>

                                <?php endif; ?>

                            </div>

                            <?php if (!empty($education['field_of_study'])): ?>

                                <div class="education-field">
                                    <?= e($education['field_of_study']) ?>
                                </div>

                            <?php endif; ?>

                            <?php if (!empty($education['description'])): ?>

                                <p class="education-description">
                                    <?= e($education['description']) ?>
                                </p>

                            <?php endif; ?>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-state">
                <h3>Keine Ausbildungsdaten vorhanden</h3>
                <p>Ausbildung und Weiterbildung werden hier angezeigt.</p>
            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>
