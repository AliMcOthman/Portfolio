<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

// Get all contributors
$sql = "
    SELECT
        c.*,
        COUNT(pc.project_id) AS project_count
    FROM contributors c
    LEFT JOIN project_contributors pc
        ON c.id = pc.contributor_id
    GROUP BY c.id
    ORDER BY c.name ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$contributors = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mitwirkende verwalten</title>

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

        .actions {
            margin: 25px 0;
        }

        .button {
            display: inline-block;
            padding: 10px 16px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-right: 8px;
        }

        .back {
            background: #555;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #eee;
        }

        .edit {
            color: #2563eb;
        }

        .delete {
            color: #dc2626;
        }

        .success {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 5px;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Mitwirkende verwalten</h1>

    <?php if (isset($_GET['success'])): ?>
        <div class="success">
            <?php
            if ($_GET['success'] === 'added') {
                echo "Mitwirkender wurde erfolgreich hinzugefügt.";
            } elseif ($_GET['success'] === 'updated') {
                echo "Mitwirkender wurde erfolgreich aktualisiert.";
            } elseif ($_GET['success'] === 'deleted') {
                echo "Mitwirkender wurde erfolgreich gelöscht.";
            }
            ?>
        </div>
    <?php endif; ?>

    <div class="actions">
        <a href="add_contributor.php" class="button">
            + Mitwirkenden hinzufügen
        </a>

        <a href="projects.php" class="button back">
            Zurück zu Projekten
        </a>
    </div>

    <table>
        <thead>
        <tr>
            <th>Name</th>
            <th>Rolle</th>
            <th>Projekte</th>
            <th>Webseite</th>
            <th>Aktionen</th>
        </tr>
        </thead>

        <tbody>

        <?php if (empty($contributors)): ?>

            <tr>
                <td colspan="5">Keine Mitwirkenden vorhanden.</td>
            </tr>

        <?php else: ?>

            <?php foreach ($contributors as $contributor): ?>

                <tr>
                    <td>
                        <?= htmlspecialchars($contributor['name']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($contributor['role'] ?? '') ?>
                    </td>

                    <td>
                        <?= (int)$contributor['project_count'] ?>
                    </td>

                    <td>
                        <?php if (!empty($contributor['website'])): ?>
                            <a
                                href="<?= htmlspecialchars($contributor['website']) ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                Webseite
                            </a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>

                    <td>
                        <a
                            class="edit"
                            href="edit_contributor.php?id=<?= (int)$contributor['id'] ?>"
                        >
                            Bearbeiten
                        </a>

                        |

                        <a
                            class="delete"
                            href="delete_contributor.php?id=<?= (int)$contributor['id'] ?>"
                        >
                            Löschen
                        </a>
                    </td>
                </tr>

            <?php endforeach; ?>

        <?php endif; ?>

        </tbody>
    </table>

</div>

</body>
</html>
