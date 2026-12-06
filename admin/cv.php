<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

// HTML escaping
function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Ausbildung aus der Datenbank laden
$sql = "SELECT * FROM education
        ORDER BY sort_order ASC, start_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$education = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Berufserfahrungen mit JOIN laden
$sql = "SELECT
            e.id,
            e.sort_order,
            e.start_date,
            e.end_date,
            em.name AS company,
            em.website AS company_website,
            a.title AS position,
            a.description AS activity_description,
            l.name AS location,
            l.description AS location_description

        FROM experiences e

        LEFT JOIN employers em
            ON e.employer_id = em.id

        LEFT JOIN activities a
            ON e.activity_id = a.id

        LEFT JOIN locations l
            ON e.location_id = l.id

        ORDER BY e.sort_order ASC, e.start_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$experiences = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Lebenslauf verwalten | Admin</title>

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
            color: #e2e8f0;
            min-height: 100vh;
        }

        a {
            text-decoration: none;
        }

        button {
            font: inherit;
        }

        .admin-container {
            width: min(1250px, calc(100% - 40px));
            margin: 0 auto;
            padding: 45px 0 70px;
        }

        /* Header */

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 35px;
        }

        .header-label {
            display: block;
            color: #60a5fa;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 12px;
        }

        .page-header h1 {
            color: #f8fafc;
            font-size: clamp(26px, 4vw, 36px);
            font-weight: 800;
            letter-spacing: -1px;
            margin-bottom: 9px;
        }

        .page-header p {
            color: #64748b;
            font-size: 13px;
            line-height: 1.7;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 12px 17px;
            color: #cbd5e1;
            background: #111c31;
            border: 1px solid #26354d;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            transition: .2s;
        }

        .back-button:hover {
            color: #fff;
            border-color: #3b82f6;
            background: #17243a;
        }

        /* Overview */

        .overview {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
            margin-bottom: 40px;
        }

        .overview-card {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 22px;
            background: #0d1628;
            border: 1px solid #1e293b;
            border-radius: 12px;
        }

        .overview-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            background: rgba(37, 99, 235, .13);
            border: 1px solid rgba(59, 130, 246, .2);
            border-radius: 10px;
            color: #60a5fa;
            font-size: 21px;
        }

        .overview-card h3 {
            color: #94a3b8;
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 6px;
        }

        .overview-card strong {
            color: #f8fafc;
            font-size: 25px;
            font-weight: 800;
        }

        /* Sections */

        .content-section {
            margin-bottom: 35px;
            background: #0d1628;
            border: 1px solid #1e293b;
            border-radius: 13px;
            overflow: hidden;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 23px 25px;
            border-bottom: 1px solid #1e293b;
        }

        .section-title {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .section-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 39px;
            height: 39px;
            background: #17243a;
            border-radius: 9px;
            color: #60a5fa;
            font-size: 17px;
        }

        .section-title h2 {
            color: #f8fafc;
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .section-title p {
            color: #64748b;
            font-size: 11px;
        }

        /* Add button */

        .add-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 15px;
            color: #fff;
            background: #2563eb;
            border: 1px solid #2563eb;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            transition: .2s;
        }

        .add-button:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }

        /* Table */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            white-space: nowrap;
        }

        thead {
            background: #111c31;
        }

        th {
            padding: 15px 20px;
            color: #64748b;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .8px;
            text-transform: uppercase;
        }

        td {
            padding: 17px 20px;
            color: #94a3b8;
            font-size: 12px;
            border-top: 1px solid #1e293b;
        }

        tbody tr {
            transition: background .2s;
        }

        tbody tr:hover {
            background: rgba(30, 41, 59, .35);
        }

        .id-cell {
            color: #64748b;
            font-weight: 600;
        }

        .sort-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 29px;
            padding: 5px 8px;
            color: #93c5fd;
            background: rgba(37, 99, 235, .12);
            border: 1px solid rgba(59, 130, 246, .18);
            border-radius: 5px;
            font-size: 11px;
        }

        .primary-text {
            color: #e2e8f0;
            font-weight: 600;
        }

        .secondary-text {
            display: block;
            color: #64748b;
            font-size: 11px;
            margin-top: 5px;
        }

        .period {
            color: #94a3b8;
            font-size: 11px;
        }

        /* Actions */

        .actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .action-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 11px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            transition: .2s;
        }

        .edit-button {
            color: #93c5fd;
            background: rgba(37, 99, 235, .12);
            border: 1px solid rgba(59, 130, 246, .2);
        }

        .edit-button:hover {
            background: rgba(37, 99, 235, .25);
        }

        .delete-button {
            color: #fca5a5;
            background: rgba(220, 38, 38, .10);
            border: 1px solid rgba(220, 38, 38, .2);
        }

        .delete-button:hover {
            background: rgba(220, 38, 38, .22);
        }

        /* Empty state */

        .empty-state {
            padding: 50px 20px;
            text-align: center;
        }

        .empty-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 55px;
            height: 55px;
            margin-bottom: 15px;
            color: #64748b;
            background: #17243a;
            border-radius: 50%;
            font-size: 22px;
        }

        .empty-state h3 {
            color: #cbd5e1;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .empty-state p {
            color: #64748b;
            font-size: 12px;
        }

        /* Footer */

        .page-footer {
            padding-top: 20px;
            border-top: 1px solid #1e293b;
            color: #475569;
            font-size: 11px;
            text-align: center;
        }

        /* Responsive */

        @media (max-width: 700px) {
            .admin-container {
                width: min(100% - 28px, 1250px);
                padding-top: 30px;
            }

            .page-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .overview {
                gap: 10px;
            }

            .overview-card {
                padding: 15px;
                gap: 11px;
            }

            .overview-icon {
                width: 40px;
                height: 40px;
                font-size: 17px;
            }

            .overview-card strong {
                font-size: 21px;
            }

            .section-header {
                align-items: flex-start;
                flex-direction: column;
                padding: 18px;
            }

            .add-button {
                width: 100%;
            }

            th,
            td {
                padding: 14px;
            }
        }

        @media (max-width: 420px) {
            .overview {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<main class="admin-container">

    <!-- Page Header -->

    <header class="page-header">

        <div>
            <span class="header-label">Administration / Portfolio</span>

            <h1>Lebenslauf verwalten</h1>

            <p>
                Verwalten Sie Ihre Ausbildung und beruflichen Erfahrungen.
            </p>
        </div>

        <a href="dashboard.php" class="back-button">
            <span>←</span>
            Dashboard
        </a>

    </header>


    <!-- Overview -->

    <section class="overview">

        <div class="overview-card">

            <div class="overview-icon">🎓</div>

            <div>
                <h3>Ausbildungen</h3>
                <strong><?= count($education) ?></strong>
            </div>

        </div>


        <div class="overview-card">

            <div class="overview-icon">💼</div>

            <div>
                <h3>Berufserfahrungen</h3>
                <strong><?= count($experiences) ?></strong>
            </div>

        </div>

    </section>


    <!-- Education Section -->

    <section class="content-section">

        <div class="section-header">

            <div class="section-title">

                <div class="section-icon">🎓</div>

                <div>
                    <h2>Ausbildung</h2>
                    <p>Akademische Ausbildung und Weiterbildungen</p>
                </div>

            </div>

            <a href="add_education.php" class="add-button">
                <span>+</span>
                Neue Ausbildung
            </a>

        </div>


        <?php if (empty($education)): ?>

            <div class="empty-state">

                <div class="empty-icon">🎓</div>

                <h3>Keine Ausbildung vorhanden</h3>

                <p>Fügen Sie Ihre erste Ausbildung hinzu.</p>

            </div>

        <?php else: ?>

            <div class="table-wrapper">

                <table>

                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Sortierung</th>
                        <th>Institution</th>
                        <th>Abschluss</th>
                        <th>Fachrichtung</th>
                        <th>Zeitraum</th>
                        <th>Aktionen</th>
                    </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($education as $item): ?>

                        <tr>

                            <td class="id-cell">
                                #<?= e($item['id']) ?>
                            </td>

                            <td>
                                <span class="sort-badge">
                                    <?= e($item['sort_order']) ?>
                                </span>
                            </td>

                            <td>
                                <span class="primary-text">
                                    <?= e($item['institution']) ?>
                                </span>
                            </td>

                            <td>
                                <?= e($item['degree'] ?? '') ?>
                            </td>

                            <td>
                                <?= e($item['field_of_study'] ?? '') ?>
                            </td>

                            <td class="period">
                                <?= e($item['start_date'] ?? '') ?>
                                –
                                <?= e($item['end_date'] ?? 'Heute') ?>
                            </td>

                            <td>

                                <div class="actions">

                                    <a
                                            href="edit_education.php?id=<?= e($item['id']) ?>"
                                            class="action-button edit-button"
                                    >
                                        Bearbeiten
                                    </a>

                                    <a
                                            href="delete_education.php?id=<?= e($item['id']) ?>"
                                            class="action-button delete-button"
                                            onclick="return confirm('Möchten Sie diese Ausbildung wirklich löschen?');"
                                    >
                                        Löschen
                                    </a>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>


    <!-- Experience Section -->

    <section class="content-section">

        <div class="section-header">

            <div class="section-title">

                <div class="section-icon">💼</div>

                <div>
                    <h2>Berufserfahrung</h2>
                    <p>Berufliche Stationen und Tätigkeiten</p>
                </div>

            </div>

            <a href="add_experience.php" class="add-button">
                <span>+</span>
                Neue Berufserfahrung
            </a>

        </div>


        <?php if (empty($experiences)): ?>

            <div class="empty-state">

                <div class="empty-icon">💼</div>

                <h3>Keine Berufserfahrung vorhanden</h3>

                <p>Fügen Sie Ihre erste Berufserfahrung hinzu.</p>

            </div>

        <?php else: ?>

            <div class="table-wrapper">

                <table>

                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Sortierung</th>
                        <th>Unternehmen</th>
                        <th>Position</th>
                        <th>Standort</th>
                        <th>Zeitraum</th>
                        <th>Aktionen</th>
                    </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($experiences as $item): ?>

                        <tr>

                            <td class="id-cell">
                                #<?= e($item['id']) ?>
                            </td>

                            <td>
                                <span class="sort-badge">
                                    <?= e($item['sort_order']) ?>
                                </span>
                            </td>

                            <td>
                                <span class="primary-text">
                                    <?= e($item['company']) ?>
                                </span>
                            </td>

                            <td>
                                <?= e($item['position']) ?>
                            </td>

                            <td>
                                <?= e($item['location']) ?>
                            </td>

                            <td class="period">
                                <?= e($item['start_date'] ?? '') ?>
                                –
                                <?= e($item['end_date'] ?? 'Heute') ?>
                            </td>

                            <td>

                                <div class="actions">

                                    <a
                                            href="edit_experience.php?id=<?= e($item['id']) ?>"
                                            class="action-button edit-button"
                                    >
                                        Bearbeiten
                                    </a>

                                    <a
                                            href="delete_experience.php?id=<?= e($item['id']) ?>"
                                            class="action-button delete-button"
                                            onclick="return confirm('Möchten Sie diese Berufserfahrung wirklich löschen?');"
                                    >
                                        Löschen
                                    </a>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>


    <footer class="page-footer">
        Portfolio Admin Panel · Lebenslaufverwaltung
    </footer>

</main>

</body>
</html>
