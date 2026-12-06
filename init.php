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
            description TEXT,
            sort_order INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Employers table
        "CREATE TABLE IF NOT EXISTS employers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            website VARCHAR(255) NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Activities table
        "CREATE TABLE IF NOT EXISTS activities (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(150) NOT NULL,
            description TEXT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Locations table
        "CREATE TABLE IF NOT EXISTS locations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            description TEXT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Experiences table
        // Old columns are temporarily kept for compatibility
        "CREATE TABLE IF NOT EXISTS experiences (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company VARCHAR(150) NOT NULL,
            position VARCHAR(150) NOT NULL,
            location VARCHAR(150) NULL,
            start_date DATE NULL,
            end_date DATE NULL,
            description TEXT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            employer_id INT NULL,
            activity_id INT NULL,
            location_id INT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS projects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            short_description VARCHAR(500) NULL,
            detailed_description LONGTEXT NULL,
            pro_desc TEXT NULL,
            project_datum DATE NULL,
            start_date DATE NULL,
            end_date DATE NULL,
            github_url VARCHAR(255) NULL,
            image VARCHAR(255) NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Admin accounts for the login
        "CREATE TABLE IF NOT EXISTS admin_users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) NOT NULL UNIQUE,
            email VARCHAR(150) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Contributors for projects
        "CREATE TABLE IF NOT EXISTS contributors (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            role VARCHAR(150) NULL,
            description TEXT NULL,
            website VARCHAR(255) NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Additional project images
        "CREATE TABLE IF NOT EXISTS project_images (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            image_path VARCHAR(255) NOT NULL,
            alt_text VARCHAR(255) NULL,
            sort_order INT NULL DEFAULT 0,
            FOREIGN KEY (project_id)
                REFERENCES projects (id)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Additional project links
        "CREATE TABLE IF NOT EXISTS project_links (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            title VARCHAR(150) NOT NULL,
            url VARCHAR(500) NOT NULL,
            FOREIGN KEY (project_id)
                REFERENCES projects (id)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        // Project-contributor assignments
        "CREATE TABLE IF NOT EXISTS project_contributors (
            project_id INT NOT NULL,
            contributor_id INT NOT NULL,
            PRIMARY KEY (project_id, contributor_id),
            FOREIGN KEY (project_id)
                REFERENCES projects (id)
                ON DELETE CASCADE,
            FOREIGN KEY (contributor_id)
                REFERENCES contributors (id)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS skills (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            category VARCHAR(100),
            level VARCHAR(50),
            description TEXT NULL,
            sort_order INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            company VARCHAR(150) NULL,
            email VARCHAR(150) NOT NULL,
            contact_options VARCHAR(100) NULL,
            subject VARCHAR(200) NULL,
            request_type ENUM('Jobofferte','Rückfrage','Anderes') NULL,
            message TEXT NOT NULL,
            file_path VARCHAR(500) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            is_read TINYINT(1) DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"

    ];

    foreach ($tables as $sql) {
        $pdo->exec($sql);
    }


    // 2. Add missing columns to existing tables

    $columnsToCheck = [

        "personal_info" => [
            "linkedin_url" => "VARCHAR(255)",
            "github_url" => "VARCHAR(255)"
        ],

        "education" => [
            "sort_order" => "INT NOT NULL DEFAULT 0"
        ],

        "experiences" => [
            "sort_order" => "INT NOT NULL DEFAULT 0",
            "employer_id" => "INT NULL",
            "activity_id" => "INT NULL",
            "location_id" => "INT NULL"
        ],

        "projects" => [
            "short_description" => "VARCHAR(500) NULL",
            "detailed_description" => "LONGTEXT NULL",
            "start_date" => "DATE NULL",
            "end_date" => "DATE NULL"
        ],

        "messages" => [
            "company" => "VARCHAR(150) NULL",
            "contact_options" => "VARCHAR(100) NULL",
            "request_type" => "ENUM('Jobofferte','Rückfrage','Anderes') NULL",
            "file_path" => "VARCHAR(500) NULL"
        ],

        "skills" => [
            "sort_order" => "INT NOT NULL DEFAULT 0",
            "description" => "TEXT NULL"
        ]

    ];

    foreach ($columnsToCheck as $tableName => $columns) {

        $check = $pdo->query("SHOW COLUMNS FROM `$tableName`");
        $existingColumns = $check->fetchAll(PDO::FETCH_COLUMN);

        foreach ($columns as $column => $definition) {

            if (!in_array($column, $existingColumns, true)) {

                $pdo->exec(
                    "ALTER TABLE `$tableName`
                     ADD COLUMN `$column` $definition"
                );

            }
        }
    }


    // 3. Add foreign keys if they do not already exist

    $foreignKeys = [

        "fk_experiences_employer" => [
            "column" => "employer_id",
            "reference_table" => "employers"
        ],

        "fk_experiences_activity" => [
            "column" => "activity_id",
            "reference_table" => "activities"
        ],

        "fk_experiences_location" => [
            "column" => "location_id",
            "reference_table" => "locations"
        ]

    ];

    foreach ($foreignKeys as $constraintName => $foreignKey) {

        $check = $pdo->prepare(
            "SELECT COUNT(*)
             FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE()
             AND TABLE_NAME = 'experiences'
             AND CONSTRAINT_NAME = :constraint_name"
        );

        $check->execute([
            ':constraint_name' => $constraintName
        ]);

        $exists = (int) $check->fetchColumn();

        if ($exists === 0) {

            $column = $foreignKey['column'];
            $referenceTable = $foreignKey['reference_table'];

            $pdo->exec(
                "ALTER TABLE experiences
                 ADD CONSTRAINT `$constraintName`
                 FOREIGN KEY (`$column`)
                 REFERENCES `$referenceTable` (id)"
            );

        }
    }


    // 4. Import personal information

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


    // 5. Import education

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


    // 6. Import experiences (legacy fields)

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


    // 7. Transfer old experience data into normalized tables

    // Import employers without creating duplicates
    $pdo->exec(
        "INSERT INTO employers (name)
         SELECT DISTINCT e.company
         FROM experiences e
         WHERE e.company IS NOT NULL
         AND e.company != ''
         AND NOT EXISTS (
             SELECT 1
             FROM employers em
             WHERE em.name = e.company
         )"
    );


    // Import activities without creating duplicates
    $pdo->exec(
        "INSERT INTO activities (title, description)
         SELECT DISTINCT e.position, e.description
         FROM experiences e
         WHERE e.position IS NOT NULL
         AND e.position != ''
         AND NOT EXISTS (
             SELECT 1
             FROM activities a
             WHERE a.title = e.position
             AND a.description <=> e.description
         )"
    );


    // Import locations without creating duplicates
    $pdo->exec(
        "INSERT INTO locations (name)
         SELECT DISTINCT e.location
         FROM experiences e
         WHERE e.location IS NOT NULL
         AND e.location != ''
         AND NOT EXISTS (
             SELECT 1
             FROM locations l
             WHERE l.name = e.location
         )"
    );


    // Link experiences to employers
    $pdo->exec(
        "UPDATE experiences e
         SET e.employer_id = (
             SELECT MIN(em.id)
             FROM employers em
             WHERE em.name = e.company
         )
         WHERE e.employer_id IS NULL"
    );


    // Link experiences to activities
    $pdo->exec(
        "UPDATE experiences e
         SET e.activity_id = (
             SELECT MIN(a.id)
             FROM activities a
             WHERE a.title = e.position
             AND a.description <=> e.description
         )
         WHERE e.activity_id IS NULL"
    );


    // Link experiences to locations
    $pdo->exec(
        "UPDATE experiences e
         SET e.location_id = (
             SELECT MIN(l.id)
             FROM locations l
             WHERE l.name = e.location
         )
         WHERE e.location_id IS NULL
         AND e.location IS NOT NULL"
    );


    // 8. Import projects

    $projects = readJsonFile("projects.json");

    foreach ($projects as $item) {

        $githubUrl = $item['github_url'] ?? null;

        if ($githubUrl) {

            $check = $pdo->prepare(
                "SELECT id FROM projects
                 WHERE github_url = :github_url
                 LIMIT 1"
            );

            $check->execute([
                ':github_url' => $githubUrl
            ]);

        } else {

            $check = $pdo->prepare(
                "SELECT id FROM projects
                 WHERE title = :title
                 LIMIT 1"
            );

            $check->execute([
                ':title' => $item['title']
            ]);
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


    // 9. Import skills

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
                "INSERT INTO skills (
                    name, category, level, description
                ) VALUES (
                    :name, :category, :level, :description
                )"
            );

            $stmt->execute([
                ':name' => $item['name'],
                ':category' => $item['category'] ?? null,
                ':level' => $item['level'] ?? null,
                ':description' => $item['description'] ?? null
            ]);
        }
    }


    echo "Alle Daten wurden erfolgreich importiert!";

} catch (PDOException $e) {

    die("Datenbankfehler: " . $e->getMessage());

} catch (Throwable $e) {

    die("Fehler: " . $e->getMessage());

}

