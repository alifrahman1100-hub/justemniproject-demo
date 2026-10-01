<?php

session_start();
include "db.php";

/* Check Login */
if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION["student_id"];
$message = "";
$message_type = "";


/* =========================================================
   UPDATE SESSION STATUS
   ========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $session_id = (int) ($_POST["session_id"] ?? 0);
    $new_status = $_POST["session_status"] ?? "";

    $allowed_statuses = [
        "Scheduled",
        "Completed",
        "Cancelled"
    ];

    if ($session_id <= 0 || !in_array($new_status, $allowed_statuses, true)) {

        $message = "Invalid session information.";
        $message_type = "error";

    } else {

        /*
         * Check whether this session belongs to the logged-in student
         */
        $check = $conn->prepare(
            "SELECT s.session_id
             FROM session s
             INNER JOIN exchange_request er
                 ON s.request_id = er.request_id
             WHERE s.session_id = ?
             AND er.status = 'Accepted'
             AND (
                 er.requester_id = ?
                 OR er.receiver_id = ?
             )"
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

            $message = "You are not allowed to update this session.";
            $message_type = "error";

        } else {

            $update = $conn->prepare(
                "UPDATE session
                 SET session_status = ?
                 WHERE session_id = ?"
            );

            $update->bind_param(
                "si",
                $new_status,
                $session_id
            );

            if ($update->execute()) {

                $message = "Session status updated successfully!";
                $message_type = "success";

            } else {

                $message = "Error updating session.";
                $message_type = "error";
            }

            $update->close();
        }

        $check->close();
    }
}


/* =========================================================
   GET ALL SESSIONS CONNECTED TO CURRENT STUDENT
   ========================================================= */

$stmt = $conn->prepare(
    "SELECT
        s.session_id,
        s.request_id,
        er.request_title AS topic,
        s.session_status,

        er.requester_id,
        er.receiver_id,

        requester.full_name AS sender_name,
        requester.email AS sender_email,

        receiver.full_name AS receiver_name,
        receiver.email AS receiver_email

     FROM session s

     INNER JOIN exchange_request er
         ON s.request_id = er.request_id

     INNER JOIN student requester
         ON er.requester_id = requester.student_id

     INNER JOIN student receiver
         ON er.receiver_id = receiver.student_id

     WHERE er.status = 'Accepted'

     AND (
         er.requester_id = ?
         OR er.receiver_id = ?
     )

     ORDER BY s.session_id DESC"
);

$stmt->bind_param(
    "ii",
    $student_id,
    $student_id
);

$stmt->execute();

$sessions_result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Sessions - Campus Skill Exchange</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background:
                linear-gradient(
                    135deg,
                    #07111f,
                    #0b1c2d,
                    #102a43
                );
            min-height: 100vh;
            color: #ffffff;
        }

        /* =====================================================
           NAVBAR
           ===================================================== */

        .navbar {
            width: 100%;
            padding: 18px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;

            background: rgba(5, 15, 28, 0.85);

            border-bottom:
                1px solid rgba(255, 255, 255, 0.08);

            backdrop-filter: blur(12px);

            position: sticky;
            top: 0;
            z-index: 100;
        }

        .logo {
            font-size: 22px;
            font-weight: bold;
            color: #00e5ff;
            letter-spacing: 1px;
        }

        .dashboard-btn {
            text-decoration: none;
            color: #ffffff;

            padding: 10px 18px;

            border-radius: 10px;

            background:
                rgba(0, 229, 255, 0.1);

            border:
                1px solid rgba(0, 229, 255, 0.35);

            transition: 0.3s;
        }

        .dashboard-btn:hover {
            background: #00e5ff;
            color: #06121f;
        }


        /* =====================================================
           MAIN
           ===================================================== */

        .container {
            width: 90%;
            max-width: 1100px;

            margin: 50px auto;
        }


        /* =====================================================
           HERO
           ===================================================== */

        .hero {
            text-align: center;
            margin-bottom: 45px;
        }

        .hero h1 {
            font-size: 42px;
            margin-bottom: 12px;

            background:
                linear-gradient(
                    90deg,
                    #00e5ff,
                    #7c4dff
                );

            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero p {
            color: #aebdca;
            font-size: 16px;
        }


        /* =====================================================
           ALERT
           ===================================================== */

        .alert {
            padding: 15px 20px;

            border-radius: 12px;

            margin-bottom: 25px;

            font-size: 15px;
        }

        .alert.success {
            background: rgba(0, 255, 150, 0.1);

            border:
                1px solid rgba(0, 255, 150, 0.3);

            color: #65ffbc;
        }

        .alert.error {
            background: rgba(255, 70, 70, 0.1);

            border:
                1px solid rgba(255, 70, 70, 0.3);

            color: #ff8585;
        }


        /* =====================================================
           SECTION HEADER
           ===================================================== */

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;

            margin-bottom: 25px;
        }

        .section-header h2 {
            font-size: 25px;
        }

        .session-count {
            color: #8fa5b8;
            font-size: 14px;
        }


        /* =====================================================
           SESSION CARD
           ===================================================== */

        .session-card {

            background:
                rgba(255, 255, 255, 0.055);

            border:
                1px solid rgba(255, 255, 255, 0.1);

            border-radius: 18px;

            padding: 25px;

            margin-bottom: 22px;

            backdrop-filter: blur(15px);

            box-shadow:
                0 15px 40px rgba(0, 0, 0, 0.2);

            transition: 0.3s;
        }

        .session-card:hover {

            transform: translateY(-3px);

            border-color:
                rgba(0, 229, 255, 0.35);

            box-shadow:
                0 20px 50px rgba(0, 229, 255, 0.08);
        }


        /* =====================================================
           CARD TOP
           ===================================================== */

        .card-top {

            display: flex;
            justify-content: space-between;
            align-items: flex-start;

            gap: 20px;

            margin-bottom: 20px;
        }

        .topic {

            font-size: 22px;

            color: #ffffff;

            margin-bottom: 7px;
        }

        .request-id {

            font-size: 13px;

            color: #71889a;
        }


        /* =====================================================
           STATUS
           ===================================================== */

        .status {

            padding: 7px 13px;

            border-radius: 30px;

            font-size: 12px;

            font-weight: bold;

            white-space: nowrap;
        }

        .status.scheduled {

            color: #00e5ff;

            background:
                rgba(0, 229, 255, 0.1);

            border:
                1px solid rgba(0, 229, 255, 0.3);
        }

        .status.completed {

            color: #64ffb0;

            background:
                rgba(0, 255, 150, 0.1);

            border:
                1px solid rgba(0, 255, 150, 0.3);
        }

        .status.cancelled {

            color: #ff7777;

            background:
                rgba(255, 70, 70, 0.1);

            border:
                1px solid rgba(255, 70, 70, 0.3);
        }


        /* =====================================================
           DETAILS
           ===================================================== */

        .details-grid {

            display: grid;

            grid-template-columns:
                repeat(2, 1fr);

            gap: 15px;

            margin-bottom: 20px;
        }

        .detail-box {

            padding: 16px;

            border-radius: 12px;

            background:
                rgba(0, 0, 0, 0.15);

            border:
                1px solid rgba(255, 255, 255, 0.06);
        }

        .detail-label {

            font-size: 11px;

            text-transform: uppercase;

            letter-spacing: 1px;

            color: #71889a;

            margin-bottom: 6px;
        }

        .detail-value {

            font-size: 15px;

            color: #e8f4ff;

            word-break: break-word;
        }


        /* =====================================================
           LOCATION
           ===================================================== */

        .location-box {

            padding: 18px;

            border-radius: 14px;

            margin-top: 10px;

            margin-bottom: 20px;

            background:
                rgba(0, 229, 255, 0.035);

            border:
                1px solid rgba(0, 229, 255, 0.13);
        }

        .location-box h4 {

            color: #00e5ff;

            margin-bottom: 12px;

            font-size: 15px;
        }

        .location-row {

            display: flex;

            flex-wrap: wrap;

            gap: 8px 25px;

            margin-bottom: 7px;

            color: #c4d3df;

            font-size: 14px;
        }

        .location-row strong {

            color: #ffffff;
        }

        .meeting-link {

            display: inline-block;

            margin-top: 8px;

            color: #00e5ff;

            text-decoration: none;

            font-weight: bold;
        }

        .meeting-link:hover {
            text-decoration: underline;
        }


        /* =====================================================
           UPDATE FORM
           ===================================================== */

        .update-section {

            display: flex;

            justify-content: space-between;

            align-items: center;

            gap: 15px;

            padding-top: 18px;

            border-top:
                1px solid rgba(255, 255, 255, 0.08);
        }

        .update-section label {

            color: #9db0bf;

            font-size: 14px;
        }

        .status-form {

            display: flex;

            align-items: center;

            gap: 10px;
        }

        .status-select {

            padding: 9px 12px;

            border-radius: 8px;

            background: #0c1c2d;

            color: #ffffff;

            border:
                1px solid rgba(255, 255, 255, 0.15);

            outline: none;
        }

        .update-btn {

            padding: 9px 15px;

            border: none;

            border-radius: 8px;

            background: #00e5ff;

            color: #06121f;

            font-weight: bold;

            cursor: pointer;

            transition: 0.3s;
        }

        .update-btn:hover {

            background: #ffffff;

            transform: translateY(-1px);
        }


        /* =====================================================
           EMPTY STATE
           ===================================================== */

        .empty {

            text-align: center;

            padding: 60px 20px;

            border-radius: 18px;

            background:
                rgba(255, 255, 255, 0.04);

            border:
                1px solid rgba(255, 255, 255, 0.08);
        }

        .empty-icon {

            font-size: 50px;

            margin-bottom: 15px;
        }

        .empty h3 {

            margin-bottom: 10px;

            font-size: 22px;
        }

        .empty p {

            color: #8195a6;

            margin-bottom: 20px;
        }


        /* =====================================================
           BOTTOM BUTTON
           ===================================================== */

        .bottom-action {

            text-align: center;

            margin-top: 40px;
        }

        .bottom-action a {

            display: inline-block;

            padding: 12px 24px;

            border-radius: 10px;

            color: #ffffff;

            text-decoration: none;

            background:
                rgba(255, 255, 255, 0.07);

            border:
                1px solid rgba(255, 255, 255, 0.12);

            transition: 0.3s;
        }

        .bottom-action a:hover {

            background: rgba(0, 229, 255, 0.12);

            border-color: #00e5ff;
        }


        /* =====================================================
           RESPONSIVE
           ===================================================== */

        @media (max-width: 700px) {

            .navbar {
                padding: 15px 5%;
            }

            .container {
                width: 92%;

                margin: 35px auto;
            }

            .hero h1 {
                font-size: 32px;
            }

            .details-grid {
                grid-template-columns: 1fr;
            }

            .card-top {
                flex-direction: column;
            }

            .update-section {
                flex-direction: column;

                align-items: flex-start;
            }

            .status-form {
                width: 100%;
            }

            .status-select {
                flex: 1;
            }

        }

    </style>

</head>

<body>


<!-- =========================================================
     NAVBAR
     ========================================================= -->

<nav class="navbar">

    <div class="logo">
        Campus Skill Exchange
    </div>

    <a href="dashboard.php" class="dashboard-btn">
        ← Dashboard
    </a>

</nav>


<!-- =========================================================
     MAIN
     ========================================================= -->

<div class="container">


    <!-- HERO -->

    <div class="hero">

        <h1>Your Skill Sessions</h1>

        <p>
            Manage and track your accepted skill exchange sessions.
        </p>

    </div>


    <!-- ALERT -->

    <?php if (!empty($message)): ?>

        <div class="alert <?= htmlspecialchars($message_type) ?>">

            <?= htmlspecialchars($message) ?>

        </div>

    <?php endif; ?>


    <!-- SECTION HEADER -->

    <div class="section-header">

        <h2>
            Active &amp; Past Sessions
        </h2>

        <div class="session-count">

            <?= $sessions_result->num_rows ?>

            session(s) connected to your account

        </div>

    </div>


    <!-- =====================================================
         SESSION LIST
         ===================================================== -->

    <?php if ($sessions_result->num_rows > 0): ?>

        <?php while ($session = $sessions_result->fetch_assoc()): ?>


            <?php

            /* Status class */

            $status_class = strtolower(
                $session["session_status"] ?? ""
            );

            /* Determine other student */

            if ((int)$session["requester_id"] === $student_id) {

                $other_name = $session["receiver_name"];
                $other_email = $session["receiver_email"];

            } else {

                $other_name = $session["sender_name"];
                $other_email = $session["sender_email"];
            }

            ?>


            <!-- SESSION CARD -->

            <div class="session-card">


                <!-- CARD TOP -->

                <div class="card-top">

                    <div>

                        <div class="topic">

                            <?= htmlspecialchars(
                                $session["topic"] ?? "Skill Exchange Session"
                            ) ?>

                        </div>

                        <div class="request-id">

                            Request ID:
                            #<?= (int)$session["request_id"] ?>

                            &nbsp; | &nbsp;

                            Session ID:
                            #<?= (int)$session["session_id"] ?>

                        </div>

                    </div>


                    <div class="status <?= htmlspecialchars($status_class) ?>">

                        <?= htmlspecialchars(
                            $session["session_status"] ?? "Unknown"
                        ) ?>

                    </div>

                </div>


                <!-- =================================================
                     DETAILS
                     ================================================= -->

                <div class="details-grid">


                    <!-- OTHER STUDENT -->

                    <div class="detail-box">

                        <div class="detail-label">
                            Other Student
                        </div>

                        <div class="detail-value">

                            <?= htmlspecialchars(
                                $other_name
                            ) ?>

                        </div>

                    </div>


                    <!-- EMAIL -->

                    <div class="detail-box">

                        <div class="detail-label">
                            Email
                        </div>

                        <div class="detail-value">

                            <?= htmlspecialchars(
                                $other_email
                            ) ?>

                        </div>

                    </div>


                    <!-- REQUESTER -->

                    <div class="detail-box">

                        <div class="detail-label">
                            Requester
                        </div>

                        <div class="detail-value">

                            <?= htmlspecialchars(
                                $session["sender_name"]
                            ) ?>

                        </div>

                    </div>


                    <!-- RECEIVER -->

                    <div class="detail-box">

                        <div class="detail-label">
                            Receiver
                        </div>

                        <div class="detail-value">

                            <?= htmlspecialchars(
                                $session["receiver_name"]
                            ) ?>

                        </div>

                    </div>


                </div>


                <!-- =================================================
                     SESSION LOCATION
                     ================================================= -->

                <?php

                /*
                 * IMPORTANT:
                 *
                 * session_location actual structure shown by user:
                 *
                 * [0] Location ID
                 * [1] Session ID
                 * [2] Location Type
                 * [3] Room
                 * [4] Building
                 * [5] Meeting URL
                 * [6] Campus / Location
                 *
                 * Therefore we are NOT using meeting_details.
                 */

                $location = null;

                $location_stmt = $conn->prepare(
                    "SELECT *
                     FROM session_location
                     WHERE session_id = ?
                     LIMIT 1"
                );

                if ($location_stmt) {

                    $location_stmt->bind_param(
                        "i",
                        $session["session_id"]
                    );

                    $location_stmt->execute();

                    $location_result =
                        $location_stmt->get_result();

                    $location =
                        $location_result->fetch_array(
                            MYSQLI_NUM
                        );

                    $location_stmt->close();
                }


                /* Default values */

                $location_type = "";
                $room = "";
                $building = "";
                $meeting_url = "";
                $campus = "";


                if ($location) {

                    $location_type =
                        $location[2] ?? "";

                    $room =
                        $location[3] ?? "";

                    $building =
                        $location[4] ?? "";

                    $meeting_url =
                        $location[5] ?? "";

                    $campus =
                        $location[6] ?? "";
                }

                ?>


                <div class="location-box">

                    <h4>
                        📍 Session Location
                    </h4>


                    <?php if (!empty($location)): ?>


                        <?php if (!empty($location_type)): ?>

                            <div class="location-row">

                                <strong>
                                    Type:
                                </strong>

                                <span>
                                    <?= htmlspecialchars(
                                        $location_type
                                    ) ?>
                                </span>

                            </div>

                        <?php endif; ?>


                        <?php if (!empty($room)): ?>

                            <div class="location-row">

                                <strong>
                                    Room:
                                </strong>

                                <span>
                                    <?= htmlspecialchars(
                                        $room
                                    ) ?>
                                </span>

                            </div>

                        <?php endif; ?>


                        <?php if (!empty($building)): ?>

                            <div class="location-row">

                                <strong>
                                    Building:
                                </strong>

                                <span>
                                    <?= htmlspecialchars(
                                        $building
                                    ) ?>
                                </span>

                            </div>

                        <?php endif; ?>


                        <?php if (!empty($campus)): ?>

                            <div class="location-row">

                                <strong>
                                    Campus:
                                </strong>

                                <span>
                                    <?= htmlspecialchars(
                                        $campus
                                    ) ?>
                                </span>

                            </div>

                        <?php endif; ?>


                        <?php if (!empty($meeting_url)): ?>

                            <a
                                href="<?= htmlspecialchars(
                                    $meeting_url
                                ) ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="meeting-link"
                            >
                                🔗 Join Online Meeting
                            </a>

                        <?php endif; ?>


                    <?php else: ?>

                        <div class="location-row">

                            <span>
                                No location information available.
                            </span>

                        </div>

                    <?php endif; ?>


                </div>


                <!-- =================================================
                     UPDATE STATUS
                     ================================================= -->

                <div class="update-section">

                    <label>
                        Update Session Status
                    </label>


                    <form
                        method="POST"
                        class="status-form"
                    >

                        <input
                            type="hidden"
                            name="session_id"
                            value="<?= (int)$session["session_id"] ?>"
                        >


                        <select
                            name="session_status"
                            class="status-select"
                            required
                        >

                            <option
                                value="Scheduled"
                                <?= (
                                    $session["session_status"]
                                    === "Scheduled"
                                ) ? "selected" : "" ?>
                            >
                                Scheduled
                            </option>

                            <option
                                value="Completed"
                                <?= (
                                    $session["session_status"]
                                    === "Completed"
                                ) ? "selected" : "" ?>
                            >
                                Completed
                            </option>

                            <option
                                value="Cancelled"
                                <?= (
                                    $session["session_status"]
                                    === "Cancelled"
                                ) ? "selected" : "" ?>
                            >
                                Cancelled
                            </option>

                        </select>


                        <button
                            type="submit"
                            class="update-btn"
                        >
                            Update
                        </button>

                    </form>

                </div>


            </div>


        <?php endwhile; ?>


    <?php else: ?>


        <!-- =====================================================
             EMPTY STATE
             ===================================================== -->

        <div class="empty">

            <div class="empty-icon">
                📅
            </div>

            <h3>
                No Sessions Yet
            </h3>

            <p>
                You don't have any accepted skill exchange
                sessions yet.
            </p>

            <a
                href="requests.php"
                class="dashboard-btn"
            >
                View Requests
            </a>

        </div>


    <?php endif; ?>


    <!-- =====================================================
         BOTTOM ACTION
         ===================================================== -->

    <div class="bottom-action">

        <a href="dashboard.php">
            ← Back to Dashboard
        </a>

    </div>


</div>


</body>

</html>

<?php

$stmt->close();

?>