<?php

session_start();

// Admin Login prüfen
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

// Dashboard statistics
$totalProjects = $pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn();
$totalInfo = $pdo->query("SELECT COUNT(*) FROM personal_info")->fetchColumn();
$totalSkills = $pdo->query("SELECT COUNT(*) FROM skills")->fetchColumn();
$totalExperiences = $pdo->query("SELECT COUNT(*) FROM experiences")->fetchColumn();
$totalEducation = $pdo->query("SELECT COUNT(*) FROM education")->fetchColumn();

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Portfolio</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }

        /* Header */

        .header {
            background: #0f172a;
            color: white;
            padding: 22px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 24px;
        }

        .header p {
            color: #94a3b8;
            margin-top: 5px;
            font-size: 13px;
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        .header a {
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 6px;
            font-size: 14px;
            color: white;
        }

        .website-btn {
            background: #2563eb;
        }

        .logout-btn {
            background: #dc2626;
        }

        /* Main Container */

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 25px;
        }

        .welcome {
            margin-bottom: 30px;
        }

        .welcome h2 {
            font-size: 26px;
            margin-bottom: 8px;
        }

        .welcome p {
            color: #64748b;
        }

        /* Statistics */

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-left: 4px solid #2563eb;
        }

        .stat-card h3 {
            font-size: 15px;
            color: #64748b;
            margin-bottom: 15px;
        }

        .stat-card p {
            font-size: 32px;
            font-weight: bold;
            color: #0f172a;
        }

        /* Management Section */

        .section-title {
            font-size: 21px;
            margin-bottom: 20px;
        }

        .management-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .management-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: 0.2s;
        }

        .management-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .management-card h3 {
            font-size: 18px;
            margin-bottom: 10px;
        }

        .management-card p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .btn {
            display: inline-block;
            text-decoration: none;
            padding: 9px 13px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: bold;
            color: white;
            background: #2563eb;
        }

        .btn-add {
            background: #16a34a;
        }

        .btn-secondary {
            background: #475569;
        }

        .footer {
            text-align: center;
            color: #94a3b8;
            margin: 50px 0 20px;
            font-size: 13px;
        }

        @media (max-width: 600px) {
            .header {
                padding: 20px;
                flex-direction: column;
                align-items: flex-start;
                gap: 18px;
            }

            .header-actions {
                flex-wrap: wrap;
            }

            .container {
                margin-top: 25px;
            }

            .welcome h2 {
                font-size: 22px;
            }
        }

    </style>
</head>

<body>

<!-- Header -->

<header class="header">

    <div>
        <h1>Portfolio Admin</h1>
        <p>Verwaltung deiner Portfolio-Website</p>
    </div>

    <div class="header-actions">

        <a href="../index.php" target="_blank" class="website-btn">
            Website ansehen
        </a>

        <a href="logout.php" class="logout-btn">
            Logout
        </a>

    </div>

</header>


<main class="container">

    <!-- Welcome -->

    <section class="welcome">

        <h2>Willkommen im Dashboard 👋</h2>

        <p>
            Hier kannst du alle Inhalte deiner Portfolio-Website verwalten.
        </p>

    </section>


    <!-- Statistics -->

    <h2 class="section-title">Übersicht</h2>

    <section class="stats">

        <div class="stat-card">
            <h3>Projekte</h3>
            <p><?= (int)$totalProjects ?></p>
        </div>

        <div class="stat-card">
            <h3>Skills</h3>
            <p><?= (int)$totalSkills ?></p>
        </div>

        <div class="stat-card">
            <h3>Berufserfahrung</h3>
            <p><?= (int)$totalExperiences ?></p>
        </div>

        <div class="stat-card">
            <h3>Ausbildung</h3>
            <p><?= (int)$totalEducation ?></p>
        </div>

        <div class="stat-card">
            <h3>Persönliche Informationen</h3>
            <p><?= (int)$totalInfo ?></p>
        </div>

    </section>


    <!-- Management -->

    <h2 class="section-title">Inhalte verwalten</h2>

    <section class="management-grid">


        <!-- Projects -->

        <div class="management-card">

            <h3>📁 Projekte</h3>

            <p>
                Projekte anzeigen, hinzufügen, bearbeiten und löschen.
            </p>

            <div class="actions">

                <a href="projects.php" class="btn">
                    Projekte verwalten
                </a>

                <a href="add_project.php" class="btn btn-add">
                    + Neues Projekt
                </a>

            </div>

        </div>


        <!-- Skills -->

        <div class="management-card">

            <h3>💻 Skills</h3>

            <p>
                Deine technischen und persönlichen Fähigkeiten verwalten.
            </p>

            <div class="actions">

                <a href="skills.php" class="btn">
                    Skills verwalten
                </a>

                <a href="add_skill.php" class="btn btn-add">
                    + Neuer Skill
                </a>

            </div>

        </div>


        <!-- Experience -->

        <div class="management-card">

            <h3>💼 Berufserfahrung</h3>

            <p>
                Berufliche Erfahrungen hinzufügen und bearbeiten.
            </p>

            <div class="actions">

                <a href="cv.php" class="btn btn-secondary">
                    CV verwalten
                </a>

                <a href="add_experience.php" class="btn btn-add">
                    + Neue Erfahrung
                </a>

            </div>

        </div>


        <!-- Education -->

        <div class="management-card">

            <h3>🎓 Ausbildung</h3>

            <p>
                Deine schulische und akademische Ausbildung verwalten.
            </p>

            <div class="actions">

                <a href="cv.php" class="btn btn-secondary">
                    CV verwalten
                </a>

                <a href="add_education.php" class="btn btn-add">
                    + Neue Ausbildung
                </a>

            </div>

        </div>


        <!-- Contributors -->

        <div class="management-card">

            <h3>👥 Projektmitarbeiter</h3>

            <p>
                Mitarbeiter und Mitwirkende deiner Projekte verwalten.
            </p>

            <div class="actions">

                <a href="contributors.php" class="btn">
                    Mitarbeiter verwalten
                </a>

                <a href="add_contributor.php" class="btn btn-add">
                    + Neuer Mitarbeiter
                </a>

            </div>

        </div>


        <!-- Personal Information -->

        <div class="management-card">

            <h3>👤 Persönliche Informationen</h3>

            <p>
                Persönliche Informationen und Profilinformationen verwalten.
            </p>

            <div class="actions">

                <a href="../index.php" target="_blank" class="btn btn-secondary">
                    Website ansehen
                </a>

            </div>

        </div>


    </section>


    <footer class="footer">

        Portfolio Admin Panel

    </footer>

</main>

</body>
</html>
