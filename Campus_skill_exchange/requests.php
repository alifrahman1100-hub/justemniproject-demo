```php
<?php

session_start();
include "db.php";


/* =========================
   CHECK LOGIN
   ========================= */

if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION["student_id"];


/* =========================
   ACCEPT / REJECT REQUEST
   ========================= */

if (isset($_POST["action"]) && isset($_POST["request_id"])) {

    $request_id = intval($_POST["request_id"]);
    $action = $_POST["action"];


    if ($action === "Accept" || $action === "Reject") {


        /* =========================
           FIND REQUEST
           ========================= */

        $stmt = $conn->prepare(
            "SELECT requester_id, receiver_id
             FROM exchange_request
             WHERE request_id = ?"
        );

        $stmt->bind_param("i", $request_id);
        $stmt->execute();

        $request_result = $stmt->get_result();


        if ($request_result->num_rows === 1) {

            $request = $request_result->fetch_assoc();

            $requester_id = $request["requester_id"];
            $receiver_id = $request["receiver_id"];


            /* =========================
               ONLY RECEIVER CAN RESPOND
               ========================= */

            if ($receiver_id == $student_id) {


                /* =========================
                   ACCEPT
                   ========================= */

                if ($action === "Accept") {

                    $status = "Accepted";


                    $update = $conn->prepare(
                        "UPDATE exchange_request
                         SET status = ?,
                             responded_at = NOW()
                         WHERE request_id = ?
                         AND receiver_id = ?"
                    );

                    $update->bind_param(
                        "sii",
                        $status,
                        $request_id,
                        $student_id
                    );

                    $update->execute();


                    /* =========================
                       GET RECEIVER NAME
                       ========================= */

                    $name_stmt = $conn->prepare(
                        "SELECT full_name
                         FROM student
                         WHERE student_id = ?"
                    );

                    $name_stmt->bind_param(
                        "i",
                        $student_id
                    );

                    $name_stmt->execute();

                    $name_result = $name_stmt->get_result();

                    $receiver_name = "A student";


                    if ($name_result->num_rows === 1) {

                        $name_row =
                            $name_result->fetch_assoc();

                        $receiver_name =
                            $name_row["full_name"];
                    }


                    /* =========================
                       CREATE NOTIFICATION
                       ========================= */

                    $title = "Request Accepted";

                    $message =
                        $receiver_name .
                        " accepted your exchange request.";


                    $notify = $conn->prepare(
                        "INSERT INTO notification
                         (student_id, title, message)
                         VALUES (?, ?, ?)"
                    );

                    $notify->bind_param(
                        "iss",
                        $requester_id,
                        $title,
                        $message
                    );

                    $notify->execute();

                }


                /* =========================
                   REJECT
                   ========================= */

                else {

                    $status = "Rejected";


                    $update = $conn->prepare(
                        "UPDATE exchange_request
                         SET status = ?,
                             responded_at = NOW()
                         WHERE request_id = ?
                         AND receiver_id = ?"
                    );

                    $update->bind_param(
                        "sii",
                        $status,
                        $request_id,
                        $student_id
                    );

                    $update->execute();


                    /* =========================
                       GET RECEIVER NAME
                       ========================= */

                    $name_stmt = $conn->prepare(
                        "SELECT full_name
                         FROM student
                         WHERE student_id = ?"
                    );

                    $name_stmt->bind_param(
                        "i",
                        $student_id
                    );

                    $name_stmt->execute();

                    $name_result =
                        $name_stmt->get_result();

                    $receiver_name = "A student";


                    if ($name_result->num_rows === 1) {

                        $name_row =
                            $name_result->fetch_assoc();

                        $receiver_name =
                            $name_row["full_name"];
                    }


                    /* =========================
                       CREATE NOTIFICATION
                       ========================= */

                    $title = "Request Rejected";

                    $message =
                        $receiver_name .
                        " rejected your exchange request.";


                    $notify = $conn->prepare(
                        "INSERT INTO notification
                         (student_id, title, message)
                         VALUES (?, ?, ?)"
                    );

                    $notify->bind_param(
                        "iss",
                        $requester_id,
                        $title,
                        $message
                    );

                    $notify->execute();
                }
            }
        }


        /* =========================
           RETURN TO REQUESTS PAGE
           ========================= */

        header("Location: requests.php");
        exit();
    }
}


/* =========================
   INCOMING REQUESTS
   =========================
   
   requester_id = যে student request পাঠিয়েছে
   receiver_id  = current logged-in student
   ========================= */

$stmt = $conn->prepare(
    "SELECT
        er.request_id,
        er.status,
        er.request_title,
        er.message,
        er.requested_at,
        er.requester_id,
        er.requested_skill_id,
        er.offered_skill_id,
        s.student_id,
        s.full_name,
        s.email
     FROM exchange_request er
     JOIN student s
       ON er.requester_id = s.student_id
     WHERE er.receiver_id = ?
     ORDER BY er.request_id DESC"
);

$stmt->bind_param(
    "i",
    $student_id
);

$stmt->execute();

$incoming = $stmt->get_result();


/* =========================
   SENT REQUESTS
   =========================
   
   requester_id = current logged-in student
   receiver_id  = যে student-কে request পাঠানো হয়েছে
   ========================= */

$stmt2 = $conn->prepare(
    "SELECT
        er.request_id,
        er.status,
        er.request_title,
        er.message,
        er.requested_at,
        er.requester_id,
        er.requested_skill_id,
        er.offered_skill_id,
        s.student_id,
        s.full_name,
        s.email
     FROM exchange_request er
     JOIN student s
       ON er.receiver_id = s.student_id
     WHERE er.requester_id = ?
     ORDER BY er.request_id DESC"
);

$stmt2->bind_param(
    "i",
    $student_id
);

$stmt2->execute();

$sent = $stmt2->get_result();

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
    Requests | Campus Skill Exchange
</title>


<style>

/* =========================
   RESET
   ========================= */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}


/* =========================
   BODY
   ========================= */

body {

    font-family:
        "Segoe UI",
        system-ui,
        -apple-system,
        BlinkMacSystemFont,
        sans-serif;

    color: #f5f7ff;

    min-height: 100vh;

    background:
        radial-gradient(
            circle at 15% 15%,
            rgba(0, 229, 255, 0.13),
            transparent 30%
        ),
        radial-gradient(
            circle at 85% 20%,
            rgba(139, 92, 246, 0.15),
            transparent 32%
        ),
        radial-gradient(
            circle at 50% 100%,
            rgba(0, 255, 180, 0.07),
            transparent 35%
        ),
        #060812;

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

    left: -180px;
    bottom: -180px;

    background:
        rgba(0, 229, 255, 0.07);

    filter: blur(90px);

    border-radius: 50%;

    pointer-events: none;
}

body::after {

    content: "";

    position: fixed;

    width: 400px;
    height: 400px;

    right: -160px;
    top: -150px;

    background:
        rgba(139, 92, 246, 0.08);

    filter: blur(100px);

    border-radius: 50%;

    pointer-events: none;
}


/* =========================
   NAVBAR
   ========================= */

.navbar {

    width: 100%;

    padding: 20px 6%;

    display: flex;

    align-items: center;

    justify-content: space-between;

    position: sticky;

    top: 0;

    z-index: 100;

    background:
        rgba(6, 8, 18, 0.72);

    backdrop-filter: blur(18px);

    border-bottom:
        1px solid rgba(255,255,255,0.08);
}

.logo {

    display: flex;

    align-items: center;

    gap: 12px;

    font-size: 18px;

    font-weight: 800;

    letter-spacing: 0.5px;
}

.logo-icon {

    width: 38px;

    height: 38px;

    display: flex;

    align-items: center;

    justify-content: center;

    border-radius: 12px;

    background:
        linear-gradient(
            135deg,
            #00e5ff,
            #8b5cf6
        );

    color: #05070d;

    font-size: 18px;

    box-shadow:
        0 0 25px rgba(0,229,255,0.25);
}

.nav-back {

    color: #b9c1d9;

    text-decoration: none;

    padding: 10px 17px;

    border-radius: 12px;

    border:
        1px solid rgba(255,255,255,0.09);

    background:
        rgba(255,255,255,0.035);

    transition: 0.25s;
}

.nav-back:hover {

    color: #ffffff;

    border-color:
        rgba(0,229,255,0.35);

    transform: translateY(-2px);
}


/* =========================
   MAIN
   ========================= */

.container {

    width: min(1180px, 90%);

    margin: 0 auto;

    padding: 60px 0 80px;
}


/* =========================
   HERO
   ========================= */

.hero {

    margin-bottom: 45px;
}

.eyebrow {

    display: inline-flex;

    align-items: center;

    gap: 8px;

    padding: 8px 13px;

    border-radius: 30px;

    background:
        rgba(0,229,255,0.07);

    border:
        1px solid rgba(0,229,255,0.18);

    color: #66eaff;

    font-size: 12px;

    font-weight: 700;

    letter-spacing: 1.2px;

    text-transform: uppercase;

    margin-bottom: 18px;
}

.dot {

    width: 7px;

    height: 7px;

    border-radius: 50%;

    background: #00e5ff;

    box-shadow:
        0 0 12px #00e5ff;
}

.hero h1 {

    font-size:
        clamp(38px, 6vw, 68px);

    line-height: 1.05;

    letter-spacing: -2px;

    margin-bottom: 18px;

    background:
        linear-gradient(
            90deg,
            #ffffff,
            #a9b5d6,
            #66eaff
        );

    -webkit-background-clip: text;

    -webkit-text-fill-color: transparent;
}

.hero p {

    max-width: 650px;

    color: #8f99b5;

    font-size: 16px;

    line-height: 1.7;
}


/* =========================
   SECTION HEADER
   ========================= */

.section-header {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 20px;

    margin-bottom: 20px;
}

.section-title {

    font-size: 23px;

    font-weight: 750;

    letter-spacing: -0.4px;
}

.section-subtitle {

    color: #69738f;

    font-size: 13px;
}


/* =========================
   REQUEST GRID
   ========================= */

.request-grid {

    display: grid;

    grid-template-columns:
        repeat(auto-fit, minmax(280px, 1fr));

    gap: 18px;

    margin-bottom: 55px;
}


/* =========================
   CARD
   ========================= */

.request-card {

    position: relative;

    padding: 24px;

    border-radius: 22px;

    background:
        linear-gradient(
            145deg,
            rgba(255,255,255,0.065),
            rgba(255,255,255,0.025)
        );

    border:
        1px solid rgba(255,255,255,0.09);

    backdrop-filter: blur(18px);

    box-shadow:
        0 18px 45px rgba(0,0,0,0.22);

    transition:
        transform 0.3s ease,
        border-color 0.3s ease,
        box-shadow 0.3s ease;

    overflow: hidden;
}

.request-card::before {

    content: "";

    position: absolute;

    width: 130px;

    height: 130px;

    right: -70px;

    top: -70px;

    background:
        rgba(0,229,255,0.08);

    filter: blur(25px);

    border-radius: 50%;
}

.request-card:hover {

    transform:
        translateY(-6px);

    border-color:
        rgba(0,229,255,0.25);

    box-shadow:
        0 22px 55px rgba(0,0,0,0.35),
        0 0 25px rgba(0,229,255,0.05);
}


/* =========================
   PROFILE
   ========================= */

.profile {

    display: flex;

    align-items: center;

    gap: 15px;

    margin-bottom: 22px;
}

.avatar {

    width: 52px;

    height: 52px;

    min-width: 52px;

    display: flex;

    align-items: center;

    justify-content: center;

    border-radius: 16px;

    background:
        linear-gradient(
            135deg,
            rgba(0,229,255,0.9),
            rgba(139,92,246,0.9)
        );

    color: white;

    font-size: 19px;

    font-weight: 800;

    box-shadow:
        0 0 25px rgba(0,229,255,0.12);
}

.profile h3 {

    font-size: 17px;

    margin-bottom: 5px;
}

.email {

    color: #707a96;

    font-size: 12px;

    word-break: break-word;
}


/* =========================
   INFO
   ========================= */

.info-row {

    display: flex;

    align-items: center;

    justify-content: space-between;

    padding: 13px 0;

    border-top:
        1px solid rgba(255,255,255,0.06);
}

.info-label {

    color: #6f7893;

    font-size: 12px;

    text-transform: uppercase;

    letter-spacing: 0.7px;
}

.info-value {

    font-size: 13px;

    font-weight: 650;
}


/* =========================
   REQUEST DETAILS
   ========================= */

.request-details {

    margin-top: 5px;

    margin-bottom: 5px;
}

.request-title {

    font-size: 14px;

    font-weight: 700;

    color: #dce4ff;

    margin-bottom: 7px;
}

.request-message {

    color: #7f89a4;

    font-size: 12px;

    line-height: 1.6;
}


/* =========================
   STATUS
   ========================= */

.status {

    display: inline-flex;

    align-items: center;

    gap: 7px;

    padding: 7px 11px;

    border-radius: 30px;

    font-size: 11px;

    font-weight: 800;

    letter-spacing: 0.5px;
}

.status::before {

    content: "";

    width: 6px;

    height: 6px;

    border-radius: 50%;
}

.pending {

    color: #ffd76a;

    background:
        rgba(255,193,7,0.09);

    border:
        1px solid rgba(255,193,7,0.18);
}

.pending::before {

    background: #ffc107;

    box-shadow:
        0 0 9px #ffc107;
}

.accepted {

    color: #64f5b0;

    background:
        rgba(0,255,170,0.08);

    border:
        1px solid rgba(0,255,170,0.18);
}

.accepted::before {

    background: #00ffaa;

    box-shadow:
        0 0 9px #00ffaa;
}

.rejected {

    color: #ff8290;

    background:
        rgba(255,70,90,0.08);

    border:
        1px solid rgba(255,70,90,0.18);
}

.rejected::before {

    background: #ff5267;

    box-shadow:
        0 0 9px #ff5267;
}

.cancelled {

    color: #aab2c8;

    background:
        rgba(150,160,180,0.08);

    border:
        1px solid rgba(150,160,180,0.14);
}

.cancelled::before {

    background: #8d95aa;
}

.completed {

    color: #8fd8ff;

    background:
        rgba(0,180,255,0.08);

    border:
        1px solid rgba(0,180,255,0.16);
}

.completed::before {

    background: #3ecbff;

    box-shadow:
        0 0 9px #3ecbff;
}


/* =========================
   ACTIONS
   ========================= */

.actions {

    display: grid;

    grid-template-columns:
        1fr 1fr;

    gap: 10px;

    margin-top: 20px;
}

.btn {

    border: none;

    border-radius: 12px;

    padding: 12px 14px;

    font-size: 13px;

    font-weight: 750;

    cursor: pointer;

    transition: 0.25s;
}

.btn-accept {

    color: #04130d;

    background:
        linear-gradient(
            135deg,
            #00ffaa,
            #65f5b0
        );

    box-shadow:
        0 8px 20px rgba(0,255,170,0.12);
}

.btn-accept:hover {

    transform:
        translateY(-2px);

    box-shadow:
        0 12px 28px rgba(0,255,170,0.22);
}

.btn-reject {

    color: #ff9aa5;

    background:
        rgba(255,70,90,0.07);

    border:
        1px solid rgba(255,70,90,0.18);
}

.btn-reject:hover {

    color: white;

    background:
        rgba(255,70,90,0.14);

    transform:
        translateY(-2px);
}


/* =========================
   EMPTY STATE
   ========================= */

.empty {

    padding: 55px 25px;

    text-align: center;

    border-radius: 22px;

    background:
        rgba(255,255,255,0.025);

    border:
        1px dashed rgba(255,255,255,0.10);

    margin-bottom: 55px;
}

.empty-icon {

    font-size: 38px;

    margin-bottom: 15px;

    opacity: 0.75;
}

.empty h3 {

    font-size: 17px;

    margin-bottom: 8px;
}

.empty p {

    color: #69738f;

    font-size: 13px;
}


/* =========================
   FOOTER BUTTON
   ========================= */

.bottom-action {

    text-align: center;

    padding-top: 10px;
}

.dashboard-btn {

    display: inline-flex;

    align-items: center;

    gap: 10px;

    padding: 14px 23px;

    border-radius: 14px;

    color: #ffffff;

    text-decoration: none;

    font-weight: 750;

    font-size: 14px;

    background:
        linear-gradient(
            135deg,
            rgba(0,229,255,0.16),
            rgba(139,92,246,0.16)
        );

    border:
        1px solid rgba(0,229,255,0.22);

    transition: 0.25s;
}

.dashboard-btn:hover {

    transform:
        translateY(-3px);

    border-color:
        rgba(0,229,255,0.45);

    box-shadow:
        0 12px 30px rgba(0,229,255,0.08);
}


/* =========================
   MOBILE
   ========================= */

@media (max-width: 650px) {

    .navbar {

        padding: 16px 5%;
    }

    .logo {

        font-size: 15px;
    }

    .logo-icon {

        width: 34px;

        height: 34px;
    }

    .nav-back {

        padding: 8px 12px;

        font-size: 12px;
    }

    .container {

        width: 92%;

        padding-top: 40px;
    }

    .hero h1 {

        letter-spacing: -1.2px;
    }

    .section-header {

        align-items: flex-start;

        flex-direction: column;

        gap: 5px;
    }

    .request-grid {

        grid-template-columns: 1fr;
    }

    .actions {

        grid-template-columns: 1fr;
    }
}

</style>

</head>


<body>


<!-- =========================
     NAVBAR
     ========================= -->

<nav class="navbar">


    <div class="logo">


        <div class="logo-icon">

            ⇄

        </div>


        <span>

            Campus Skill Exchange

        </span>


    </div>


    <a
        href="dashboard.php"
        class="nav-back"
    >

        ← Dashboard

    </a>


</nav>



<main class="container">


<!-- =========================
     HERO
     ========================= -->

<section class="hero">


    <div class="eyebrow">

        <span class="dot"></span>

        Skill Exchange Network

    </div>


    <h1>

        Exchange<br>

        Requests

    </h1>


    <p>

        Connect with students, accept meaningful skill exchanges,
        and build your learning network across campus.

    </p>


</section>



<!-- =========================
     INCOMING REQUESTS
     ========================= -->

<section>


    <div class="section-header">


        <div class="section-title">

            Incoming Requests

        </div>


        <div class="section-subtitle">

            Students who want to exchange skills with you

        </div>


    </div>



    <?php if ($incoming->num_rows > 0): ?>


        <div class="request-grid">


        <?php while ($row = $incoming->fetch_assoc()): ?>


            <?php

            $name = $row["full_name"];

            $initial = strtoupper(
                substr($name, 0, 1)
            );

            $status_class =
                strtolower($row["status"]);

            ?>


            <div class="request-card">


                <div class="profile">


                    <div class="avatar">

                        <?php

                        echo htmlspecialchars(
                            $initial
                        );

                        ?>

                    </div>


                    <div>


                        <h3>

                            <?php

                            echo htmlspecialchars(
                                $name
                            );

                            ?>

                        </h3>


                        <div class="email">

                            <?php

                            echo htmlspecialchars(
                                $row["email"]
                            );

                            ?>

                        </div>


                    </div>


                </div>



                <?php if (!empty($row["request_title"])): ?>


                    <div class="request-details">


                        <div class="request-title">

                            <?php

                            echo htmlspecialchars(
                                $row["request_title"]
                            );

                            ?>

                        </div>


                        <?php if (!empty($row["message"])): ?>


                            <div class="request-message">

                                <?php

                                echo htmlspecialchars(
                                    $row["message"]
                                );

                                ?>

                            </div>


                        <?php endif; ?>


                    </div>


                <?php endif; ?>



                <div class="info-row">


                    <span class="info-label">

                        Request ID

                    </span>


                    <span class="info-value">

                        #

                        <?php

                        echo $row["request_id"];

                        ?>

                    </span>


                </div>



                <div class="info-row">


                    <span class="info-label">

                        Status

                    </span>


                    <span
                        class="status
                        <?php
                        echo htmlspecialchars(
                            $status_class
                        );
                        ?>"
                    >

                        <?php

                        echo htmlspecialchars(
                            $row["status"]
                        );

                        ?>

                    </span>


                </div>



                <?php if ($row["status"] === "Pending"): ?>


                    <form
                        method="POST"
                        class="actions"
                    >


                        <input
                            type="hidden"
                            name="request_id"
                            value="<?php
                            echo $row["request_id"];
                            ?>"
                        >


                        <button
                            type="submit"
                            name="action"
                            value="Accept"
                            class="btn btn-accept"
                        >

                            ✓ Accept

                        </button>


                        <button
                            type="submit"
                            name="action"
                            value="Reject"
                            class="btn btn-reject"
                        >

                            ✕ Reject

                        </button>


                    </form>


                <?php endif; ?>


            </div>


        <?php endwhile; ?>


        </div>


    <?php else: ?>


        <div class="empty">


            <div class="empty-icon">

                ✨

            </div>


            <h3>

                No incoming requests

            </h3>


            <p>

                When another student sends you a skill exchange request,
                it will appear here.

            </p>


        </div>


    <?php endif; ?>


</section>



<!-- =========================
     SENT REQUESTS
     ========================= -->

<section>


    <div class="section-header">


        <div class="section-title">

            Sent Requests

        </div>


        <div class="section-subtitle">

            Track the exchange requests you have sent

        </div>


    </div>



    <?php if ($sent->num_rows > 0): ?>


        <div class="request-grid">


        <?php while ($row = $sent->fetch_assoc()): ?>


            <?php

            $name = $row["full_name"];

            $initial = strtoupper(
                substr($name, 0, 1)
            );

            $status_class =
                strtolower($row["status"]);

            ?>


            <div class="request-card">


                <div class="profile">


                    <div class="avatar">

                        <?php

                        echo htmlspecialchars(
                            $initial
                        );

                        ?>

                    </div>


                    <div>


                        <h3>

                            <?php

                            echo htmlspecialchars(
                                $name
                            );

                            ?>

                        </h3>


                        <div class="email">

                            <?php

                            echo htmlspecialchars(
                                $row["email"]
                            );

                            ?>

                        </div>


                    </div>


                </div>



                <?php if (!empty($row["request_title"])): ?>


                    <div class="request-details">


                        <div class="request-title">

                            <?php

                            echo htmlspecialchars(
                                $row["request_title"]
                            );

                            ?>

                        </div>


                        <?php if (!empty($row["message"])): ?>


                            <div class="request-message">

                                <?php

                                echo htmlspecialchars(
                                    $row["message"]
                                );

                                ?>

                            </div>


                        <?php endif; ?>


                    </div>


                <?php endif; ?>



                <div class="info-row">


                    <span class="info-label">

                        Request ID

                    </span>


                    <span class="info-value">

                        #

                        <?php

                        echo $row["request_id"];

                        ?>

                    </span>


                </div>



                <div class="info-row">


                    <span class="info-label">

                        Status

                    </span>


                    <span
                        class="status
                        <?php
                        echo htmlspecialchars(
                            $status_class
                        );
                        ?>"
                    >

                        <?php

                        echo htmlspecialchars(
                            $row["status"]
                        );

                        ?>

                    </span>


                </div>


            </div>


        <?php endwhile; ?>


        </div>


    <?php else: ?>


        <div class="empty">


            <div class="empty-icon">

                🚀

            </div>


            <h3>

                No sent requests

            </h3>


            <p>

                Find a skill partner and send your first exchange request.

            </p>


        </div>


    <?php endif; ?>


</section>



<!-- =========================
     DASHBOARD
     ========================= -->

<div class="bottom-action">


    <a
        href="dashboard.php"
        class="dashboard-btn"
    >

        ← Return to Dashboard

    </a>


</div>


</main>


</body>

</html>
```

