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

$student_id = (int) $_SESSION["student_id"];
$message = "";


/* =========================
   SEND MESSAGE
   ========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $receiver_id = (int) ($_POST["receiver_id"] ?? 0);
    $message_text = trim($_POST["message_text"] ?? "");

    if ($receiver_id <= 0) {

        $message = "Please select a student.";

    } elseif ($receiver_id === $student_id) {

        $message = "You cannot send a message to yourself.";

    } elseif ($message_text === "") {

        $message = "Please write a message.";

    } else {

        /* Check receiver exists */

        $check = $conn->prepare(
            "SELECT student_id
             FROM student
             WHERE student_id = ?"
        );

        $check->bind_param("i", $receiver_id);
        $check->execute();

        $check_result = $check->get_result();

        if ($check_result->num_rows !== 1) {

            $message = "Student not found.";

        } else {

            /* Insert message */

            $stmt = $conn->prepare(
                "INSERT INTO direct_msg
                (sender_id, receiver_id, message_text)
                VALUES (?, ?, ?)"
            );

            $stmt->bind_param(
                "iis",
                $student_id,
                $receiver_id,
                $message_text
            );

            if ($stmt->execute()) {

                $message = "Message sent successfully!";

            } else {

                $message = "Error sending message.";
            }

            $stmt->close();
        }

        $check->close();
    }
}


/* =========================
   GET STUDENTS
   ========================= */

$stmt_students = $conn->prepare(
    "SELECT
        s.student_id,
        s.full_name,
        s.email,
        d.department_name
     FROM student s
     LEFT JOIN department_directory d
        ON s.department_id = d.department_id
     WHERE s.student_id != ?
     ORDER BY s.full_name"
);

$stmt_students->bind_param("i", $student_id);
$stmt_students->execute();

$students_result = $stmt_students->get_result();


/* =========================
   RECEIVED MESSAGES
   ========================= */

$stmt_received = $conn->prepare(
    "SELECT
        m.message_id,
        m.message_text,
        m.sent_at,
        s.full_name AS sender_name,
        s.email AS sender_email
     FROM direct_msg m
     INNER JOIN student s
        ON m.sender_id = s.student_id
     WHERE m.receiver_id = ?
     ORDER BY m.sent_at DESC"
);

$stmt_received->bind_param("i", $student_id);
$stmt_received->execute();

$received_result = $stmt_received->get_result();


/* =========================
   SENT MESSAGES
   ========================= */

$stmt_sent = $conn->prepare(
    "SELECT
        m.message_id,
        m.message_text,
        m.sent_at,
        s.full_name AS receiver_name,
        s.email AS receiver_email
     FROM direct_msg m
     INNER JOIN student s
        ON m.receiver_id = s.student_id
     WHERE m.sender_id = ?
     ORDER BY m.sent_at DESC"
);

$stmt_sent->bind_param("i", $student_id);
$stmt_sent->execute();

$sent_result = $stmt_sent->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
    Messages | Campus Skill Exchange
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

    min-height: 100vh;

    color: #f4f7ff;

    background:

        radial-gradient(
            circle at 12% 12%,
            rgba(0,229,255,0.14),
            transparent 30%
        ),

        radial-gradient(
            circle at 88% 18%,
            rgba(139,92,246,0.16),
            transparent 32%
        ),

        radial-gradient(
            circle at 50% 100%,
            rgba(0,255,170,0.06),
            transparent 35%
        ),

        #060812;

    overflow-x: hidden;
}


/* =========================
   AMBIENT GLOW
   ========================= */

body::before {

    content: "";

    position: fixed;

    width: 450px;
    height: 450px;

    left: -230px;
    bottom: -210px;

    border-radius: 50%;

    background:
        rgba(0,229,255,0.08);

    filter: blur(100px);

    pointer-events: none;
}

body::after {

    content: "";

    position: fixed;

    width: 420px;
    height: 420px;

    right: -210px;
    top: -180px;

    border-radius: 50%;

    background:
        rgba(139,92,246,0.09);

    filter: blur(100px);

    pointer-events: none;
}


/* =========================
   NAVBAR
   ========================= */

.navbar {

    height: 76px;

    padding: 0 6%;

    display: flex;

    align-items: center;

    justify-content: space-between;

    position: sticky;

    top: 0;

    z-index: 100;

    background:
        rgba(6,8,18,0.75);

    backdrop-filter: blur(20px);

    border-bottom:
        1px solid rgba(255,255,255,0.08);
}

.logo {

    display: flex;

    align-items: center;

    gap: 12px;

    font-size: 17px;

    font-weight: 800;
}

.logo-icon {

    width: 40px;
    height: 40px;

    display: flex;

    align-items: center;
    justify-content: center;

    border-radius: 13px;

    color: #041116;

    font-size: 19px;

    background:
        linear-gradient(
            135deg,
            #00e5ff,
            #8b5cf6
        );

    box-shadow:
        0 0 25px rgba(0,229,255,0.2);
}

.back-link {

    color: #b8c1da;

    text-decoration: none;

    padding: 10px 16px;

    border-radius: 12px;

    font-size: 13px;

    border:
        1px solid rgba(255,255,255,0.09);

    background:
        rgba(255,255,255,0.035);

    transition: 0.25s;
}

.back-link:hover {

    color: white;

    border-color:
        rgba(0,229,255,0.35);

    transform: translateY(-2px);
}


/* =========================
   MAIN
   ========================= */

.container {

    position: relative;

    z-index: 1;

    width: min(1180px, 90%);

    margin: auto;

    padding: 60px 0 80px;
}


/* =========================
   HERO
   ========================= */

.hero {

    margin-bottom: 40px;
}

.eyebrow {

    display: inline-flex;

    align-items: center;

    gap: 8px;

    padding: 8px 13px;

    border-radius: 30px;

    color: #6beaff;

    background:
        rgba(0,229,255,0.07);

    border:
        1px solid rgba(0,229,255,0.18);

    font-size: 11px;

    font-weight: 800;

    letter-spacing: 1.1px;

    text-transform: uppercase;

    margin-bottom: 17px;
}

.eyebrow-dot {

    width: 7px;
    height: 7px;

    border-radius: 50%;

    background: #00e5ff;

    box-shadow:
        0 0 12px #00e5ff;
}

.hero h1 {

    font-size:
        clamp(40px, 6vw, 68px);

    line-height: 1.03;

    letter-spacing: -2.5px;

    margin-bottom: 17px;

    background:
        linear-gradient(
            90deg,
            #ffffff,
            #aeb9d6,
            #66eaff
        );

    -webkit-background-clip: text;

    -webkit-text-fill-color: transparent;
}

.hero p {

    max-width: 650px;

    color: #8993ad;

    font-size: 15px;

    line-height: 1.7;
}


/* =========================
   ALERT
   ========================= */

.alert {

    margin-bottom: 28px;

    padding: 15px 18px;

    border-radius: 15px;

    color: #70f5bb;

    background:
        rgba(0,255,170,0.07);

    border:
        1px solid rgba(0,255,170,0.18);

    font-size: 13px;

    font-weight: 650;
}


/* =========================
   SEND PANEL
   ========================= */

.compose {

    padding: 27px;

    margin-bottom: 55px;

    border-radius: 24px;

    background:
        linear-gradient(
            145deg,
            rgba(255,255,255,0.065),
            rgba(255,255,255,0.022)
        );

    border:
        1px solid rgba(255,255,255,0.09);

    backdrop-filter: blur(20px);

    box-shadow:
        0 20px 55px rgba(0,0,0,0.25);
}

.compose-header {

    display: flex;

    align-items: center;

    gap: 14px;

    margin-bottom: 22px;
}

.compose-icon {

    width: 45px;
    height: 45px;

    display: flex;

    align-items: center;
    justify-content: center;

    border-radius: 14px;

    font-size: 20px;

    background:
        linear-gradient(
            135deg,
            rgba(0,229,255,0.14),
            rgba(139,92,246,0.14)
        );

    border:
        1px solid rgba(0,229,255,0.14);
}

.compose-title {

    font-size: 19px;

    font-weight: 800;
}

.compose-subtitle {

    color: #68728d;

    font-size: 11px;

    margin-top: 3px;
}


/* =========================
   FORM
   ========================= */

.form-grid {

    display: grid;

    grid-template-columns: 1fr 1.7fr auto;

    gap: 12px;

    align-items: end;
}

.field {

    display: flex;

    flex-direction: column;

    gap: 8px;
}

.field label {

    color: #727c97;

    font-size: 10px;

    text-transform: uppercase;

    letter-spacing: 0.8px;

    font-weight: 750;
}

select,
textarea {

    width: 100%;

    outline: none;

    color: #dfe5f5;

    background:
        rgba(7,11,24,0.9);

    border:
        1px solid rgba(255,255,255,0.1);

    border-radius: 13px;

    font-family: inherit;

    transition: 0.25s;
}

select {

    height: 48px;

    padding: 0 13px;

    font-size: 12px;

    cursor: pointer;
}

textarea {

    min-height: 48px;

    max-height: 130px;

    resize: vertical;

    padding: 14px;

    font-size: 13px;

    line-height: 1.5;
}

select:focus,
textarea:focus {

    border-color:
        rgba(0,229,255,0.4);

    box-shadow:
        0 0 0 3px rgba(0,229,255,0.06);
}

textarea::placeholder {

    color: #4f5870;
}

.send-btn {

    height: 48px;

    padding: 0 21px;

    border: none;

    border-radius: 13px;

    cursor: pointer;

    color: #041116;

    background:
        linear-gradient(
            135deg,
            #00e5ff,
            #69edff
        );

    font-size: 12px;

    font-weight: 850;

    white-space: nowrap;

    transition: 0.25s;
}

.send-btn:hover {

    transform: translateY(-3px);

    box-shadow:
        0 12px 28px rgba(0,229,255,0.18);
}


/* =========================
   SECTION HEADER
   ========================= */

.section-header {

    display: flex;

    align-items: flex-end;

    justify-content: space-between;

    gap: 15px;

    margin-bottom: 19px;
}

.section-title {

    font-size: 23px;

    font-weight: 800;

    letter-spacing: -0.5px;
}

.section-description {

    color: #68728c;

    font-size: 12px;
}


/* =========================
   MESSAGE GRID
   ========================= */

.message-grid {

    display: grid;

    grid-template-columns:
        repeat(auto-fit, minmax(300px, 1fr));

    gap: 17px;

    margin-bottom: 55px;
}


/* =========================
   MESSAGE CARD
   ========================= */

.message-card {

    position: relative;

    padding: 22px;

    border-radius: 21px;

    overflow: hidden;

    background:
        linear-gradient(
            145deg,
            rgba(255,255,255,0.06),
            rgba(255,255,255,0.022)
        );

    border:
        1px solid rgba(255,255,255,0.08);

    backdrop-filter: blur(18px);

    box-shadow:
        0 16px 42px rgba(0,0,0,0.22);

    transition: 0.3s;
}

.message-card::before {

    content: "";

    position: absolute;

    width: 120px;
    height: 120px;

    right: -65px;
    top: -65px;

    border-radius: 50%;

    background:
        rgba(0,229,255,0.07);

    filter: blur(25px);
}

.message-card:hover {

    transform: translateY(-5px);

    border-color:
        rgba(0,229,255,0.22);

    box-shadow:
        0 22px 52px rgba(0,0,0,0.32);
}


/* =========================
   PERSON
   ========================= */

.person {

    display: flex;

    align-items: center;

    gap: 13px;

    margin-bottom: 17px;
}

.avatar {

    width: 46px;
    height: 46px;

    min-width: 46px;

    display: flex;

    align-items: center;
    justify-content: center;

    border-radius: 14px;

    color: white;

    font-size: 16px;

    font-weight: 850;

    background:
        linear-gradient(
            135deg,
            rgba(0,229,255,0.85),
            rgba(139,92,246,0.85)
        );

    box-shadow:
        0 0 20px rgba(0,229,255,0.1);
}

.person-name {

    font-size: 15px;

    font-weight: 800;

    margin-bottom: 3px;
}

.person-email {

    color: #626c87;

    font-size: 11px;

    word-break: break-word;
}


/* =========================
   MESSAGE BODY
   ========================= */

.message-body {

    padding: 15px;

    border-radius: 14px;

    background:
        rgba(255,255,255,0.025);

    border:
        1px solid rgba(255,255,255,0.05);

    color: #c9d0e2;

    font-size: 13px;

    line-height: 1.65;

    white-space: normal;

    overflow-wrap: anywhere;

    margin-bottom: 13px;
}

.message-time {

    display: flex;

    align-items: center;

    gap: 6px;

    color: #555f78;

    font-size: 10px;
}

.message-time span {

    color: #00e5ff;

    font-size: 12px;
}


/* =========================
   RECEIVED / SENT LABEL
   ========================= */

.direction {

    display: inline-flex;

    align-items: center;

    gap: 6px;

    padding: 6px 9px;

    border-radius: 20px;

    margin-bottom: 12px;

    font-size: 9px;

    font-weight: 850;

    letter-spacing: 0.7px;

    text-transform: uppercase;
}

.received-label {

    color: #66eaff;

    background:
        rgba(0,229,255,0.07);

    border:
        1px solid rgba(0,229,255,0.14);
}

.sent-label {

    color: #c0a2ff;

    background:
        rgba(139,92,246,0.08);

    border:
        1px solid rgba(139,92,246,0.15);
}


/* =========================
   EMPTY
   ========================= */

.empty {

    padding: 55px 25px;

    text-align: center;

    border-radius: 21px;

    background:
        rgba(255,255,255,0.023);

    border:
        1px dashed rgba(255,255,255,0.1);

    margin-bottom: 55px;
}

.empty-icon {

    font-size: 38px;

    margin-bottom: 14px;

    opacity: 0.75;
}

.empty h3 {

    font-size: 17px;

    margin-bottom: 7px;
}

.empty p {

    color: #68728d;

    font-size: 12px;

    line-height: 1.6;
}


/* =========================
   BOTTOM
   ========================= */

.bottom {

    text-align: center;

    margin-top: 15px;
}

.dashboard-btn {

    display: inline-flex;

    align-items: center;

    gap: 9px;

    padding: 14px 23px;

    color: white;

    text-decoration: none;

    border-radius: 14px;

    background:
        linear-gradient(
            135deg,
            rgba(0,229,255,0.14),
            rgba(139,92,246,0.14)
        );

    border:
        1px solid rgba(0,229,255,0.2);

    font-size: 13px;

    font-weight: 750;

    transition: 0.25s;
}

.dashboard-btn:hover {

    transform: translateY(-3px);

    border-color:
        rgba(0,229,255,0.42);

    box-shadow:
        0 12px 30px rgba(0,229,255,0.08);
}


/* =========================
   MOBILE
   ========================= */

@media (max-width: 850px) {

    .form-grid {

        grid-template-columns: 1fr;
    }

    .send-btn {

        width: 100%;
    }
}

@media (max-width: 650px) {

    .navbar {

        height: 70px;

        padding: 0 5%;
    }

    .logo {

        font-size: 14px;
    }

    .logo-icon {

        width: 35px;
        height: 35px;
    }

    .back-link {

        padding: 8px 11px;

        font-size: 11px;
    }

    .container {

        width: 92%;

        padding-top: 42px;
    }

    .hero h1 {

        letter-spacing: -1.5px;
    }

    .section-header {

        align-items: flex-start;

        flex-direction: column;

        gap: 5px;
    }

    .message-grid {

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
            ◌
        </div>

        <span>
            Campus Skill Exchange
        </span>

    </div>

    <a
        href="dashboard.php"
        class="back-link"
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

        <span class="eyebrow-dot"></span>

        Student Communication

    </div>

    <h1>
        Your Message<br>
        Space
    </h1>

    <p>
        Connect directly with fellow students, discuss skill exchanges,
        and keep your conversations organized in one place.
    </p>

</section>


<!-- =========================
     ALERT
     ========================= -->

<?php if ($message !== ""): ?>

    <div class="alert">

        ✓
        <?php echo htmlspecialchars($message); ?>

    </div>

<?php endif; ?>


<!-- =========================
     COMPOSE
     ========================= -->

<section class="compose">

    <div class="compose-header">

        <div class="compose-icon">
            ✉
        </div>

        <div>

            <div class="compose-title">
                Send a Message
            </div>

            <div class="compose-subtitle">
                Start a conversation with another student
            </div>

        </div>

    </div>


    <form
        method="POST"
        class="form-grid"
    >


        <div class="field">

            <label>
                Select Student
            </label>

            <select
                name="receiver_id"
                required
            >

                <option value="">
                    Choose a student
                </option>


                <?php while (
                    $student =
                    $students_result->fetch_assoc()
                ): ?>

                    <option
                        value="<?php
                            echo (int) $student["student_id"];
                        ?>"
                    >

                        <?php
                        echo htmlspecialchars(
                            $student["full_name"]
                        );
                        ?>

                        —

                        <?php
                        echo htmlspecialchars(
                            $student["email"]
                        );
                        ?>

                    </option>

                <?php endwhile; ?>

            </select>

        </div>


        <div class="field">

            <label>
                Message
            </label>

            <textarea
                name="message_text"
                placeholder="Write your message..."
                required
            ></textarea>

        </div>


        <button
            type="submit"
            class="send-btn"
        >
            Send Message →
        </button>


    </form>

</section>


<!-- =========================
     RECEIVED
     ========================= -->

<section>

    <div class="section-header">

        <div class="section-title">
            Received Messages
        </div>

        <div class="section-description">

            <?php
            echo $received_result->num_rows;
            ?>

            message(s)

        </div>

    </div>


    <?php if ($received_result->num_rows === 0): ?>


        <div class="empty">

            <div class="empty-icon">
                📭
            </div>

            <h3>
                No received messages
            </h3>

            <p>
                Messages from other students will appear here.
            </p>

        </div>


    <?php else: ?>


        <div class="message-grid">


        <?php while (
            $msg =
            $received_result->fetch_assoc()
        ): ?>

            <?php

            $initial = strtoupper(
                substr(
                    $msg["sender_name"],
                    0,
                    1
                )
            );

            ?>


            <article class="message-card">


                <div class="direction received-label">
                    ↓ Received
                </div>


                <div class="person">

                    <div class="avatar">

                        <?php
                        echo htmlspecialchars(
                            $initial
                        );
                        ?>

                    </div>


                    <div>

                        <div class="person-name">

                            <?php
                            echo htmlspecialchars(
                                $msg["sender_name"]
                            );
                            ?>

                        </div>

                        <div class="person-email">

                            <?php
                            echo htmlspecialchars(
                                $msg["sender_email"]
                            );
                            ?>

                        </div>

                    </div>

                </div>


                <div class="message-body">

                    <?php
                    echo nl2br(
                        htmlspecialchars(
                            $msg["message_text"]
                        )
                    );
                    ?>

                </div>


                <div class="message-time">

                    <span>◷</span>

                    <?php
                    echo htmlspecialchars(
                        $msg["sent_at"]
                    );
                    ?>

                </div>


            </article>


        <?php endwhile; ?>


        </div>


    <?php endif; ?>

</section>


<!-- =========================
     SENT
     ========================= -->

<section>

    <div class="section-header">

        <div class="section-title">
            Sent Messages
        </div>

        <div class="section-description">

            <?php
            echo $sent_result->num_rows;
            ?>

            message(s)

        </div>

    </div>


    <?php if ($sent_result->num_rows === 0): ?>


        <div class="empty">

            <div class="empty-icon">
                📤
            </div>

            <h3>
                No sent messages
            </h3>

            <p>
                Messages you send to other students will appear here.
            </p>

        </div>


    <?php else: ?>


        <div class="message-grid">


        <?php while (
            $msg =
            $sent_result->fetch_assoc()
        ): ?>

            <?php

            $initial = strtoupper(
                substr(
                    $msg["receiver_name"],
                    0,
                    1
                )
            );

            ?>


            <article class="message-card">


                <div class="direction sent-label">
                    ↑ Sent
                </div>


                <div class="person">

                    <div class="avatar">

                        <?php
                        echo htmlspecialchars(
                            $initial
                        );
                        ?>

                    </div>


                    <div>

                        <div class="person-name">

                            <?php
                            echo htmlspecialchars(
                                $msg["receiver_name"]
                            );
                            ?>

                        </div>

                        <div class="person-email">

                            <?php
                            echo htmlspecialchars(
                                $msg["receiver_email"]
                            );
                            ?>

                        </div>

                    </div>

                </div>


                <div class="message-body">

                    <?php
                    echo nl2br(
                        htmlspecialchars(
                            $msg["message_text"]
                        )
                    );
                    ?>

                </div>


                <div class="message-time">

                    <span>◷</span>

                    <?php
                    echo htmlspecialchars(
                        $msg["sent_at"]
                    );
                    ?>

                </div>


            </article>


        <?php endwhile; ?>


        </div>


    <?php endif; ?>

</section>


<!-- =========================
     BOTTOM
     ========================= -->

<div class="bottom">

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

