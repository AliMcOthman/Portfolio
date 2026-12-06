<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

// Get all skills ordered by sort_order
$sql = "SELECT * FROM skills
        ORDER BY sort_order ASC, category ASC, name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$skills = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Skills Management</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        h1 {
            color: #333;
        }

        .add-button {
            display: inline-block;
            margin: 15px 0;
            padding: 11px 18px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #f3f4f6;
        }

        tr:hover {
            background: #f9fafb;
        }

        .edit {
            color: #2563eb;
            text-decoration: none;
            margin-right: 10px;
        }

        .delete {
            color: #dc2626;
            text-decoration: none;
        }

        .back {
            display: inline-block;
            margin-top: 25px;
            color: #2563eb;
            text-decoration: none;
        }

        .empty {
            text-align: center;
            color: #777;
            padding: 25px;
        }

        .success {
            color: #15803d;
            background: #dcfce7;
            border: 1px solid #86efac;
            border-radius: 6px;
            padding: 12px 15px;
            margin: 15px 0;
        }
    </style>

</head>

<body>

<div class="container">

    <h1>Skills Management</h1>

    <a href="add_skill.php" class="add-button">
        + Skill hinzufügen
    </a>

    <?php if (isset($_GET['success'])): ?>

        <?php
        $flashMessages = [
            'added' => 'Skill wurde erfolgreich hinzugefügt!',
            'updated' => 'Skill wurde erfolgreich aktualisiert!',
            'deleted' => 'Skill wurde erfolgreich gelöscht!'
        ];
        ?>

        <?php if (isset($flashMessages[$_GET['success']])): ?>

            <p class="success">
                <?= $flashMessages[$_GET['success']] ?>
            </p>

        <?php endif; ?>

    <?php endif; ?>

    <table>

        <thead>
        <tr>
            <th>ID</th>
            <th>Category</th>
            <th>Skill Name</th>
            <th>Level</th>
            <th>Sort Order</th>
            <th>Actions</th>
        </tr>
        </thead>

        <tbody>

        <?php if (!empty($skills)): ?>

            <?php foreach ($skills as $skill): ?>

                <tr>

                    <td>
                        <?= htmlspecialchars($skill['id']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($skill['category'] ?? '') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($skill['name']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($skill['level'] ?? '') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($skill['sort_order']) ?>
                    </td>

                    <td>

                        <a
                            class="edit"
                            href="edit_skill.php?id=<?= $skill['id'] ?>"
                        >
                            Edit
                        </a>

                        <a
                            class="delete"
                            href="delete_skill.php?id=<?= $skill['id'] ?>"
                        >
                            Delete
                        </a>

                    </td>

                </tr>

            <?php endforeach; ?>

        <?php else: ?>

            <tr>
                <td colspan="6" class="empty">
                    Keine Skills vorhanden.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>

    </table>

    <a href="dashboard.php" class="back">
        ← Zurück zum Dashboard
    </a>

</div>

</body>
</html>
