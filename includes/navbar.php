<?php
$isAdminLoggedIn = isset($_SESSION['admin_id']);
?>
<nav class="navbar">
    <div class="nav-container">

        <a href="index.php" class="nav-logo">
            Ali AL-ALI<span>.</span>
        </a>

        <input type="checkbox" id="menu-toggle">

        <label for="menu-toggle" class="menu-icon">
            <span></span>
            <span></span>
            <span></span>
        </label>

        <ul class="nav-links">

            <li>
                <a href="index.php">Startseite</a>
            </li>

            <li>
                <a href="projects.php">Projekte</a>
            </li>

            <li>
                <a href="skills.php">Skills</a>
            </li>

            <li>
                <a href="resume.php">Lebenslauf</a>
            </li>

            <li>
                <a href="contact.php" class="nav-contact">
                    Kontakt
                </a>
            </li>
            <li>
                <a href="admin/login.php">Admin Login</a>
            </li>

        </ul>

    </div>
</nav>

<style>
    .navbar {
        background: #111c30;
        border-bottom: 1px solid #26354d;
        padding: 18px 0;
        position: sticky;
        top: 0;
        z-index: 1000;
        width: 100%;
    }

    .nav-container {
        width: 90%;
        max-width: 1100px;
        margin: auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .nav-logo {
        font-size: 27px;
        font-weight: bold;
        color: #ffffff;
        letter-spacing: 1px;
    }

    .nav-logo span {
        color: #38bdf8;
    }

    .nav-links {
        display: flex;
        align-items: center;
        gap: 30px;
        list-style: none;
    }

    .nav-links a {
        color: #cbd5e1;
        font-size: 15px;
        font-weight: 500;
        transition: 0.3s;
    }

    .nav-links a:hover {
        color: #38bdf8;
    }

    .nav-links .nav-contact {
        background: #38bdf8;
        color: #0f172a;
        padding: 10px 20px;
        border-radius: 7px;
        font-weight: bold;
    }

    .nav-links .nav-contact:hover {
        background: #0ea5e9;
        color: #0f172a;
    }

    #menu-toggle {
        display: none;
    }

    .menu-icon {
        display: none;
        flex-direction: column;
        gap: 5px;
        cursor: pointer;
    }

    .menu-icon span {
        width: 25px;
        height: 3px;
        background: #38bdf8;
        border-radius: 3px;
    }

    @media (max-width: 768px) {

        .menu-icon {
            display: flex;
        }

        .nav-links {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            width: 100%;
            background: #111c30;
            flex-direction: column;
            align-items: stretch;
            gap: 0;
            padding: 10px 5%;
            border-bottom: 1px solid #26354d;
        }

        .nav-links li {
            padding: 13px 0;
            text-align: center;
        }

        .nav-links .nav-contact {
            display: inline-block;
        }

        #menu-toggle:checked ~ .nav-links {
            display: flex;
        }
    }
</style>
