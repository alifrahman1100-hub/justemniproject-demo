<?php

session_start();
include "db.php";

/* Check login */
if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

$student_id = (int) $_SESSION["student_id"];


/* =========================================================
   MARK ALL NOTIFICATIONS AS READ
   ========================================================= */

$mark_read = $conn->prepare(
    "UPDATE notification
     SET is_read = 1
     WHERE student_id = ?"
);

$mark_read->bind_param("i", $student_id);
$mark_read->execute();
$mark_read->close();


/* =========================================================
   GET NOTIFICATIONS
   ========================================================= */

$stmt = $conn->prepare(
    "SELECT
        notification_id,
        notification_type,
        title,
        notification_text,
        related_request_id,
        related_session_id,
        is_read,
        created_at
     FROM notification
     WHERE student_id = ?
     ORDER BY notification_id DESC"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();

$result = $stmt->get_result();


/* =========================================================
   UNREAD COUNT
   ========================================================= */

$unread_stmt = $conn->prepare(
    "SELECT COUNT(*) AS unread_count
     FROM notification
     WHERE student_id = ?
     AND is_read = 0"
);

$unread_stmt->bind_param("i", $student_id);
$unread_stmt->execute();

$unread_result = $unread_stmt->get_result();
$unread_row = $unread_result->fetch_assoc();

$unread_count = (int) ($unread_row["unread_count"] ?? 0);

$unread_stmt->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Notifications - Campus Skill Exchange</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            min-height: 100vh;

            background:
                radial-gradient(circle at top left, #1e293b, transparent 40%),
                radial-gradient(circle at bottom right, #172554, transparent 40%),
                #020617;

            color: #e5e7eb;

            padding: 40px 20px;
        }

        .container {
            max-width: 1000px;
            margin: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;

            margin-bottom: 30px;
        }

        .header-left h1 {
            font-size: 32px;
            margin-bottom: 8px;
        }

        .header-left p {
            color: #94a3b8;
            font-size: 15px;
        }

        .back-btn {
            text-decoration: none;
            color: #e2e8f0;

            padding: 11px 18px;

            border: 1px solid rgba(255,255,255,0.1);

            background: rgba(255,255,255,0.05);

            border-radius: 10px;

            transition: 0.3s;
        }

        .back-btn:hover {
            background: rgba(255,255,255,0.1);
            transform: translateY(-2px);
        }


        /* =====================================================
           STATS
           ===================================================== */

        .stats {
            display: grid;

            grid-template-columns:
                repeat(2, 1fr);

            gap: 18px;

            margin-bottom: 25px;
        }

        .stat-card {
            background: rgba(15, 23, 42, 0.65);

            border: 1px solid rgba(255,255,255,0.08);

            border-radius: 16px;

            padding: 22px;

            backdrop-filter: blur(15px);

            box-shadow:
                0 10px 35px rgba(0,0,0,0.25);
        }

        .stat-card h3 {
            font-size: 14px;

            color: #94a3b8;

            margin-bottom: 8px;

            text-transform: uppercase;

            letter-spacing: 0.5px;
        }

        .stat-number {
            font-size: 30px;

            font-weight: bold;

            color: #f8fafc;
        }


        /* =====================================================
           NOTIFICATION LIST
           ===================================================== */

        .notification-list {
            display: flex;

            flex-direction: column;

            gap: 15px;
        }

        .notification-card {

            display: flex;

            align-items: flex-start;

            gap: 16px;

            padding: 20px;

            background: rgba(15, 23, 42, 0.7);

            border: 1px solid rgba(255,255,255,0.08);

            border-radius: 16px;

            backdrop-filter: blur(15px);

            transition: 0.3s;
        }

        .notification-card:hover {

            transform: translateY(-3px);

            border-color: rgba(255,255,255,0.16);

            background: rgba(30, 41, 59, 0.75);
        }


        /* =====================================================
           ICON
           ===================================================== */

        .notification-icon {

            min-width: 48px;

            width: 48px;

            height: 48px;

            border-radius: 14px;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 22px;

            background: rgba(59,130,246,0.12);

            border: 1px solid rgba(59,130,246,0.2);
        }


        .notification-content {

            flex: 1;
        }

        .notification-title {

            font-size: 17px;

            font-weight: 600;

            color: #f8fafc;

            margin-bottom: 7px;
        }

        .notification-text {

            font-size: 14px;

            line-height: 1.6;

            color: #cbd5e1;

            margin-bottom: 10px;
        }

        .notification-time {

            font-size: 12px;

            color: #64748b;
        }


        /* =====================================================
           EMPTY STATE
           ===================================================== */

        .empty {

            text-align: center;

            padding: 70px 20px;

            background: rgba(15, 23, 42, 0.65);

            border: 1px solid rgba(255,255,255,0.08);

            border-radius: 18px;
        }

        .empty-icon {

            font-size: 50px;

            margin-bottom: 18px;
        }

        .empty h2 {

            font-size: 22px;

            margin-bottom: 8px;
        }

        .empty p {

            color: #94a3b8;

            font-size: 14px;
        }


        /* =====================================================
           RESPONSIVE
           ===================================================== */

        @media (max-width: 700px) {

            body {
                padding: 25px 15px;
            }

            .header {

                flex-direction: column;

                align-items: flex-start;

                gap: 18px;
            }

            .stats {

                grid-template-columns: 1fr;
            }

            .notification-card {

                padding: 16px;
            }

        }

    </style>

</head>


<body>

<div class="container">


    <!-- =====================================================
         HEADER
         ===================================================== -->

    <div class="header">

        <div class="header-left">

            <h1>🔔 Notifications</h1>

            <p>
                Stay updated with your Campus Skill Exchange activities.
            </p>

        </div>


        <a href="dashboard.php" class="back-btn">
            ← Back to Dashboard
        </a>

    </div>


    <!-- =====================================================
         STATS
         ===================================================== -->

    <div class="stats">

        <div class="stat-card">

            <h3>Total Notifications</h3>

            <div class="stat-number">
                <?php echo $result->num_rows; ?>
            </div>

        </div>


        <div class="stat-card">

            <h3>Unread Notifications</h3>

            <div class="stat-number">
                <?php echo $unread_count; ?>
            </div>

        </div>

    </div>


    <!-- =====================================================
         NOTIFICATION LIST
         ===================================================== -->

    <?php if ($result->num_rows > 0): ?>

        <div class="notification-list">

            <?php while ($row = $result->fetch_assoc()): ?>

                <?php

                $type = strtolower(
                    trim($row["notification_type"] ?? "")
                );

                $title = $row["title"] ?? "";

                $notification_text =
                    $row["notification_text"] ?? "";

                $is_read = (int) ($row["is_read"] ?? 0);

                $created_at =
                    $row["created_at"] ?? "";



                /* Notification icon */

                if ($type === "request") {

                    $icon = "🤝";

                } elseif ($type === "message") {

                    $icon = "💬";

                } elseif ($type === "session") {

                    $icon = "📅";

                } elseif ($type === "review") {

                    $icon = "⭐";

                } elseif ($type === "system") {

                    $icon = "⚙️";

                } else {

                    $icon = "🔔";

                }

                ?>

                <div class="notification-card">

                    <div class="notification-icon">
                        <?php echo $icon; ?>
                    </div>


                    <div class="notification-content">

                        <div class="notification-title">

                            <?php
                            echo htmlspecialchars(
                                $title,
                                ENT_QUOTES,
                                "UTF-8"
                            );
                            ?>

                        </div>


                        <div class="notification-text">

                            <?php
                            echo htmlspecialchars(
                                $notification_text,
                                ENT_QUOTES,
                                "UTF-8"
                            );
                            ?>

                        </div>


                        <div class="notification-time">

                            <?php

                            if (!empty($created_at)) {

                                echo htmlspecialchars(
                                    date(
                                        "d M Y, h:i A",
                                        strtotime($created_at)
                                    ),
                                    ENT_QUOTES,
                                    "UTF-8"
                                );

                            }

                            ?>

                        </div>

                    </div>

                </div>

            <?php endwhile; ?>

        </div>


    <?php else: ?>


        <!-- =================================================
             EMPTY STATE
             ================================================= -->

        <div class="empty">

            <div class="empty-icon">
                🔔
            </div>

            <h2>No Notifications</h2>

            <p>
                You don't have any notifications yet.
            </p>

        </div>


    <?php endif; ?>


</div>

</body>

</html>

<?php

$stmt->close();
$conn->close();

?>