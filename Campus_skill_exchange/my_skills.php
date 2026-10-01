<?php

session_start();
include "db.php";

/* Check login */
if (!isset($_SESSION["student_id"])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION["student_id"];
$message = "";
$message_type = "";


/* Add Skill */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $skill_id = (int) ($_POST["skill_id"] ?? 0);
    $level_id = (int) ($_POST["level_id"] ?? 0);
    $skill_type = $_POST["skill_type"] ?? "";

    if ($skill_id <= 0 || $level_id <= 0) {

        $message = "Please select skill and skill level.";
        $message_type = "error";

    } elseif (!in_array($skill_type, ["Teach", "Learn"])) {

        $message = "Invalid skill type.";
        $message_type = "error";

    } else {

        /*
         * Student_Skill does NOT have skill_type.
         * It has:
         * is_teachable
         * is_learnable
         */

        $is_teachable = ($skill_type === "Teach") ? 1 : 0;
        $is_learnable = ($skill_type === "Learn") ? 1 : 0;


        /* Check duplicate */

        $check = $conn->prepare(
            "SELECT student_skill_id
             FROM Student_Skill
             WHERE student_id = ?
             AND skill_id = ?
             AND level_id = ?
             AND is_teachable = ?
             AND is_learnable = ?"
        );

        $check->bind_param(
            "iiiii",
            $student_id,
            $skill_id,
            $level_id,
            $is_teachable,
            $is_learnable
        );

        $check->execute();

        $result = $check->get_result();


        if ($result->num_rows > 0) {

            $message = "This skill is already added.";
            $message_type = "error";

        } else {

            /* Insert skill */

            $stmt = $conn->prepare(
                "INSERT INTO Student_Skill
                (
                    student_id,
                    skill_id,
                    level_id,
                    is_teachable,
                    is_learnable
                )
                VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "iiiii",
                $student_id,
                $skill_id,
                $level_id,
                $is_teachable,
                $is_learnable
            );


            if ($stmt->execute()) {

                $message = "Skill added successfully!";
                $message_type = "success";

            } else {

                $message = "Error: " . $stmt->error;
                $message_type = "error";

            }

            $stmt->close();
        }

        $check->close();
    }
}


/* Load Skills */

$skills = [];

$result = $conn->query(
    "SELECT skill_id, skill_name
     FROM Skill
     ORDER BY skill_name"
);

if ($result) {

    while ($row = $result->fetch_assoc()) {

        $skills[] = $row;

    }
}


/* Load Levels */

$levels = [];

$result = $conn->query(
    "SELECT level_id, level_name
     FROM Skill_Level
     ORDER BY level_id"
);

if ($result) {

    while ($row = $result->fetch_assoc()) {

        $levels[] = $row;

    }
}


/* Load My Skills */

$my_skills = [];

$stmt = $conn->prepare(
    "SELECT
        ss.student_skill_id,
        s.skill_name,
        sl.level_name,
        ss.is_teachable,
        ss.is_learnable
     FROM Student_Skill ss

     INNER JOIN Skill s
        ON ss.skill_id = s.skill_id

     INNER JOIN Skill_Level sl
        ON ss.level_id = sl.level_id

     WHERE ss.student_id = ?

     ORDER BY s.skill_name"
);

$stmt->bind_param(
    "i",
    $student_id
);

$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {

    $my_skills[] = $row;

}

$stmt->close();

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>My Skills | Campus Skill Exchange</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            min-height: 100vh;
            font-family:
                Inter,
                "Segoe UI",
                Arial,
                sans-serif;

            color: #f5f7ff;

            background:
                radial-gradient(
                    circle at 10% 10%,
                    rgba(0, 229, 255, 0.12),
                    transparent 32%
                ),
                radial-gradient(
                    circle at 90% 20%,
                    rgba(145, 70, 255, 0.14),
                    transparent 30%
                ),
                radial-gradient(
                    circle at 50% 100%,
                    rgba(0, 255, 170, 0.07),
                    transparent 35%
                ),
                #060812;

            overflow-x: hidden;
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;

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

            background-size: 50px 50px;

            pointer-events: none;
            z-index: -1;
        }


        /* NAVBAR */

        .navbar {
            position: sticky;
            top: 0;
            z-index: 100;

            height: 74px;

            display: flex;
            align-items: center;
            justify-content: space-between;

            padding: 0 6%;

            background: rgba(6, 8, 18, 0.72);

            border-bottom:
                1px solid rgba(255,255,255,0.08);

            backdrop-filter: blur(18px);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;

            text-decoration: none;
            color: white;

            font-size: 19px;
            font-weight: 800;
            letter-spacing: 0.5px;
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
                    #00e5ff,
                    #8d4dff
                );

            color: #050711;

            font-weight: 900;

            box-shadow:
                0 0 25px rgba(0,229,255,0.25);
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .nav-user {
            color: #aeb7d0;
            font-size: 14px;
        }

        .nav-link {
            text-decoration: none;
            color: #dce2f5;

            padding: 10px 16px;

            border-radius: 11px;

            background:
                rgba(255,255,255,0.04);

            border:
                1px solid rgba(255,255,255,0.08);

            transition: 0.25s ease;
        }

        .nav-link:hover {
            color: white;

            border-color:
                rgba(0,229,255,0.4);

            background:
                rgba(0,229,255,0.08);

            transform: translateY(-2px);
        }


        /* MAIN */

        .container {
            width: min(1180px, 92%);
            margin: auto;
            padding: 70px 0 90px;
        }


        /* HERO */

        .hero {
            margin-bottom: 42px;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;

            padding: 8px 13px;

            border-radius: 999px;

            background:
                rgba(0,229,255,0.07);

            border:
                1px solid rgba(0,229,255,0.18);

            color: #66eaff;

            font-size: 12px;
            font-weight: 700;

            letter-spacing: 1.4px;
            text-transform: uppercase;
        }

        .eyebrow::before {
            content: "";
            width: 7px;
            height: 7px;

            border-radius: 50%;

            background: #00e5ff;

            box-shadow:
                0 0 12px #00e5ff;
        }

        .hero h1 {
            margin-top: 20px;

            font-size: clamp(38px, 6vw, 68px);

            line-height: 0.98;

            letter-spacing: -2.5px;

            background:
                linear-gradient(
                    100deg,
                    #ffffff 15%,
                    #8defff 55%,
                    #b18aff 90%
                );

            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero p {
            max-width: 650px;

            margin-top: 20px;

            color: #9da7c2;

            font-size: 17px;
            line-height: 1.7;
        }


        /* GRID */

        .workspace {
            display: grid;

            grid-template-columns:
                minmax(300px, 0.8fr)
                minmax(420px, 1.2fr);

            gap: 24px;

            align-items: start;
        }


        /* GLASS */

        .glass {
            background:
                linear-gradient(
                    145deg,
                    rgba(255,255,255,0.065),
                    rgba(255,255,255,0.025)
                );

            border:
                1px solid rgba(255,255,255,0.09);

            box-shadow:
                0 30px 80px rgba(0,0,0,0.28),
                inset 0 1px rgba(255,255,255,0.04);

            backdrop-filter: blur(20px);

            border-radius: 24px;
        }


        /* ADD SKILL */

        .add-panel {
            padding: 30px;

            position: sticky;
            top: 100px;
        }

        .panel-heading {
            display: flex;
            align-items: center;
            gap: 15px;

            margin-bottom: 25px;
        }

        .panel-icon {
            width: 48px;
            height: 48px;

            display: grid;
            place-items: center;

            border-radius: 15px;

            font-size: 21px;

            background:
                linear-gradient(
                    135deg,
                    rgba(0,229,255,0.16),
                    rgba(141,77,255,0.16)
                );

            border:
                1px solid rgba(0,229,255,0.2);
        }

        .panel-heading h2 {
            font-size: 21px;
        }

        .panel-heading p {
            margin-top: 4px;

            color: #7f8aa7;
            font-size: 13px;
        }


        /* FORM */

        .field {
            margin-bottom: 19px;
        }

        .field label {
            display: block;

            margin-bottom: 8px;

            color: #cdd5ea;

            font-size: 13px;
            font-weight: 650;
        }

        select {
            width: 100%;

            height: 50px;

            padding: 0 15px;

            border-radius: 13px;

            border:
                1px solid rgba(255,255,255,0.1);

            outline: none;

            color: #eef3ff;

            background: rgba(5,8,18,0.72);

            font-size: 14px;

            transition: 0.25s ease;

            cursor: pointer;
        }

        select:focus {
            border-color:
                rgba(0,229,255,0.55);

            box-shadow:
                0 0 0 4px rgba(0,229,255,0.08);
        }

        select option {
            background: #101422;
            color: white;
        }


        .add-btn {
            width: 100%;

            height: 52px;

            border: none;
            border-radius: 14px;

            color: #031016;

            font-size: 14px;
            font-weight: 800;

            cursor: pointer;

            background:
                linear-gradient(
                    100deg,
                    #00e5ff,
                    #7f7cff
                );

            box-shadow:
                0 10px 30px rgba(0,229,255,0.16);

            transition: 0.25s ease;
        }

        .add-btn:hover {
            transform: translateY(-3px);

            box-shadow:
                0 15px 38px rgba(0,229,255,0.24);
        }

        .add-btn:active {
            transform: translateY(0);
        }


        /* MESSAGE */

        .alert {
            margin-bottom: 22px;

            padding: 14px 16px;

            border-radius: 13px;

            font-size: 13px;

            border: 1px solid;
        }

        .alert.success {
            color: #72ffd1;

            background:
                rgba(0,255,170,0.07);

            border-color:
                rgba(0,255,170,0.2);
        }

        .alert.error {
            color: #ff9fbd;

            background:
                rgba(255,70,110,0.07);

            border-color:
                rgba(255,70,110,0.2);
        }


        /* SKILL LIST */

        .skills-panel {
            padding: 30px;
        }

        .skills-top {
            display: flex;

            align-items: center;
            justify-content: space-between;

            gap: 15px;

            margin-bottom: 25px;
        }

        .skills-title {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .skills-title h2 {
            font-size: 21px;
        }

        .count {
            min-width: 31px;
            height: 27px;

            padding: 0 9px;

            display: grid;
            place-items: center;

            border-radius: 999px;

            color: #75eeff;

            background:
                rgba(0,229,255,0.09);

            border:
                1px solid rgba(0,229,255,0.18);

            font-size: 12px;
            font-weight: 800;
        }


        /* SKILL CARDS */

        .skill-list {
            display: grid;
            gap: 12px;
        }

        .skill-card {
            position: relative;

            display: grid;

            grid-template-columns:
                48px 1fr auto;

            align-items: center;

            gap: 15px;

            padding: 17px;

            border-radius: 17px;

            background:
                rgba(255,255,255,0.035);

            border:
                1px solid rgba(255,255,255,0.07);

            transition:
                transform 0.25s ease,
                border-color 0.25s ease,
                background 0.25s ease;
        }

        .skill-card:hover {
            transform: translateX(4px);

            background:
                rgba(255,255,255,0.055);

            border-color:
                rgba(0,229,255,0.2);
        }

        .skill-symbol {
            width: 48px;
            height: 48px;

            display: grid;
            place-items: center;

            border-radius: 15px;

            background:
                linear-gradient(
                    135deg,
                    rgba(0,229,255,0.13),
                    rgba(139,79,255,0.13)
                );

            border:
                1px solid rgba(255,255,255,0.08);

            color: #8cefff;

            font-size: 19px;
            font-weight: 900;
        }

        .skill-name {
            color: #f1f4ff;

            font-size: 15px;
            font-weight: 750;
        }

        .skill-level {
            margin-top: 5px;

            color: #7f8aa8;

            font-size: 12px;
        }

        .skill-right {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .pill {
            padding: 7px 11px;

            border-radius: 999px;

            font-size: 11px;
            font-weight: 800;
        }

        .pill.teach {
            color: #68ffd0;

            background:
                rgba(0,255,170,0.08);

            border:
                1px solid rgba(0,255,170,0.17);
        }

        .pill.learn {
            color: #8fe9ff;

            background:
                rgba(0,229,255,0.08);

            border:
                1px solid rgba(0,229,255,0.17);
        }


        /* EMPTY */

        .empty {
            min-height: 260px;

            display: flex;
            flex-direction: column;

            align-items: center;
            justify-content: center;

            text-align: center;

            padding: 30px;

            border:
                1px dashed rgba(255,255,255,0.12);

            border-radius: 18px;
        }

        .empty-icon {
            width: 65px;
            height: 65px;

            display: grid;
            place-items: center;

            margin-bottom: 16px;

            border-radius: 20px;

            background:
                rgba(0,229,255,0.07);

            border:
                1px solid rgba(0,229,255,0.13);

            font-size: 27px;
        }

        .empty h3 {
            font-size: 17px;
        }

        .empty p {
            margin-top: 8px;

            color: #7e89a5;

            font-size: 13px;

            line-height: 1.6;
        }


        /* FOOTER ACTION */

        .bottom-action {
            display: flex;
            justify-content: center;

            margin-top: 35px;
        }

        .dashboard-btn {
            text-decoration: none;

            color: #aeb8d1;

            padding: 12px 20px;

            border-radius: 13px;

            border:
                1px solid rgba(255,255,255,0.08);

            background:
                rgba(255,255,255,0.035);

            font-size: 13px;
            font-weight: 650;

            transition: 0.25s ease;
        }

        .dashboard-btn:hover {
            color: white;

            border-color:
                rgba(0,229,255,0.3);

            background:
                rgba(0,229,255,0.07);

            transform: translateY(-2px);
        }


        /* RESPONSIVE */

        @media (max-width: 900px) {

            .workspace {
                grid-template-columns: 1fr;
            }

            .add-panel {
                position: static;
            }

        }

        @media (max-width: 650px) {

            .navbar {
                padding: 0 4%;
            }

            .nav-user {
                display: none;
            }

            .brand {
                font-size: 16px;
            }

            .container {
                width: 92%;
                padding-top: 45px;
            }

            .hero h1 {
                letter-spacing: -1.5px;
            }

            .add-panel,
            .skills-panel {
                padding: 22px;
            }

            .skill-card {
                grid-template-columns: 42px 1fr;
            }

            .skill-symbol {
                width: 42px;
                height: 42px;
            }

            .skill-right {
                grid-column: 2;
            }

        }

    </style>

</head>


<body>


<!-- NAVBAR -->

<nav class="navbar">

    <a href="dashboard.php" class="brand">

        <span class="brand-icon">
            C
        </span>

        Campus Skill Exchange

    </a>


    <div class="nav-right">

        <span class="nav-user">

            <?php
            echo htmlspecialchars(
                $_SESSION["student_name"]
            );
            ?>

        </span>

        <a
            href="dashboard.php"
            class="nav-link"
        >
            Dashboard
        </a>

    </div>

</nav>


<!-- MAIN -->

<main class="container">


    <!-- HERO -->

    <section class="hero">

        <span class="eyebrow">
            Skill Profile
        </span>

        <h1>
            My Skills
        </h1>

        <p>
            Build your skill profile, show what you can teach,
            and discover what you want to learn. Your skills
            help the right people find you.
        </p>

    </section>



    <div class="workspace">


        <!-- ADD SKILL -->

        <section class="glass add-panel">

            <div class="panel-heading">

                <div class="panel-icon">
                    ✦
                </div>

                <div>

                    <h2>
                        Add a Skill
                    </h2>

                    <p>
                        Expand your learning profile
                    </p>

                </div>

            </div>


            <?php if ($message !== ""): ?>

                <div
                    class="alert <?php echo $message_type; ?>"
                >

                    <?php
                    echo htmlspecialchars($message);
                    ?>

                </div>

            <?php endif; ?>


            <form method="POST">


                <div class="field">

                    <label>
                        Skill
                    </label>

                    <select
                        name="skill_id"
                        required
                    >

                        <option value="">
                            Select a skill
                        </option>

                        <?php foreach ($skills as $skill): ?>

                            <option
                                value="<?php
                                echo $skill["skill_id"];
                                ?>"
                            >

                                <?php
                                echo htmlspecialchars(
                                    $skill["skill_name"]
                                );
                                ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>



                <div class="field">

                    <label>
                        Skill Level
                    </label>

                    <select
                        name="level_id"
                        required
                    >

                        <option value="">
                            Select your level
                        </option>

                        <?php foreach ($levels as $level): ?>

                            <option
                                value="<?php
                                echo $level["level_id"];
                                ?>"
                            >

                                <?php
                                echo htmlspecialchars(
                                    $level["level_name"]
                                );
                                ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>



                <div class="field">

                    <label>
                        What do you want to do?
                    </label>

                    <select
                        name="skill_type"
                        required
                    >

                        <option value="">
                            Select skill type
                        </option>

                        <option value="Teach">
                            I can Teach
                        </option>

                        <option value="Learn">
                            I want to Learn
                        </option>

                    </select>

                </div>


                <button
                    type="submit"
                    class="add-btn"
                >
                    + Add Skill
                </button>

            </form>

        </section>



        <!-- MY SKILLS -->

        <section class="glass skills-panel">

            <div class="skills-top">

                <div class="skills-title">

                    <h2>
                        My Skill List
                    </h2>

                    <span class="count">
                        <?php echo count($my_skills); ?>
                    </span>

                </div>

            </div>


            <?php if (count($my_skills) === 0): ?>


                <div class="empty">

                    <div class="empty-icon">
                        ✦
                    </div>

                    <h3>
                        Your skill profile is empty
                    </h3>

                    <p>
                        Add your first skill from the panel
                        to start building your profile.
                    </p>

                </div>


            <?php else: ?>


                <div class="skill-list">

                    <?php foreach ($my_skills as $skill): ?>

                        <div class="skill-card">


                            <div class="skill-symbol">
                                ✦
                            </div>


                            <div>

                                <div class="skill-name">

                                    <?php
                                    echo htmlspecialchars(
                                        $skill["skill_name"]
                                    );
                                    ?>

                                </div>

                                <div class="skill-level">

                                    Level:
                                    <?php
                                    echo htmlspecialchars(
                                        $skill["level_name"]
                                    );
                                    ?>

                                </div>

                            </div>


                            <div class="skill-right">

                                <?php if (
                                    (int)$skill["is_teachable"] === 1
                                ): ?>

                                    <span class="pill teach">
                                        ↗ Teach
                                    </span>

                                <?php endif; ?>


                                <?php if (
                                    (int)$skill["is_learnable"] === 1
                                ): ?>

                                    <span class="pill learn">
                                        ↓ Learn
                                    </span>

                                <?php endif; ?>

                            </div>


                        </div>

                    <?php endforeach; ?>

                </div>


            <?php endif; ?>


        </section>


    </div>



    <!-- BACK -->

    <div class="bottom-action">

        <a
            href="dashboard.php"
            class="dashboard-btn"
        >
            ← Back to Dashboard
        </a>

    </div>


</main>


</body>

</html>