<?php

session_start();
include "db.php";

/* Check login */
if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

$student_id = (int) $_SESSION["student_id"];
$message = "";


/* =========================
   Submit Review
   ========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $session_id = (int) ($_POST["session_id"] ?? 0);
    $rating = (int) ($_POST["rating_score"] ?? 0);
    $review_text = trim($_POST["feedback_text"] ?? "");

    if ($session_id <= 0) {

        $message = "Invalid session.";

    } elseif ($rating < 1 || $rating > 5) {

        $message = "Rating must be between 1 and 5.";

    } else {

        /*
         * Check whether the logged-in student is a participant
         * of this completed session.
         *
         * Also get the other participant's student_id.
         */

        $check = $conn->prepare(
            "SELECT
                s.session_id,
                er.requester_id,
                er.receiver_id
             FROM session s
             INNER JOIN exchange_request er
                ON s.request_id = er.request_id
             WHERE s.session_id = ?
             AND s.session_status = 'Completed'
             AND er.status = 'Accepted'
             AND (
                 er.requester_id = ?
                 OR er.receiver_id = ?
             )
             LIMIT 1"
        );

        $check->bind_param(
            "iii",
            $session_id,
            $student_id,
            $student_id
        );

        $check->execute();

        $check_result = $check->get_result();


        if ($check_result->num_rows !== 1) {

            $message =
                "You can only review your completed sessions.";

        } else {

            $session_data = $check_result->fetch_assoc();

            /*
             * Determine who is being reviewed.
             *
             * If logged-in student is requester,
             * reviewed student = receiver.
             *
             * Otherwise reviewed student = requester.
             */

            if ((int) $session_data["requester_id"] === $student_id) {

                $reviewed_student_id =
                    (int) $session_data["receiver_id"];

            } else {

                $reviewed_student_id =
                    (int) $session_data["requester_id"];
            }


            /*
             * Check duplicate review
             */

            $duplicate = $conn->prepare(
                "SELECT review_id
                 FROM rating_review
                 WHERE session_id = ?
                 AND reviewer_id = ?
                 LIMIT 1"
            );

            $duplicate->bind_param(
                "ii",
                $session_id,
                $student_id
            );

            $duplicate->execute();

            $duplicate_result = $duplicate->get_result();


            if ($duplicate_result->num_rows > 0) {

                $message =
                    "You have already reviewed this session.";

            } else {

                /*
                 * Insert review
                 *
                 * rating_review columns:
                 *
                 * session_id
                 * reviewer_id
                 * reviewed_student_id
                 * rating
                 * review_text
                 */

                $insert = $conn->prepare(
                    "INSERT INTO rating_review
                    (
                        session_id,
                        reviewer_id,
                        reviewed_student_id,
                        rating,
                        review_text
                    )
                    VALUES (?, ?, ?, ?, ?)"
                );

                $insert->bind_param(
                    "iiiis",
                    $session_id,
                    $student_id,
                    $reviewed_student_id,
                    $rating,
                    $review_text
                );


                if ($insert->execute()) {

                    $message =
                        "Review submitted successfully! ⭐";

                } else {

                    $message =
                        "Error submitting review.";
                }

                $insert->close();
            }

            $duplicate->close();
        }

        $check->close();
    }
}


/* =========================
   Get Completed Sessions
   ========================= */

$stmt_sessions = $conn->prepare(
    "SELECT
        s.session_id,
        er.request_title AS topic,

        er.requester_id,
        er.receiver_id,

        requester.full_name AS requester_name,
        receiver.full_name AS receiver_name

     FROM session s

     INNER JOIN exchange_request er
        ON s.request_id = er.request_id

     INNER JOIN student requester
        ON er.requester_id = requester.student_id

     INNER JOIN student receiver
        ON er.receiver_id = receiver.student_id

     WHERE s.session_status = 'Completed'

     AND er.status = 'Accepted'

     AND (
        er.requester_id = ?
        OR er.receiver_id = ?
     )

     ORDER BY s.session_id DESC"
);

$stmt_sessions->bind_param(
    "ii",
    $student_id,
    $student_id
);

$stmt_sessions->execute();

$sessions_result = $stmt_sessions->get_result();


/* =========================
   Get All Reviews
   ========================= */

$stmt_reviews = $conn->prepare(
    "SELECT
        r.review_id,
        r.session_id,
        r.rating,
        r.review_text,

        er.request_title AS topic,

        reviewer.full_name AS reviewer_name

     FROM rating_review r

     INNER JOIN session s
        ON r.session_id = s.session_id

     INNER JOIN exchange_request er
        ON s.request_id = er.request_id

     INNER JOIN student reviewer
        ON r.reviewer_id = reviewer.student_id

     ORDER BY r.review_id DESC"
);

$stmt_reviews->execute();

$reviews_result = $stmt_reviews->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Reviews • Campus Skill Exchange</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --bg: #070914;
            --card: rgba(17, 22, 39, 0.72);
            --card-2: rgba(12, 17, 31, 0.82);
            --border: rgba(255, 255, 255, 0.09);
            --text: #f4f7ff;
            --muted: #929bb5;
            --cyan: #52e6ff;
            --purple: #9b7bff;
            --green: #55e6a5;
            --yellow: #ffd86b;
            --danger: #ff6b8a;
        }

        body {
            min-height: 100vh;
            color: var(--text);
            font-family: "Inter", sans-serif;

            background:
                radial-gradient(
                    circle at 10% 5%,
                    rgba(82, 230, 255, 0.13),
                    transparent 28%
                ),
                radial-gradient(
                    circle at 90% 15%,
                    rgba(155, 123, 255, 0.16),
                    transparent 30%
                ),
                radial-gradient(
                    circle at 50% 100%,
                    rgba(82, 230, 255, 0.07),
                    transparent 32%
                ),
                var(--bg);

            overflow-x: hidden;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            pointer-events: none;

            background-image:
                linear-gradient(
                    rgba(255,255,255,0.018) 1px,
                    transparent 1px
                ),
                linear-gradient(
                    90deg,
                    rgba(255,255,255,0.018) 1px,
                    transparent 1px
                );

            background-size: 45px 45px;

            mask-image:
                linear-gradient(
                    to bottom,
                    black,
                    transparent 85%
                );
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .container {
            width: min(1180px, 92%);
            margin: auto;
        }


        /* =========================
           NAVBAR
           ========================= */

        .navbar {
            position: sticky;
            top: 18px;
            z-index: 50;

            width: min(1180px, 92%);
            margin: 18px auto 0;

            padding: 14px 20px;

            display: flex;
            align-items: center;
            justify-content: space-between;

            border: 1px solid var(--border);
            border-radius: 18px;

            background: rgba(8, 12, 25, 0.72);
            backdrop-filter: blur(20px);

            box-shadow:
                0 20px 60px rgba(0,0,0,0.35);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 11px;

            font-family: "Space Grotesk", sans-serif;
            font-weight: 700;
            letter-spacing: -0.3px;
        }

        .brand-icon {
            width: 38px;
            height: 38px;

            display: grid;
            place-items: center;

            border-radius: 12px;

            background:
                linear-gradient(
                    135deg,
                    rgba(82,230,255,0.18),
                    rgba(155,123,255,0.22)
                );

            border: 1px solid rgba(82,230,255,0.22);

            box-shadow:
                0 0 25px rgba(82,230,255,0.08);
        }

        .brand span {
            color: var(--cyan);
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-user {
            color: var(--muted);
            font-size: 13px;
        }

        .dashboard-btn {
            padding: 10px 15px;

            border-radius: 11px;

            border:
                1px solid rgba(82,230,255,0.18);

            background:
                rgba(82,230,255,0.07);

            color: var(--cyan);

            font-size: 13px;
            font-weight: 700;

            transition: 0.25s ease;
        }

        .dashboard-btn:hover {
            transform: translateY(-2px);

            background:
                rgba(82,230,255,0.13);

            box-shadow:
                0 8px 30px rgba(82,230,255,0.12);
        }


        /* =========================
           HERO
           ========================= */

        .hero {
            padding: 72px 0 42px;
            text-align: center;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;

            padding: 8px 13px;

            border:
                1px solid rgba(82,230,255,0.17);

            border-radius: 999px;

            background:
                rgba(82,230,255,0.055);

            color: var(--cyan);

            font-size: 12px;
            font-weight: 700;

            letter-spacing: 0.8px;
            text-transform: uppercase;
        }

        .hero h1 {
            margin-top: 20px;

            font-family: "Space Grotesk", sans-serif;

            font-size: clamp(38px, 6vw, 68px);

            line-height: 0.98;
            letter-spacing: -2.8px;
        }

        .hero h1 .gradient {
            background:
                linear-gradient(
                    100deg,
                    #ffffff,
                    var(--cyan),
                    var(--purple)
                );

            -webkit-background-clip: text;
            background-clip: text;

            color: transparent;
        }

        .hero p {
            max-width: 650px;
            margin: 20px auto 0;

            color: var(--muted);

            line-height: 1.7;
            font-size: 15px;
        }


        /* =========================
           ALERT
           ========================= */

        .alert {
            margin: 0 auto 28px;

            padding: 15px 18px;

            border-radius: 15px;

            border:
                1px solid rgba(82,230,255,0.16);

            background:
                rgba(82,230,255,0.065);

            color: #dffaff;

            text-align: center;

            box-shadow:
                0 12px 40px rgba(0,0,0,0.18);
        }


        /* =========================
           SECTION
           ========================= */

        .section {
            margin-top: 32px;
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: end;

            margin-bottom: 18px;
        }

        .section-title {
            font-family: "Space Grotesk", sans-serif;

            font-size: 23px;
            font-weight: 700;
        }

        .section-subtitle {
            margin-top: 5px;

            color: var(--muted);

            font-size: 13px;
        }


        /* =========================
           REVIEW CARDS
           ========================= */

        .session-grid,
        .review-grid {
            display: grid;

            grid-template-columns:
                repeat(auto-fit, minmax(330px, 1fr));

            gap: 18px;
        }

        .glass-card {
            position: relative;

            padding: 22px;

            border:
                1px solid var(--border);

            border-radius: 22px;

            background:
                linear-gradient(
                    145deg,
                    rgba(25,31,53,0.76),
                    rgba(10,14,27,0.78)
                );

            backdrop-filter: blur(18px);

            box-shadow:
                0 20px 55px rgba(0,0,0,0.22);

            overflow: hidden;

            transition:
                transform 0.28s ease,
                border-color 0.28s ease,
                box-shadow 0.28s ease;
        }

        .glass-card::before {
            content: "";

            position: absolute;

            width: 180px;
            height: 180px;

            right: -80px;
            top: -90px;

            background:
                rgba(82,230,255,0.07);

            filter: blur(35px);

            pointer-events: none;
        }

        .glass-card:hover {
            transform: translateY(-5px);

            border-color:
                rgba(82,230,255,0.22);

            box-shadow:
                0 25px 70px rgba(0,0,0,0.32),
                0 0 35px rgba(82,230,255,0.05);
        }


        /* =========================
           SESSION CARD
           ========================= */

        .session-top {
            display: flex;
            justify-content: space-between;

            gap: 14px;
        }

        .session-icon {
            width: 48px;
            height: 48px;

            flex-shrink: 0;

            display: grid;
            place-items: center;

            border-radius: 15px;

            font-size: 21px;

            background:
                linear-gradient(
                    135deg,
                    rgba(82,230,255,0.12),
                    rgba(155,123,255,0.14)
                );

            border:
                1px solid rgba(82,230,255,0.13);
        }

        .session-id {
            color: var(--muted);

            font-size: 11px;
            font-weight: 600;
        }

        .session-title {
            margin-top: 5px;

            font-family: "Space Grotesk", sans-serif;

            font-size: 19px;
            font-weight: 700;
        }

        .participant-box {
            margin-top: 20px;

            padding: 14px;

            border-radius: 14px;

            background:
                rgba(255,255,255,0.035);

            border:
                1px solid rgba(255,255,255,0.06);
        }

        .small-label {
            color: var(--muted);

            font-size: 10px;
            font-weight: 700;

            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .participants {
            margin-top: 8px;

            display: flex;
            align-items: center;

            gap: 8px;

            font-size: 13px;
            font-weight: 600;
        }

        .participant {
            padding: 7px 10px;

            border-radius: 9px;

            background:
                rgba(155,123,255,0.08);

            border:
                1px solid rgba(155,123,255,0.13);
        }

        .arrow {
            color: var(--cyan);
        }


        /* =========================
           FORM
           ========================= */

        .review-form {
            margin-top: 20px;
        }

        .field {
            margin-top: 15px;
        }

        .field label {
            display: block;

            margin-bottom: 7px;

            color: #cbd2e6;

            font-size: 12px;
            font-weight: 600;
        }

        select,
        textarea {
            width: 100%;

            border:
                1px solid rgba(255,255,255,0.08);

            border-radius: 12px;

            background:
                rgba(4,8,18,0.78);

            color: var(--text);

            outline: none;

            font-family: inherit;

            transition: 0.25s ease;
        }

        select {
            height: 46px;

            padding: 0 13px;
        }

        textarea {
            min-height: 105px;

            padding: 13px;

            resize: vertical;
        }

        select:focus,
        textarea:focus {
            border-color:
                rgba(82,230,255,0.38);

            box-shadow:
                0 0 0 4px rgba(82,230,255,0.06);
        }

        select option {
            background: #0b1020;
            color: white;
        }

        .submit-btn {
            width: 100%;

            margin-top: 16px;

            height: 46px;

            border: 0;

            border-radius: 12px;

            cursor: pointer;

            color: #061019;

            font-size: 13px;
            font-weight: 800;

            background:
                linear-gradient(
                    100deg,
                    var(--cyan),
                    #8defff
                );

            box-shadow:
                0 10px 30px rgba(82,230,255,0.12);

            transition: 0.25s ease;
        }

        .submit-btn:hover {
            transform: translateY(-2px);

            box-shadow:
                0 14px 35px rgba(82,230,255,0.22);
        }


        /* =========================
           REVIEWED STATE
           ========================= */

        .reviewed {
            margin-top: 20px;

            padding: 15px;

            border-radius: 14px;

            border:
                1px solid rgba(85,230,165,0.17);

            background:
                rgba(85,230,165,0.055);

            color: #b9f8da;

            font-size: 13px;

            line-height: 1.5;
        }


        /* =========================
           PUBLIC REVIEW
           ========================= */

        .review-card {
            min-height: 220px;
        }

        .review-head {
            display: flex;
            align-items: center;

            gap: 12px;
        }

        .avatar {
            width: 44px;
            height: 44px;

            display: grid;
            place-items: center;

            flex-shrink: 0;

            border-radius: 14px;

            background:
                linear-gradient(
                    135deg,
                    rgba(82,230,255,0.18),
                    rgba(155,123,255,0.20)
                );

            border:
                1px solid rgba(255,255,255,0.08);

            font-family:
                "Space Grotesk",
                sans-serif;

            font-weight: 800;

            color: var(--cyan);
        }

        .reviewer-name {
            font-weight: 700;
            font-size: 14px;
        }

        .review-topic {
            margin-top: 3px;

            color: var(--muted);

            font-size: 12px;
        }

        .rating {
            margin-top: 18px;

            display: flex;
            align-items: center;
            justify-content: space-between;

            gap: 10px;
        }

        .stars {
            letter-spacing: 2px;
            font-size: 17px;
        }

        .score {
            color: var(--yellow);

            font-size: 12px;
            font-weight: 700;
        }

        .feedback {
            margin-top: 17px;

            padding: 14px;

            border-radius: 13px;

            background:
                rgba(255,255,255,0.035);

            border:
                1px solid rgba(255,255,255,0.055);

            color: #c5ccdf;

            font-size: 13px;

            line-height: 1.7;
        }

        .no-feedback {
            margin-top: 17px;

            color: #6f7891;

            font-size: 12px;

            font-style: italic;
        }


        /* =========================
           EMPTY STATE
           ========================= */

        .empty {
            padding: 38px 20px;

            text-align: center;

            border-radius: 20px;

            border:
                1px dashed rgba(255,255,255,0.1);

            background:
                rgba(255,255,255,0.018);

            color: var(--muted);
        }

        .empty-icon {
            font-size: 34px;

            margin-bottom: 12px;
        }

        .empty strong {
            display: block;

            color: #dce2f2;

            margin-bottom: 6px;
        }


        /* =========================
           FOOTER
           ========================= */

        .footer {
            padding: 55px 0 35px;

            text-align: center;

            color: #59627a;

            font-size: 12px;
        }


        /* =========================
           RESPONSIVE
           ========================= */

        @media (max-width: 700px) {

            .navbar {
                top: 10px;

                margin-top: 10px;
            }

            .nav-user {
                display: none;
            }

            .hero {
                padding-top: 55px;
            }

            .hero h1 {
                letter-spacing: -1.8px;
            }

            .session-grid,
            .review-grid {
                grid-template-columns: 1fr;
            }

            .glass-card {
                padding: 18px;
            }

            .participants {
                flex-wrap: wrap;
            }

        }

    </style>

</head>


<body>


<!-- =========================
     NAVBAR
     ========================= -->

<nav class="navbar">

    <a href="dashboard.php" class="brand">

        <div class="brand-icon">
            ✦
        </div>

        <div>
            Campus <span>Skill</span> Exchange
        </div>

    </a>


    <div class="nav-right">

        <div class="nav-user">

            <?php

            echo htmlspecialchars(
                $_SESSION["student_name"] ?? "Student"
            );

            ?>

        </div>


        <a
            href="dashboard.php"
            class="dashboard-btn"
        >
            ← Dashboard
        </a>

    </div>

</nav>



<div class="container">


    <!-- =========================
         HERO
         ========================= -->

    <section class="hero">

        <div class="eyebrow">
            ⭐ Community Feedback
        </div>


        <h1>

            Learn.

            <span class="gradient">
                Share.
            </span>

            Grow.

        </h1>


        <p>

            Your completed sessions become stories.
            Rate your learning experience, share useful feedback,
            and help other students find great skill partners.

        </p>

    </section>



    <!-- =========================
         ALERT
         ========================= -->

    <?php if ($message !== ""): ?>

        <div class="alert">

            <?php

            echo htmlspecialchars($message);

            ?>

        </div>

    <?php endif; ?>



    <!-- =========================
         COMPLETED SESSIONS
         ========================= -->

    <section class="section">


        <div class="section-heading">

            <div>

                <div class="section-title">

                    📝 Review a Completed Session

                </div>


                <div class="section-subtitle">

                    Tell your skill partner how the session went.

                </div>

            </div>

        </div>



        <?php if ($sessions_result->num_rows === 0): ?>


            <div class="empty">

                <div class="empty-icon">
                    🎓
                </div>


                <strong>
                    No completed sessions yet
                </strong>


                You will be able to leave a review after
                completing a skill exchange session.

            </div>


        <?php else: ?>


            <div class="session-grid">


                <?php while ($session = $sessions_result->fetch_assoc()): ?>


                    <?php

                    /*
                     * Check if current student already reviewed
                     */

                    $review_check = $conn->prepare(
                        "SELECT review_id
                         FROM rating_review
                         WHERE session_id = ?
                         AND reviewer_id = ?
                         LIMIT 1"
                    );

                    $review_check->bind_param(
                        "ii",
                        $session["session_id"],
                        $student_id
                    );

                    $review_check->execute();

                    $review_check_result =
                        $review_check->get_result();

                    ?>


                    <div class="glass-card">


                        <!-- SESSION TOP -->

                        <div class="session-top">


                            <div>

                                <div class="session-id">

                                    SESSION #

                                    <?php

                                    echo htmlspecialchars(
                                        $session["session_id"]
                                    );

                                    ?>

                                </div>


                                <div class="session-title">

                                    <?php

                                    echo htmlspecialchars(
                                        $session["topic"]
                                    );

                                    ?>

                                </div>

                            </div>


                            <div class="session-icon">
                                🎯
                            </div>


                        </div>



                        <!-- PARTICIPANTS -->

                        <div class="participant-box">


                            <div class="small-label">

                                Participants

                            </div>


                            <div class="participants">


                                <span class="participant">

                                    <?php

                                    echo htmlspecialchars(
                                        $session["requester_name"]
                                    );

                                    ?>

                                </span>


                                <span class="arrow">
                                    ↔
                                </span>


                                <span class="participant">

                                    <?php

                                    echo htmlspecialchars(
                                        $session["receiver_name"]
                                    );

                                    ?>

                                </span>


                            </div>

                        </div>



                        <!-- ALREADY REVIEWED -->

                        <?php if ($review_check_result->num_rows > 0): ?>


                            <div class="reviewed">

                                ✓ You have already reviewed
                                this completed session.

                            </div>


                        <?php else: ?>


                            <!-- REVIEW FORM -->

                            <form
                                method="POST"
                                class="review-form"
                            >


                                <input
                                    type="hidden"
                                    name="session_id"
                                    value="<?php

                                    echo (int)
                                        $session["session_id"];

                                    ?>"
                                >



                                <!-- RATING -->

                                <div class="field">


                                    <label>
                                        Your Rating
                                    </label>


                                    <select
                                        name="rating_score"
                                        required
                                    >


                                        <option value="">

                                            Select your rating

                                        </option>


                                        <option value="5">

                                            ⭐⭐⭐⭐⭐
                                            5 — Excellent

                                        </option>


                                        <option value="4">

                                            ⭐⭐⭐⭐
                                            4 — Very Good

                                        </option>


                                        <option value="3">

                                            ⭐⭐⭐
                                            3 — Good

                                        </option>


                                        <option value="2">

                                            ⭐⭐
                                            2 — Fair

                                        </option>


                                        <option value="1">

                                            ⭐
                                            1 — Poor

                                        </option>


                                    </select>

                                </div>



                                <!-- FEEDBACK -->

                                <div class="field">


                                    <label>
                                        Feedback
                                    </label>


                                    <textarea
                                        name="feedback_text"
                                        placeholder="Share what you liked, learned, or what could be improved..."
                                    ></textarea>


                                </div>



                                <!-- SUBMIT -->

                                <button
                                    type="submit"
                                    class="submit-btn"
                                >

                                    Submit Review ⭐

                                </button>


                            </form>


                        <?php endif; ?>


                    </div>


                    <?php

                    $review_check->close();

                    ?>


                <?php endwhile; ?>


            </div>


        <?php endif; ?>


    </section>



    <!-- =========================
         ALL REVIEWS
         ========================= -->

    <section class="section">


        <div class="section-heading">


            <div>


                <div class="section-title">

                    🌟 Student Reviews

                </div>


                <div class="section-subtitle">

                    Real feedback from the Campus Skill Exchange community.

                </div>


            </div>


        </div>



        <?php if ($reviews_result->num_rows === 0): ?>


            <div class="empty">


                <div class="empty-icon">
                    💬
                </div>


                <strong>

                    No reviews available yet

                </strong>


                Be the first student to share
                your experience.


            </div>


        <?php else: ?>


            <div class="review-grid">


                <?php while ($review = $reviews_result->fetch_assoc()): ?>


                    <?php

                    /*
                     * Actual rating_review column is "rating"
                     */

                    $rating =
                        (int) $review["rating"];


                    $reviewer_name =
                        $review["reviewer_name"];


                    $reviewer_name_trimmed =
                        trim($reviewer_name);


                    $initial =
                        strtoupper(
                            substr(
                                $reviewer_name_trimmed,
                                0,
                                1
                            )
                        );

                    ?>


                    <div class="glass-card review-card">


                        <!-- REVIEW HEAD -->

                        <div class="review-head">


                            <div class="avatar">

                                <?php

                                echo htmlspecialchars(
                                    $initial
                                );

                                ?>

                            </div>


                            <div>


                                <div class="reviewer-name">

                                    <?php

                                    echo htmlspecialchars(
                                        $reviewer_name
                                    );

                                    ?>

                                </div>


                                <div class="review-topic">

                                    Reviewed:

                                    <?php

                                    echo htmlspecialchars(
                                        $review["topic"]
                                    );

                                    ?>

                                </div>


                            </div>


                        </div>



                        <!-- RATING -->

                        <div class="rating">


                            <div class="stars">

                                <?php

                                echo str_repeat(
                                    "⭐",
                                    $rating
                                );

                                ?>

                            </div>


                            <div class="score">

                                <?php

                                echo $rating;

                                ?>/5

                            </div>


                        </div>



                        <!-- FEEDBACK -->

                        <?php

                        if (
                            $review["review_text"] !== null
                            &&
                            trim(
                                $review["review_text"]
                            ) !== ""
                        ):

                        ?>


                            <div class="feedback">

                                “<?php

                                echo nl2br(
                                    htmlspecialchars(
                                        $review["review_text"]
                                    )
                                );

                                ?>”

                            </div>


                        <?php else: ?>


                            <div class="no-feedback">

                                No written feedback was provided.

                            </div>


                        <?php endif; ?>


                    </div>


                <?php endwhile; ?>


            </div>


        <?php endif; ?>


    </section>



    <!-- =========================
         FOOTER
         ========================= -->

    <div class="footer">

        Campus Skill Exchange

        <br>

        <span>

            Learn from peers • Share your skills • Grow together

        </span>

    </div>


</div>


</body>

</html>


<?php

$stmt_sessions->close();

$stmt_reviews->close();

?>