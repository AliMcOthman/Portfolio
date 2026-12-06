<?php

session_start();

require_once __DIR__ . "/config/database.php";

$successMessage = "";
$errorMessage = "";

$name = "";
$company = "";
$email = "";
$subject = "";
$message = "";
$contactOptions = [];
$requestType = "";

// CSRF Token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $company = trim($_POST["company"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $message = trim($_POST["message"] ?? "");
    $contactOptions = $_POST["contact_options"] ?? [];
    $requestType = $_POST["request_type"] ?? "";

    // CSRF validation
    if (
            !isset($_POST["csrf_token"]) ||
            !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $errorMessage = "Ungültige Anfrage. Bitte versuchen Sie es erneut.";
    }

    // Validate input
    elseif (
            $name === "" ||
            $email === "" ||
            $subject === "" ||
            $message === ""
    ) {
        $errorMessage = "Bitte füllen Sie alle Pflichtfelder aus.";
    }

    elseif (
            mb_strlen($name) > 150 ||
            mb_strlen($company) > 150 ||
            mb_strlen($email) > 150 ||
            mb_strlen($subject) > 200 ||
            mb_strlen($message) > 10000
    ) {
        $errorMessage = "Ein oder mehrere Felder sind zu lang.";
    }

    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = "Bitte geben Sie eine gültige E-Mail-Adresse ein.";
    }

    elseif (
            !is_array($contactOptions) ||
            count($contactOptions) === 0 ||
            count($contactOptions) > 2 ||
            array_diff($contactOptions, ["email", "phone"])
    ) {
        $errorMessage = "Bitte wählen Sie gültige Kontaktoptionen aus.";
    }

    elseif (!in_array($requestType, [
            "Jobofferte",
            "Rückfrage",
            "Anderes"
    ], true)) {
        $errorMessage = "Bitte wählen Sie eine gültige Nachrichtenart aus.";
    }

    else {

        $uploadedFilePath = null;
        $uploadedFileAbsolutePath = null;

        try {

            // File upload
            if (
                    isset($_FILES["attachment"]) &&
                    $_FILES["attachment"]["error"] !== UPLOAD_ERR_NO_FILE
            ) {

                $file = $_FILES["attachment"];

                if ($file["error"] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException("Beim Datei-Upload ist ein Fehler aufgetreten.");
                }

                // Maximum file size: 5 MB
                if ($file["size"] > 5 * 1024 * 1024) {
                    throw new RuntimeException("Die Datei darf maximal 5 MB groß sein.");
                }

                if (!is_uploaded_file($file["tmp_name"])) {
                    throw new RuntimeException("Ungültiger Datei-Upload.");
                }

                // Check MIME type
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($file["tmp_name"]);

                $allowedTypes = [
                        "application/pdf" => "pdf",
                        "image/jpeg" => "jpg",
                        "image/png" => "png",
                        "image/webp" => "webp"
                ];

                if (!isset($allowedTypes[$mimeType])) {
                    throw new RuntimeException(
                            "Erlaubt sind nur PDF-, JPG-, PNG- und WEBP-Dateien."
                    );
                }

                $extension = $allowedTypes[$mimeType];

                // Generate random filename
                $fileName = bin2hex(random_bytes(16)) . "." . $extension;

                $uploadDirectory = __DIR__ . "/uploads/contact/";

                if (!is_dir($uploadDirectory)) {
                    throw new RuntimeException("Upload-Verzeichnis wurde nicht gefunden.");
                }

                $uploadedFileAbsolutePath = $uploadDirectory . $fileName;

                if (!move_uploaded_file(
                        $file["tmp_name"],
                        $uploadedFileAbsolutePath
                )) {
                    throw new RuntimeException("Die Datei konnte nicht gespeichert werden.");
                }

                $uploadedFilePath = "uploads/contact/" . $fileName;
            }

            // Save message in database
            $stmt = $pdo->prepare("
                INSERT INTO messages (
                    name,
                    company,
                    email,
                    contact_options,
                    subject,
                    request_type,
                    message,
                    file_path
                )
                VALUES (
                    :name,
                    :company,
                    :email,
                    :contact_options,
                    :subject,
                    :request_type,
                    :message,
                    :file_path
                )
            ");

            $stmt->execute([
                    ":name" => $name,
                    ":company" => $company !== "" ? $company : null,
                    ":email" => $email,
                    ":contact_options" => implode(",", $contactOptions),
                    ":subject" => $subject,
                    ":request_type" => $requestType,
                    ":message" => $message,
                    ":file_path" => $uploadedFilePath
            ]);

            $successMessage = "Ihre Nachricht wurde erfolgreich gespeichert!";

            // Reset form
            $name = "";
            $company = "";
            $email = "";
            $subject = "";
            $message = "";
            $contactOptions = [];
            $requestType = "";

            // Generate a new token
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

        } catch (Throwable $e) {

            // Delete uploaded file if database operation failed
            if (
                    $uploadedFileAbsolutePath !== null &&
                    file_exists($uploadedFileAbsolutePath)
            ) {
                unlink($uploadedFileAbsolutePath);
            }

            $errorMessage = $e instanceof RuntimeException
                    ? $e->getMessage()
                    : "Beim Speichern ist ein Fehler aufgetreten.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kontakt | Ali Al-Ali</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
            href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
            rel="stylesheet"
    >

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
        }

        input,
        textarea,
        select,
        button {
            font: inherit;
        }

        .contact-page {
            max-width: 1150px;
            margin: auto;
            padding: 70px 25px 100px;
        }

        /* Header */

        .contact-header {
            margin-bottom: 45px;
        }

        .section-label {
            display: inline-block;
            color: #60a5fa;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        .contact-header h1 {
            color: #f8fafc;
            font-size: clamp(36px, 6vw, 54px);
            font-weight: 800;
            letter-spacing: -2px;
            margin-bottom: 18px;
        }

        .contact-header h1 span {
            color: #3b82f6;
        }

        .contact-header p {
            color: #94a3b8;
            font-size: 15px;
            line-height: 1.8;
            max-width: 620px;
        }

        .header-line {
            width: 60px;
            height: 4px;
            background: #3b82f6;
            border-radius: 5px;
            margin-top: 25px;
        }

        /* Main layout */

        .contact-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.7fr) minmax(260px, .8fr);
            gap: 25px;
            align-items: start;
        }

        /* Form */

        .contact-form {
            background: #0d1628;
            border: 1px solid #1e293b;
            border-radius: 16px;
            padding: 35px;
        }

        .form-heading {
            margin-bottom: 30px;
        }

        .form-heading h2 {
            color: #f8fafc;
            font-size: 21px;
            font-weight: 700;
            margin-bottom: 9px;
        }

        .form-heading p {
            color: #64748b;
            font-size: 13px;
            line-height: 1.7;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px 18px;
        }

        .form-group {
            min-width: 0;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group > label,
        .field-label {
            display: block;
            color: #cbd5e1;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .required {
            color: #60a5fa;
        }

        .form-control {
            display: block;
            width: 100%;
            min-height: 47px;
            padding: 12px 14px;
            background: #080e1a;
            border: 1px solid #26354d;
            border-radius: 8px;
            color: #f1f5f9;
            font-size: 13px;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }

        .form-control::placeholder {
            color: #536176;
        }

        .form-control:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, .12);
        }

        textarea.form-control {
            min-height: 155px;
            resize: vertical;
            line-height: 1.7;
        }

        select.form-control {
            cursor: pointer;
            color-scheme: dark;
        }

        /* Contact options */

        .contact-options {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .option-card {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
            min-width: 130px;
            padding: 14px;
            background: #080e1a;
            border: 1px solid #26354d;
            border-radius: 8px;
            cursor: pointer;
            transition: .2s;
        }

        .option-card:hover {
            border-color: #3b82f6;
        }

        .option-card input {
            accent-color: #3b82f6;
            width: 16px;
            height: 16px;
            cursor: pointer;
        }

        .option-card span {
            color: #cbd5e1;
            font-size: 13px;
        }

        .option-card:has(input:checked) {
            border-color: #3b82f6;
            background: rgba(37, 99, 235, .09);
        }

        /* File upload */

        .file-input {
            width: 100%;
            padding: 12px;
            background: #080e1a;
            border: 1px dashed #334155;
            border-radius: 8px;
            color: #94a3b8;
            font-size: 12px;
        }

        .file-input::file-selector-button {
            background: #17243a;
            border: 1px solid #334155;
            color: #cbd5e1;
            padding: 8px 12px;
            margin-right: 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }

        .file-input::file-selector-button:hover {
            background: #26354d;
        }

        .file-help {
            display: block;
            color: #64748b;
            font-size: 11px;
            margin-top: 9px;
        }

        /* Submit */

        .submit-button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 12px;
            width: 100%;
            min-height: 50px;
            margin-top: 27px;
            padding: 13px 20px;
            background: #2563eb;
            border: 1px solid #2563eb;
            border-radius: 8px;
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .submit-button:hover {
            background: #1d4ed8;
            border-color: #1d4ed8;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(37, 99, 235, .2);
        }

        .submit-button span {
            font-size: 18px;
        }

        /* Messages */

        .alert {
            padding: 15px 17px;
            margin-bottom: 25px;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.6;
        }

        .alert-success {
            color: #86efac;
            background: rgba(22, 163, 74, .10);
            border: 1px solid rgba(22, 163, 74, .35);
        }

        .alert-error {
            color: #fca5a5;
            background: rgba(220, 38, 38, .10);
            border: 1px solid rgba(220, 38, 38, .35);
        }

        /* Side panel */

        .contact-sidebar {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .info-panel {
            padding: 27px;
            background: linear-gradient(145deg, #111c31, #0d1628);
            border: 1px solid #1e293b;
            border-radius: 14px;
        }

        .info-panel h3 {
            color: #f8fafc;
            font-size: 17px;
            margin-bottom: 12px;
        }

        .info-panel > p {
            color: #94a3b8;
            font-size: 13px;
            line-height: 1.8;
        }

        .info-divider {
            height: 1px;
            background: #26354d;
            margin: 22px 0;
        }

        .info-item {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            margin-top: 20px;
        }

        .info-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            width: 38px;
            height: 38px;
            background: rgba(37, 99, 235, .13);
            border: 1px solid rgba(59, 130, 246, .2);
            border-radius: 9px;
            color: #60a5fa;
            font-size: 16px;
        }

        .info-item h4 {
            color: #cbd5e1;
            font-size: 12px;
            margin-bottom: 6px;
        }

        .info-item p {
            color: #64748b;
            font-size: 12px;
            line-height: 1.6;
        }

        .availability {
            padding: 20px;
            background: #0d1628;
            border: 1px solid #1e293b;
            border-radius: 12px;
        }

        .availability-title {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #cbd5e1;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 9px;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            background: #22c55e;
            border-radius: 50%;
            box-shadow: 0 0 10px rgba(34, 197, 94, .5);
        }

        .availability p {
            color: #64748b;
            font-size: 12px;
            line-height: 1.7;
        }

        /* Footer */

        .contact-footer {
            margin-top: 55px;
            padding-top: 22px;
            border-top: 1px solid #1e293b;
            color: #64748b;
            font-size: 12px;
            text-align: center;
        }

        /* Responsive */

        @media (max-width: 850px) {
            .contact-layout {
                grid-template-columns: 1fr;
            }

            .contact-sidebar {
                display: grid;
                grid-template-columns: 1fr 1fr;
            }

            .availability {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 600px) {
            .contact-page {
                padding: 40px 16px 65px;
            }

            .contact-header h1 {
                letter-spacing: -1px;
            }

            .contact-form {
                padding: 23px 18px;
            }

            .form-grid {
                grid-template-columns: 1fr;
                gap: 19px;
            }

            .form-group.full {
                grid-column: auto;
            }

            .contact-sidebar {
                display: flex;
            }

            .option-card {
                min-width: 100%;
            }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . "/includes/navbar.php"; ?>

<main class="contact-page">

    <header class="contact-header">

        <span class="section-label">Get in touch</span>

        <h1>Kontaktieren <span>Sie mich.</span></h1>

        <p>
            Haben Sie Fragen oder Interesse an einer Zusammenarbeit?
            Ich freue mich darauf, von Ihnen zu hören.
            Schreiben Sie mir gerne eine Nachricht.
        </p>

        <div class="header-line"></div>

    </header>


    <div class="contact-layout">

        <!-- Contact Form -->

        <section class="contact-form">

            <div class="form-heading">
                <h2>Nachricht senden</h2>
                <p>
                    Füllen Sie das Formular aus. Die mit
                    <span class="required">*</span> markierten Felder sind Pflichtfelder.
                </p>
            </div>


            <?php if ($successMessage !== ""): ?>

                <div class="alert alert-success">
                    ✓ <?= htmlspecialchars($successMessage, ENT_QUOTES, "UTF-8") ?>
                </div>

            <?php endif; ?>


            <?php if ($errorMessage !== ""): ?>

                <div class="alert alert-error">
                    ⚠ <?= htmlspecialchars($errorMessage, ENT_QUOTES, "UTF-8") ?>
                </div>

            <?php endif; ?>


            <form method="POST" enctype="multipart/form-data">

                <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
                >

                <div class="form-grid">

                    <!-- Name -->

                    <div class="form-group">

                        <label for="name">
                            Name <span class="required">*</span>
                        </label>

                        <input
                                class="form-control"
                                type="text"
                                id="name"
                                name="name"
                                placeholder="Ihr vollständiger Name"
                                maxlength="150"
                                value="<?= htmlspecialchars($name, ENT_QUOTES, "UTF-8") ?>"
                                required
                        >

                    </div>


                    <!-- Company -->

                    <div class="form-group">

                        <label for="company">
                            Unternehmen
                        </label>

                        <input
                                class="form-control"
                                type="text"
                                id="company"
                                name="company"
                                placeholder="Ihr Unternehmen"
                                maxlength="150"
                                value="<?= htmlspecialchars($company, ENT_QUOTES, "UTF-8") ?>"
                        >

                    </div>


                    <!-- Email -->

                    <div class="form-group full">

                        <label for="email">
                            E-Mail-Adresse <span class="required">*</span>
                        </label>

                        <input
                                class="form-control"
                                type="email"
                                id="email"
                                name="email"
                                placeholder="name@example.com"
                                maxlength="150"
                                value="<?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?>"
                                required
                        >

                    </div>


                    <!-- Subject -->

                    <div class="form-group full">

                        <label for="subject">
                            Betreff <span class="required">*</span>
                        </label>

                        <input
                                class="form-control"
                                type="text"
                                id="subject"
                                name="subject"
                                placeholder="Worum geht es?"
                                maxlength="200"
                                value="<?= htmlspecialchars($subject, ENT_QUOTES, "UTF-8") ?>"
                                required
                        >

                    </div>


                    <!-- Contact options -->

                    <div class="form-group full">

                        <span class="field-label">
                            Bevorzugte Kontaktoptionen <span class="required">*</span>
                        </span>

                        <div class="contact-options">

                            <label class="option-card">

                                <input
                                        type="checkbox"
                                        name="contact_options[]"
                                        value="email"
                                        <?= in_array("email", $contactOptions, true) ? "checked" : "" ?>
                                >

                                <span>E-Mail</span>

                            </label>


                            <label class="option-card">

                                <input
                                        type="checkbox"
                                        name="contact_options[]"
                                        value="phone"
                                        <?= in_array("phone", $contactOptions, true) ? "checked" : "" ?>
                                >

                                <span>Telefon</span>

                            </label>

                        </div>

                    </div>


                    <!-- Request type -->

                    <div class="form-group full">

                        <label for="request_type">
                            Art Ihrer Anfrage <span class="required">*</span>
                        </label>

                        <select
                                class="form-control"
                                id="request_type"
                                name="request_type"
                                required
                        >

                            <option value="">Bitte auswählen</option>

                            <option
                                    value="Jobofferte"
                                    <?= $requestType === "Jobofferte" ? "selected" : "" ?>
                            >
                                Jobofferte
                            </option>

                            <option
                                    value="Rückfrage"
                                    <?= $requestType === "Rückfrage" ? "selected" : "" ?>
                            >
                                Rückfrage
                            </option>

                            <option
                                    value="Anderes"
                                    <?= $requestType === "Anderes" ? "selected" : "" ?>
                            >
                                Anderes
                            </option>

                        </select>

                    </div>


                    <!-- Message -->

                    <div class="form-group full">

                        <label for="message">
                            Ihre Nachricht <span class="required">*</span>
                        </label>

                        <textarea
                                class="form-control"
                                id="message"
                                name="message"
                                rows="6"
                                maxlength="10000"
                                placeholder="Schreiben Sie hier Ihre Nachricht..."
                                required
                        ><?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?></textarea>

                    </div>


                    <!-- Attachment -->

                    <div class="form-group full">

                        <label for="attachment">
                            Datei anhängen
                        </label>

                        <input
                                class="file-input"
                                type="file"
                                id="attachment"
                                name="attachment"
                                accept=".pdf,.jpg,.jpeg,.png,.webp"
                        >

                        <small class="file-help">
                            PDF, JPG, PNG oder WEBP · Maximale Dateigröße: 5 MB
                        </small>

                    </div>

                </div>


                <button class="submit-button" type="submit">
                    Nachricht senden
                    <span>→</span>
                </button>

            </form>

        </section>


        <!-- Sidebar -->

        <aside class="contact-sidebar">

            <div class="info-panel">

                <h3>Lassen Sie uns sprechen.</h3>

                <p>
                    Ob Jobangebot, Projektidee oder eine einfache Frage –
                    ich bin offen für interessante Gespräche und neue Möglichkeiten.
                </p>

                <div class="info-divider"></div>


                <div class="info-item">

                    <div class="info-icon">⌖</div>

                    <div>
                        <h4>Standort</h4>
                        <p>Eningen unter Achalm, Deutschland</p>
                    </div>

                </div>


                <div class="info-item">

                    <div class="info-icon">✉</div>

                    <div>
                        <h4>Kontakt</h4>
                        <p>Nutzen Sie das Kontaktformular, um mir eine Nachricht zu senden.</p>
                    </div>

                </div>


                <div class="info-item">

                    <div class="info-icon">⌘</div>

                    <div>
                        <h4>Bereich</h4>
                        <p>Full-Stack Webentwicklung</p>
                    </div>

                </div>

            </div>


            <div class="availability">

                <div class="availability-title">
                    <span class="status-dot"></span>
                    Offen für neue Möglichkeiten
                </div>

                <p>
                    Ich freue mich über Anfragen zu interessanten Projekten,
                    beruflichen Chancen und Zusammenarbeit.
                </p>

            </div>

        </aside>

    </div>


    <footer class="contact-footer">
        © <?= date("Y") ?> Ali Al-Ali · Full-Stack Webentwickler
    </footer>

</main>

</body>
</html>
