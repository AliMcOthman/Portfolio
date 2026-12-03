<?php

require_once __DIR__ . "/config/database.php";

// Function to read JSON files
function readJsonFile($fileName)
{
    $filePath = __DIR__ . "/data/" . $fileName;

    if (!file_exists($filePath)) {
        throw new Exception("Datei nicht gefunden: " . $fileName);
    }

    $content = file_get_contents($filePath);
    $data = json_decode($content, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception(
            "JSON-Fehler in " . $fileName . ": " . json_last_error_msg()
        );
    }

    return $data;
}

try {

    // 1. Create database tables
    $tables = [

        "CREATE TABLE IF NOT EXISTS personal_info (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(150) NOT NULL,
            job_title VARCHAR(150),
            email VARCHAR(150),
            phone VARCHAR(50),
            address VARCHAR(255),
            about TEXT,
            profile_image VARCHAR(255),
            linkedin_url VARCHAR(255),
            github_url VARCHAR(255)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS education (
            id INT AUTO_INCREMENT PRIMARY KEY,
            institution VARCHAR(150) NOT NULL,
            degree VARCHAR(150),
            field_of_study VARCHAR(150),
            start_date DATE,
            end_date DATE,
            description TEXT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS experiences (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company VARCHAR(150) NOT NULL,
            position VARCHAR(150) NOT NULL,
            location VARCHAR(150),
            start_date DATE,
            end_date DATE,
            description TEXT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS projects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            pro_desc TEXT,
            project_datum DATE,
            github_url VARCHAR(255),
            image VARCHAR(255)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS skills (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            category VARCHAR(100),
            level VARCHAR(50)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(150) NOT NULL,
            subject VARCHAR(200),
            message TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            is_read BOOLEAN DEFAULT FALSE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"

    ];

    foreach ($tables as $sql) {
        $pdo->exec($sql);
    }

    // 2. Add missing columns to existing personal_info table
    $columns = [
        "linkedin_url" => "VARCHAR(255)",
        "github_url" => "VARCHAR(255)"
    ];

    foreach ($columns as $column => $definition) {

        $check = $pdo->query("SHOW COLUMNS FROM personal_info");
        $existingColumns = $check->fetchAll(PDO::FETCH_COLUMN);

        if (!in_array($column, $existingColumns)) {
            $pdo->exec(
                "ALTER TABLE personal_info ADD COLUMN $column $definition"
            );
        }
    }

    // 3. Import personal information
    $personal = readJsonFile("personal_info.json");

    if (!is_array($personal) || !isset($personal['full_name'])) {
        throw new Exception("Ungültige persönliche Daten.");
    }

    $check = $pdo->query(
        "SELECT id FROM personal_info ORDER BY id LIMIT 1"
    );

    $personalId = $check->fetchColumn();

    $personalFields = [
        'full_name',
        'job_title',
        'email',
        'phone',
        'address',
        'about',
        'profile_image',
        'linkedin_url',
        'github_url'
    ];

    $personalValues = [];

    foreach ($personalFields as $field) {
        $personalValues[$field] = $personal[$field] ?? null;
    }

    if ($personalId) {

        $sql = "UPDATE personal_info SET
                    full_name = :full_name,
                    job_title = :job_title,
                    email = :email,
                    phone = :phone,
                    address = :address,
                    about = :about,
                    profile_image = :profile_image,
                    linkedin_url = :linkedin_url,
                    github_url = :github_url
                WHERE id = :id";

        $stmt = $pdo->prepare($sql);
        $personalValues['id'] = $personalId;
        $stmt->execute($personalValues);

    } else {

        $sql = "INSERT INTO personal_info (
                    full_name, job_title, email, phone,
                    address, about, profile_image,
                    linkedin_url, github_url
                ) VALUES (
                    :full_name, :job_title, :email, :phone,
                    :address, :about, :profile_image,
                    :linkedin_url, :github_url
                )";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($personalValues);
    }

    // 4. Import education
    $education = readJsonFile("education.json");

    foreach ($education as $item) {

        $check = $pdo->prepare(
            "SELECT id FROM education
             WHERE institution = :institution
             AND degree <=> :degree
             AND start_date <=> :start_date
             LIMIT 1"
        );

        $check->execute([
            ':institution' => $item['institution'],
            ':degree' => $item['degree'] ?? null,
            ':start_date' => $item['start_date'] ?? null
        ]);

        if (!$check->fetch()) {

            $stmt = $pdo->prepare(
                "INSERT INTO education (
                    institution, degree, field_of_study,
                    start_date, end_date, description
                ) VALUES (
                    :institution, :degree, :field_of_study,
                    :start_date, :end_date, :description
                )"
            );

            $stmt->execute([
                ':institution' => $item['institution'],
                ':degree' => $item['degree'] ?? null,
                ':field_of_study' => $item['field_of_study'] ?? null,
                ':start_date' => $item['start_date'] ?? null,
                ':end_date' => $item['end_date'] ?? null,
                ':description' => $item['description'] ?? null
            ]);
        }
    }

    // 5. Import experiences
    $experiences = readJsonFile("experiences.json");

    foreach ($experiences as $item) {

        $check = $pdo->prepare(
            "SELECT id FROM experiences
             WHERE company = :company
             AND position = :position
             AND start_date <=> :start_date
             LIMIT 1"
        );

        $check->execute([
            ':company' => $item['company'],
            ':position' => $item['position'],
            ':start_date' => $item['start_date'] ?? null
        ]);

        if (!$check->fetch()) {

            $stmt = $pdo->prepare(
                "INSERT INTO experiences (
                    company, position, location,
                    start_date, end_date, description
                ) VALUES (
                    :company, :position, :location,
                    :start_date, :end_date, :description
                )"
            );

            $stmt->execute([
                ':company' => $item['company'],
                ':position' => $item['position'],
                ':location' => $item['location'] ?? null,
                ':start_date' => $item['start_date'] ?? null,
                ':end_date' => $item['end_date'] ?? null,
                ':description' => $item['description'] ?? null
            ]);
        }
    }

    // 6. Import projects
    $projects = readJsonFile("projects.json");

    foreach ($projects as $item) {

        $githubUrl = $item['github_url'] ?? null;

        if ($githubUrl) {
            $check = $pdo->prepare(
                "SELECT id FROM projects WHERE github_url = :github_url LIMIT 1"
            );
            $check->execute([':github_url' => $githubUrl]);
        } else {
            $check = $pdo->prepare(
                "SELECT id FROM projects WHERE title = :title LIMIT 1"
            );
            $check->execute([':title' => $item['title']]);
        }

        if (!$check->fetch()) {

            $stmt = $pdo->prepare(
                "INSERT INTO projects (
                    title, pro_desc, project_datum, github_url, image
                ) VALUES (
                    :title, :pro_desc, :project_datum, :github_url, :image
                )"
            );

            $stmt->execute([
                ':title' => $item['title'],
                ':pro_desc' => $item['pro_desc'] ?? null,
                ':project_datum' => $item['project_datum'] ?? null,
                ':github_url' => $githubUrl,
                ':image' => $item['image'] ?? null
            ]);
        }
    }

    // 7. Import skills
    $skills = readJsonFile("skills.json");

    foreach ($skills as $item) {

        $check = $pdo->prepare(
            "SELECT id FROM skills
             WHERE name = :name
             AND category <=> :category
             LIMIT 1"
        );

        $check->execute([
            ':name' => $item['name'],
            ':category' => $item['category'] ?? null
        ]);

        if (!$check->fetch()) {

            $stmt = $pdo->prepare(
                "INSERT INTO skills (name, category, level)
                 VALUES (:name, :category, :level)"
            );

            $stmt->execute([
                ':name' => $item['name'],
                ':category' => $item['category'] ?? null,
                ':level' => $item['level'] ?? null
            ]);
        }
    }

    echo "Alle Daten wurden erfolgreich importiert!";

} catch (PDOException $e) {

    die("Datenbankfehler: " . $e->getMessage());

} catch (Throwable $e) {

    die("Fehler: " . $e->getMessage());

}
