<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

// Projekte laden
$sql = "
    SELECT *
    FROM projects
    ORDER BY COALESCE(start_date, project_datum) DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="de">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Projects Management</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        h1 {
            color: #333;
        }

        .buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin: 20px 0;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .add-btn {
            background: #2563eb;
        }

        .contributor-btn {
            background: #059669;
        }

        .dashboard-link {
            color: #2563eb;
            text-decoration: none;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th, td {
            padding: 15px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #1e293b;
            color: white;
        }

        img {
            width: 70px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
        }

        .edit {
            color: #2563eb;
            text-decoration: none;
        }

        .delete {
            color: #dc2626;
            text-decoration: none;
        }

        .success {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            border-radius: 5px;
            margin-top: 15px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

    </style>

</head>

<body>

<div class="container">

    <h1>Projects Management</h1>

    <a class="dashboard-link" href="dashboard.php">
        ← Dashboard
    </a>

    <div class="buttons">

        <a href="add_project.php" class="btn add-btn">
            + Neues Projekt hinzufügen
        </a>

        <a href="contributors.php" class="btn contributor-btn">
            Mitarbeiter / Mitwirkende verwalten
        </a>

    </div>

    <?php if (isset($_GET['success'])): ?>

        <p class="success">
            <?= $_GET['success'] === 'deleted'
                ? 'Projekt wurde erfolgreich gelöscht!'
                : ($_GET['success'] === 'updated'
                    ? 'Projekt wurde erfolgreich aktualisiert!'
                    : 'Projekt wurde erfolgreich hinzugefügt!') ?>
        </p>

    <?php endif; ?>


    <div class="table-wrapper">

        <table>

            <thead>

            <tr>
                <th>ID</th>
                <th>Bild</th>
                <th>Titel</th>
                <th>Zeitraum</th>
                <th>GitHub</th>
                <th>Aktionen</th>
            </tr>

            </thead>

            <tbody>

            <?php if (!empty($projects)): ?>

                <?php foreach ($projects as $project): ?>

                    <?php

                    $startDate = $project['start_date']
                            ?: $project['project_datum'];

                    $endDate = $project['end_date'];

                    $period = '';

                    if ($startDate) {
                        $period = date('m/Y', strtotime($startDate));
                    }

                    if ($endDate) {
                        $period .= ' - ' . date('m/Y', strtotime($endDate));
                    }

                    ?>

                    <tr>

                        <td>
                            <?= (int)$project['id'] ?>
                        </td>

                        <td>

                            <?php if (!empty($project['image'])): ?>

                                <img
                                        src="../images/projects/<?= htmlspecialchars($project['image'], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="Project"
                                >

                            <?php else: ?>

                                Kein Bild

                            <?php endif; ?>

                        </td>

                        <td>
                            <?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($period, ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>

                            <?php if (!empty($project['github_url'])): ?>

                                <a
                                        href="<?= htmlspecialchars($project['github_url'], ENT_QUOTES, 'UTF-8') ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                >
                                    GitHub
                                </a>

                            <?php endif; ?>

                        </td>

                        <td>

                            <a
                                    class="edit"
                                    href="edit_project.php?id=<?= (int)$project['id'] ?>"
                            >
                                Edit
                            </a>

                            |

                            <a
                                    class="delete"
                                    href="delete_project.php?id=<?= (int)$project['id'] ?>"
                            >
                                Delete
                            </a>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6">
                        Keine Projekte gefunden.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
