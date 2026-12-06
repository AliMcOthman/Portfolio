<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/database.php";

// Persönliche Daten aus der Datenbank laden
$stmt = $pdo->query("SELECT * FROM personal_info LIMIT 1");
$personalInfo = $stmt->fetch(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Portfolio - Ali Al-Ali</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #0f172a;
            color: #e2e8f0;
            line-height: 1.7;
        }

        a {
            text-decoration: none;
        }

        .container {
            width: 90%;
            max-width: 1100px;
            margin: auto;
        }

        /* Hero Section */
        .hero {
            min-height: 520px;
            display: flex;
            align-items: center;
            padding: 70px 0;
        }

        .hero-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 60px;
            width: 100%;
        }

        .hero-text {
            flex: 1;
        }

        .welcome {
            color: #38bdf8;
            font-size: 15px;
            font-weight: bold;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .hero h1 {
            font-size: 46px;
            line-height: 1.2;
            margin: 15px 0;
            color: #ffffff;
        }

        .hero h2 {
            font-size: 25px;
            color: #38bdf8;
            margin-bottom: 20px;
        }

        .hero-description {
            color: #94a3b8;
            font-size: 17px;
            max-width: 600px;
            margin-bottom: 30px;
        }

        /* Profile Image */
        .profile-image {
            width: 280px;
            height: 280px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #38bdf8;
            box-shadow: 0 0 35px rgba(56, 189, 248, 0.2);
        }

        .profile-placeholder {
            width: 280px;
            height: 280px;
            border-radius: 50%;
            background: #1e293b;
            border: 5px solid #38bdf8;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #38bdf8;
            font-size: 80px;
            font-weight: bold;
        }

        /* Buttons */
        .buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }

        .btn {
            display: inline-block;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: bold;
            transition: 0.3s;
        }

        .btn-primary {
            background: #38bdf8;
            color: #0f172a;
        }

        .btn-primary:hover {
            background: #0ea5e9;
            transform: translateY(-3px);
        }

        .btn-outline {
            border: 1px solid #38bdf8;
            color: #38bdf8;
        }

        .btn-outline:hover {
            background: #38bdf8;
            color: #0f172a;
        }

        /* Sections */
        .section {
            padding: 55px 0;
        }

        .section-title {
            font-size: 30px;
            color: #ffffff;
            margin-bottom: 25px;
            text-align: center;
        }

        .section-title span {
            color: #38bdf8;
        }

        .about-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 15px;
            padding: 35px;
            color: #cbd5e1;
            font-size: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        /* Contact */
        .contact-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
        }

        .contact-card p {
            margin: 10px 0;
            color: #cbd5e1;
        }

        .contact-card a {
            color: #38bdf8;
        }

        .social-links {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 20px;
        }

        .social-links a {
            padding: 10px 22px;
            border: 1px solid #38bdf8;
            border-radius: 8px;
            color: #38bdf8;
            transition: 0.3s;
        }

        .social-links a:hover {
            background: #38bdf8;
            color: #0f172a;
        }

        /* Footer */
        footer {
            text-align: center;
            padding: 25px;
            color: #64748b;
            border-top: 1px solid #334155;
            margin-top: 50px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {

            .hero {
                padding: 45px 0;
            }

            .hero-content {
                flex-direction: column-reverse;
                text-align: center;
                gap: 30px;
            }

            .hero h1 {
                font-size: 34px;
            }

            .hero h2 {
                font-size: 21px;
            }

            .buttons {
                justify-content: center;
            }

            .profile-image,
            .profile-placeholder {
                width: 210px;
                height: 210px;
            }

            .profile-placeholder {
                font-size: 60px;
            }

            .about-card {
                padding: 22px;
            }

            .social-links {
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . "/includes/navbar.php"; ?>

<?php if ($personalInfo): ?>

    <main>

        <!-- Hero Section -->
        <section class="hero">
            <div class="container">

                <div class="hero-content">

                    <div class="hero-text">

                        <p class="welcome">
                            Willkommen auf meiner Website
                        </p>

                        <h1>
                            Hallo, ich bin
                            <?= htmlspecialchars($personalInfo['full_name']) ?>
                        </h1>

                        <h2>
                            <?= htmlspecialchars($personalInfo['job_title']) ?>
                        </h2>

                        <p class="hero-description">
                            <?= htmlspecialchars($personalInfo['about']) ?>
                        </p>

                        <div class="buttons">

                            <a href="contact.php" class="btn btn-primary">
                                Kontakt aufnehmen
                            </a>

                            <a href="projects.php" class="btn btn-outline">
                                Meine Projekte
                            </a>

                        </div>

                    </div>

                    <div class="hero-image">

                        <?php
                        // Fallback if no image was stored in the database
                        $profileImage = $personalInfo['profile_image']
                                ?: "images/personal_info/profile.jpg";
                        ?>

                        <img
                                src="<?= htmlspecialchars($profileImage) ?>"
                                alt="Profilbild von <?= htmlspecialchars($personalInfo['full_name']) ?>"
                                class="profile-image"
                        >

                    </div>

                </div>

            </div>
        </section>

        <!-- About Section -->
        <section class="section">
            <div class="container">

                <h2 class="section-title">
                    Über <span>mich</span>
                </h2>

                <div class="about-card">
                    <?= nl2br(htmlspecialchars($personalInfo['about'])) ?>
                </div>

            </div>
        </section>

        <!-- Contact Section -->
        <section class="section">
            <div class="container">

                <h2 class="section-title">
                    Kontakt <span>& Social Media</span>
                </h2>

                <div class="contact-card">

                    <?php if (!empty($personalInfo['email'])): ?>

                        <p>
                            <strong>E-Mail:</strong>

                            <a href="mailto:<?= htmlspecialchars($personalInfo['email']) ?>">
                                <?= htmlspecialchars($personalInfo['email']) ?>
                            </a>
                        </p>

                    <?php endif; ?>

                    <?php if (!empty($personalInfo['address'])): ?>

                        <p>
                            <strong>Adresse:</strong>
                            <?= htmlspecialchars($personalInfo['address']) ?>
                        </p>

                    <?php endif; ?>

                    <div class="social-links">

                        <?php if (!empty($personalInfo['github_url'])): ?>

                            <a
                                    href="<?= htmlspecialchars($personalInfo['github_url']) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                            >
                                GitHub
                            </a>

                        <?php endif; ?>

                        <?php if (!empty($personalInfo['linkedin_url'])): ?>

                            <a
                                    href="<?= htmlspecialchars($personalInfo['linkedin_url']) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                            >
                                LinkedIn
                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            </div>
        </section>

    </main>

<?php else: ?>

    <div class="container section">
        <p>Keine persönlichen Daten gefunden.</p>
    </div>

<?php endif; ?>

<footer>
    <p>
        &copy; <?= date('Y') ?> Ali Al-Ali - Alle Rechte vorbehalten.
    </p>
</footer>

</body>
</html>