<?php

require_once './config/database.php';

$stmt = $pdo->prepare("SELECT * FROM projects ORDER BY project_datum DESC");

$stmt->execute();

$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($projects as $project) {
    ?>

    <div class="project-card">

        <h2><?= htmlspecialchars($project['title']) ?></h2>

        <img
                src="<?= 'images/projects/' . htmlspecialchars($project['image']) ?>"
                alt="<?= htmlspecialchars($project['title']) ?>"
                width="300"
        >

        <p>
            <?= htmlspecialchars($project['pro_desc']) ?>
        </p>

        <p>
            <strong>Datum:</strong>
            <?= htmlspecialchars($project['project_datum']) ?>
        </p>

        <a
            href="<?= htmlspecialchars($project['github_url']) ?>"
            target="_blank"
            rel="noopener noreferrer"
        >
            GitHub
        </a>

    </div>

    <hr>

    <?php
}
