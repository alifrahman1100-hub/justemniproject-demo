```php
<?php

session_start();
include "db.php";

/* =========================
   LOGIN CHECK
   ========================= */

if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION["student_id"];


/* =========================
   GET STUDENT INFORMATION
   ========================= */

$stmt = $conn->prepare(
    "SELECT
        s.student_id,
        s.full_name,
        s.email,
        d.department_name
     FROM Student s
     LEFT JOIN Department_Directory d
        ON s.department_id = d.department_id
     WHERE s.student_id = ?"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Student account not found.");
}

$student = $result->fetch_assoc();

$stmt->close();


/* =========================
   GET UNREAD NOTIFICATION COUNT
   ========================= */

$notification_count = 0;

$notify_stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM notification
     WHERE student_id = ?
     AND is_read = 0"
);

$notify_stmt->bind_param("i", $student_id);
$notify_stmt->execute();

$notify_result = $notify_stmt->get_result();

if ($notify_result->num_rows === 1) {
    $notification_count =
        $notify_result->fetch_assoc()["total"];
}

$notify_stmt->close();

?>


<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Campus Skill Exchange</title>


<style>

/* =========================
   GLOBAL
   ========================= */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {

    font-family:
        "Segoe UI",
        Arial,
        sans-serif;

    min-height: 100vh;

    color: #ffffff;

    background:
        radial-gradient(
            circle at 15% 20%,
            rgba(0, 255, 255, 0.12),
            transparent 28%
        ),
        radial-gradient(
            circle at 85% 80%,
            rgba(138, 43, 226, 0.16),
            transparent 30%
        ),
        linear-gradient(
            135deg,
            #050816,
            #0a1024 45%,
            #050816
        );

    overflow-x: hidden;
}


/* =========================
   BACKGROUND GLOW
   ========================= */

body::before {

    content: "";

    position: fixed;

    width: 420px;
    height: 420px;

    top: -180px;
    right: -120px;

    background: rgba(0, 255, 255, 0.10);

    filter: blur(100px);

    border-radius: 50%;

    pointer-events: none;
}

body::after {

    content: "";

    position: fixed;

    width: 380px;
    height: 380px;

    bottom: -180px;
    left: -100px;

    background: rgba(124, 58, 237, 0.12);

    filter: blur(100px);

    border-radius: 50%;

    pointer-events: none;
}


/* =========================
   MAIN CONTAINER
   ========================= */

.container {

    width: 92%;

    max-width: 1250px;

    margin: auto;

    padding: 35px 0 60px;

    position: relative;

    z-index: 1;
}


/* =========================
   TOP NAV
   ========================= */

.navbar {

    display: flex;

    justify-content: space-between;

    align-items: center;

    padding: 18px 24px;

    margin-bottom: 35px;

    border: 1px solid rgba(255,255,255,0.10);

    background:
        rgba(255,255,255,0.045);

    backdrop-filter: blur(18px);

    -webkit-backdrop-filter: blur(18px);

    border-radius: 18px;

    box-shadow:
        0 15px 50px rgba(0,0,0,0.30);
}


.logo {

    font-size: 21px;

    font-weight: 700;

    letter-spacing: 0.5px;
}


.logo span {

    color: #62f6ff;
}


.logout {

    text-decoration: none;

    color: #ffffff;

    padding: 9px 16px;

    border-radius: 10px;

    border: 1px solid rgba(255,255,255,0.12);

    background: rgba(255,255,255,0.05);

    transition: 0.3s;
}


.logout:hover {

    background: rgba(255,255,255,0.12);

    transform: translateY(-2px);
}


/* =========================
   HERO
   ========================= */

.hero {

    position: relative;

    padding: 45px;

    border-radius: 28px;

    border: 1px solid rgba(255,255,255,0.10);

    background:
        linear-gradient(
            135deg,
            rgba(255,255,255,0.075),
            rgba(255,255,255,0.025)
        );

    backdrop-filter: blur(22px);

    -webkit-backdrop-filter: blur(22px);

    box-shadow:
        0 25px 80px rgba(0,0,0,0.35);

    overflow: hidden;
}


.hero::before {

    content: "";

    position: absolute;

    width: 220px;
    height: 220px;

    right: -70px;
    top: -70px;

    border-radius: 50%;

    border: 1px solid rgba(98,246,255,0.25);

    box-shadow:
        0 0 80px rgba(98,246,255,0.12);

}


.badge {

    display: inline-block;

    padding: 7px 13px;

    margin-bottom: 18px;

    border-radius: 50px;

    font-size: 12px;

    letter-spacing: 1px;

    color: #8ffaff;

    background: rgba(98,246,255,0.08);

    border: 1px solid rgba(98,246,255,0.20);
}


.hero h1 {

    font-size: clamp(32px, 5vw, 58px);

    line-height: 1.05;

    margin-bottom: 15px;

    letter-spacing: -1.5px;
}


.hero h1 span {

    color: #62f6ff;

    text-shadow:
        0 0 30px rgba(98,246,255,0.25);
}


.hero p {

    color: #aeb9d6;

    font-size: 16px;

    max-width: 650px;

    line-height: 1.7;
}


/* =========================
   PROFILE CARD
   ========================= */

.profile {

    margin-top: 25px;

    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 15px;
}


.profile-item {

    padding: 18px;

    border-radius: 16px;

    background:
        rgba(255,255,255,0.035);

    border:
        1px solid rgba(255,255,255,0.07);
}


.profile-item small {

    display: block;

    color: #7f8aa8;

    font-size: 11px;

    text-transform: uppercase;

    letter-spacing: 1px;

    margin-bottom: 7px;
}


.profile-item strong {

    font-size: 14px;

    color: #eaf0ff;

    word-break: break-word;
}


/* =========================
   SECTION HEADER
   ========================= */

.section-header {

    display: flex;

    justify-content: space-between;

    align-items: end;

    margin: 42px 0 20px;
}


.section-header h2 {

    font-size: 25px;
}


.section-header p {

    color: #7783a3;

    font-size: 13px;
}


/* =========================
   FEATURE GRID
   ========================= */

.grid {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 16px;
}


.card {

    position: relative;

    min-height: 150px;

    padding: 23px;

    border-radius: 20px;

    text-decoration: none;

    color: white;

    border:
        1px solid rgba(255,255,255,0.09);

    background:
        rgba(255,255,255,0.045);

    backdrop-filter: blur(15px);

    -webkit-backdrop-filter: blur(15px);

    transition:
        transform 0.3s ease,
        border-color 0.3s ease,
        background 0.3s ease;

    overflow: hidden;
}


.card::after {

    content: "";

    position: absolute;

    width: 100px;
    height: 100px;

    right: -35px;
    bottom: -40px;

    border-radius: 50%;

    background: rgba(98,246,255,0.06);

    filter: blur(20px);
}


.card:hover {

    transform:
        translateY(-7px);

    border-color:
        rgba(98,246,255,0.35);

    background:
        rgba(255,255,255,0.075);

    box-shadow:
        0 18px 45px rgba(0,0,0,0.25);
}


.icon {

    width: 42px;
    height: 42px;

    display: flex;

    align-items: center;

    justify-content: center;

    border-radius: 12px;

    margin-bottom: 17px;

    font-size: 19px;

    background:
        rgba(98,246,255,0.08);

    border:
        1px solid rgba(98,246,255,0.14);
}


.card h3 {

    font-size: 16px;

    margin-bottom: 7px;
}


.card p {

    color: #7f8aa8;

    font-size: 12px;

    line-height: 1.5;
}


/* =========================
   NOTIFICATION CARD
   ========================= */

.notification-card {

    grid-column:
        span 2;
}


.notification-row {

    display: flex;

    justify-content: space-between;

    align-items: center;
}


.notification-count {

    min-width: 28px;
    height: 28px;

    display: flex;

    align-items: center;
    justify-content: center;

    border-radius: 50%;

    background: #62f6ff;

    color: #061018;

    font-size: 12px;

    font-weight: 800;

    box-shadow:
        0 0 20px rgba(98,246,255,0.35);
}


.no-notification {

    margin-top: 10px;

    color: #71809f;

    font-size: 12px;
}


/* =========================
   FOOTER
   ========================= */

.footer {

    margin-top: 50px;

    text-align: center;

    color: #56617d;

    font-size: 12px;

    letter-spacing: 0.4px;
}


/* =========================
   RESPONSIVE
   ========================= */

@media (max-width: 950px) {

    .grid {

        grid-template-columns:
            repeat(2, 1fr);
    }

    .notification-card {

        grid-column:
            span 2;
    }

    .profile {

        grid-template-columns:
            1fr;
    }
}


@media (max-width: 600px) {

    .container {

        width: 94%;

        padding-top: 18px;
    }

    .navbar {

        padding: 15px 17px;
    }

    .hero {

        padding: 28px 22px;

        border-radius: 22px;
    }

    .grid {

        grid-template-columns:
            1fr;
    }

    .notification-card {

        grid-column:
            span 1;
    }

    .section-header {

        display: block;
    }

    .section-header p {

        margin-top: 5px;
    }
}

</style>

</head>


<body>


<div class="container">


    <!-- =========================
         NAVBAR
         ========================= -->

    <div class="navbar">

        <div class="logo">
            CAMPUS <span>SKILL</span> EXCHANGE
        </div>

        <a
            href="logout.php"
            class="logout"
        >
            Logout
        </a>

    </div>


    <!-- =========================
         HERO
         ========================= -->

    <section class="hero">

        <div class="badge">
            STUDENT SKILL NETWORK
        </div>

        <h1>
            Welcome,
            <span>
                <?php echo htmlspecialchars($student["full_name"]); ?>
            </span>
            👋
        </h1>

        <p>
            Connect with students, exchange knowledge,
            discover new skills and learn together
            across your campus.
        </p>


        <!-- PROFILE -->

        <div class="profile">

            <div class="profile-item">

                <small>
                    Student ID
                </small>

                <strong>
                    <?php
                    echo htmlspecialchars(
                        $student["student_id"]
                    );
                    ?>
                </strong>

            </div>


            <div class="profile-item">

                <small>
                    Email
                </small>

                <strong>
                    <?php
                    echo htmlspecialchars(
                        $student["email"]
                    );
                    ?>
                </strong>

            </div>


            <div class="profile-item">

                <small>
                    Department
                </small>

                <strong>
                    <?php
                    echo htmlspecialchars(
                        $student["department_name"]
                    );
                    ?>
                </strong>

            </div>

        </div>

    </section>


    <!-- =========================
         QUICK ACCESS
         ========================= -->

    <div class="section-header">

        <div>

            <h2>
                Explore Campus
            </h2>

            <p>
                Everything you need in one place.
            </p>

        </div>

    </div>


    <div class="grid">


        <!-- FIND SKILLS -->

        <a
            href="find_skills.php"
            class="card"
        >

            <div class="icon">
                🔎
            </div>

            <h3>
                Find Skills
            </h3>

            <p>
                Discover students who can teach
                the skills you want to learn.
            </p>

        </a>


        <!-- MY SKILLS -->

        <a
            href="my_skills.php"
            class="card"
        >

            <div class="icon">
                ✦
            </div>

            <h3>
                My Skills
            </h3>

            <p>
                Manage the skills you can teach
                and the skills you want to learn.
            </p>

        </a>


        <!-- REQUESTS -->

        <a
            href="requests.php"
            class="card"
        >

            <div class="icon">
                ⇄
            </div>

            <h3>
                Requests
            </h3>

            <p>
                Send, accept and manage your
                skill exchange requests.
            </p>

        </a>


        <!-- MESSAGES -->

        <a
            href="messages.php"
            class="card"
        >

            <div class="icon">
                ◌
            </div>

            <h3>
                Messages
            </h3>

            <p>
                Communicate directly with other
                students.
            </p>

        </a>


        <!-- SESSIONS -->

        <a
            href="sessions.php"
            class="card"
        >

            <div class="icon">
                ◷
            </div>

            <h3>
                Sessions
            </h3>

            <p>
                View and manage your active
                learning sessions.
            </p>

        </a>


        <!-- REVIEWS -->

        <a
            href="reviews.php"
            class="card"
        >

            <div class="icon">
                ★
            </div>

            <h3>
                Reviews
            </h3>

            <p>
                Rate completed sessions and
                explore student feedback.
            </p>

        </a>


        <!-- NOTIFICATIONS -->

        <a
            href="notifications.php"
            class="card notification-card"
        >

            <div class="notification-row">

                <div class="icon">
                    🔔
                </div>

                <?php if ($notification_count > 0): ?>

                    <div class="notification-count">

                        <?php
                        echo $notification_count;
                        ?>

                    </div>

                <?php endif; ?>

            </div>


            <h3>
                Notifications
            </h3>


            <?php if ($notification_count > 0): ?>

                <p>
                    You have
                    <strong>
                        <?php
                        echo $notification_count;
                        ?>
                    </strong>
                    unread notification(s).
                </p>

            <?php else: ?>

                <p class="no-notification">
                    You're all caught up.
                </p>

            <?php endif; ?>

        </a>


    </div>


    <!-- =========================
         FOOTER
         ========================= -->

    <div class="footer">

        Campus Skill Exchange
        &nbsp;•&nbsp;
        Learn • Share • Connect

    </div>


</div>


</body>

</html>
```
