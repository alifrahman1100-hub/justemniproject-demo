```php
<?php

include "db.php";

$message = "";
$message_type = "";


/* Load departments from database */

$departments = [];

$result = $conn->query(
    "SELECT department_id, department_name
     FROM Department_Directory
     ORDER BY department_name"
);

if ($result) {

    while ($row = $result->fetch_assoc()) {
        $departments[] = $row;
    }
}


/* Registration */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $department_id = (int) $_POST["department_id"];


    if (
        $name === "" ||
        $email === "" ||
        $password === "" ||
        $department_id <= 0
    ) {

        $message = "Please fill in all fields.";
        $message_type = "error";

    } else {

        /* Check duplicate email */

        $check = $conn->prepare(
            "SELECT student_id
             FROM Student
             WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();

        $result = $check->get_result();


        if ($result->num_rows > 0) {

            $message = "This email is already registered.";
            $message_type = "error";

        } else {

            /* Secure password */

            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );


            /* Insert student */

            $stmt = $conn->prepare(
                "INSERT INTO Student
                (name, email, password_hash, department_id)
                VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssi",
                $name,
                $email,
                $password_hash,
                $department_id
            );


            if ($stmt->execute()) {

                $message =
                    "Registration successful! Student ID: "
                    . $stmt->insert_id;

                $message_type = "success";

            } else {

                $message =
                    "Registration failed: "
                    . $stmt->error;

                $message_type = "error";
            }


            $stmt->close();
        }


        $check->close();
    }
}

?>


<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Create Account | Campus Skill Exchange</title>


    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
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
                    circle at 15% 20%,
                    rgba(0, 229, 255, 0.14),
                    transparent 30%
                ),

                radial-gradient(
                    circle at 85% 15%,
                    rgba(139, 76, 255, 0.16),
                    transparent 32%
                ),

                radial-gradient(
                    circle at 50% 100%,
                    rgba(0, 255, 170, 0.07),
                    transparent 35%
                ),

                #060812;

            display: flex;
            align-items: center;
            justify-content: center;

            padding: 35px 20px;

            overflow-x: hidden;
        }


        /* BACKGROUND GRID */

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

            z-index: -2;
        }


        /* GLOW ORBS */

        .orb {

            position: fixed;

            border-radius: 50%;

            filter: blur(80px);

            pointer-events: none;

            opacity: 0.35;

            z-index: -1;
        }


        .orb.one {

            width: 220px;
            height: 220px;

            background: #00d9ff;

            top: -80px;
            left: -80px;
        }


        .orb.two {

            width: 250px;
            height: 250px;

            background: #7c3cff;

            right: -100px;
            bottom: -100px;
        }


        /* MAIN */

        .register-shell {

            width: min(1050px, 100%);

            min-height: 650px;

            display: grid;

            grid-template-columns: 0.9fr 1.1fr;

            background:
                linear-gradient(
                    145deg,
                    rgba(255,255,255,0.065),
                    rgba(255,255,255,0.025)
                );

            border:
                1px solid rgba(255,255,255,0.1);

            border-radius: 30px;

            overflow: hidden;

            box-shadow:
                0 40px 100px rgba(0,0,0,0.5),
                inset 0 1px rgba(255,255,255,0.05);

            backdrop-filter: blur(25px);

            animation: appear 0.7s ease;
        }


        @keyframes appear {

            from {
                opacity: 0;
                transform: translateY(20px) scale(0.98);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }

        }


        /* LEFT SIDE */

        .visual-panel {

            position: relative;

            padding: 55px 45px;

            display: flex;

            flex-direction: column;

            justify-content: space-between;

            background:

                radial-gradient(
                    circle at 20% 30%,
                    rgba(0,229,255,0.13),
                    transparent 35%
                ),

                radial-gradient(
                    circle at 80% 75%,
                    rgba(139,76,255,0.13),
                    transparent 35%
                );

            border-right:
                1px solid rgba(255,255,255,0.08);
        }


        .brand {

            display: flex;

            align-items: center;

            gap: 12px;

            font-size: 18px;

            font-weight: 800;

            letter-spacing: 0.4px;
        }


        .brand-icon {

            width: 42px;
            height: 42px;

            display: grid;

            place-items: center;

            border-radius: 13px;

            background:
                linear-gradient(
                    135deg,
                    #00e5ff,
                    #8654ff
                );

            color: #050711;

            font-weight: 900;

            box-shadow:
                0 0 30px rgba(0,229,255,0.25);
        }


        .visual-content {

            margin-top: auto;
            margin-bottom: auto;
        }


        .visual-content .small {

            color: #68eaff;

            font-size: 11px;

            font-weight: 800;

            letter-spacing: 2px;

            text-transform: uppercase;
        }


        .visual-content h1 {

            margin-top: 18px;

            font-size:
                clamp(38px, 4vw, 58px);

            line-height: 1;

            letter-spacing: -2px;

            background:

                linear-gradient(
                    100deg,
                    #ffffff 15%,
                    #86edff 55%,
                    #ae8aff 90%
                );

            -webkit-background-clip: text;

            -webkit-text-fill-color: transparent;
        }


        .visual-content p {

            max-width: 400px;

            margin-top: 22px;

            color: #929db9;

            line-height: 1.75;

            font-size: 14px;
        }


        /* FEATURES */

        .features {

            display: grid;

            gap: 13px;

            margin-top: 35px;
        }


        .feature {

            display: flex;

            align-items: center;

            gap: 12px;

            color: #c9d1e5;

            font-size: 13px;
        }


        .feature-icon {

            width: 30px;
            height: 30px;

            display: grid;

            place-items: center;

            border-radius: 9px;

            background:
                rgba(0,229,255,0.08);

            border:
                1px solid rgba(0,229,255,0.14);

            color: #72edff;

            font-size: 13px;
        }


        .visual-footer {

            color: #66718c;

            font-size: 11px;

            letter-spacing: 0.3px;
        }


        /* FORM SIDE */

        .form-panel {

            padding: 55px 55px;

            display: flex;

            flex-direction: column;

            justify-content: center;
        }


        .form-header {

            margin-bottom: 30px;
        }


        .form-header .tag {

            display: inline-flex;

            padding: 7px 11px;

            border-radius: 999px;

            color: #82edff;

            background:
                rgba(0,229,255,0.07);

            border:
                1px solid rgba(0,229,255,0.16);

            font-size: 10px;

            font-weight: 800;

            letter-spacing: 1.3px;

            text-transform: uppercase;
        }


        .form-header h2 {

            margin-top: 16px;

            font-size: 30px;

            letter-spacing: -1px;
        }


        .form-header p {

            margin-top: 8px;

            color: #78839e;

            font-size: 13px;
        }


        /* ALERT */

        .alert {

            padding: 13px 15px;

            margin-bottom: 20px;

            border-radius: 12px;

            font-size: 12px;

            line-height: 1.5;

            border: 1px solid;
        }


        .alert.success {

            color: #71ffd0;

            background:
                rgba(0,255,170,0.07);

            border-color:
                rgba(0,255,170,0.2);
        }


        .alert.error {

            color: #ff9fb9;

            background:
                rgba(255,65,105,0.07);

            border-color:
                rgba(255,65,105,0.2);
        }


        /* FORM */

        .field {

            margin-bottom: 17px;
        }


        .field label {

            display: block;

            margin-bottom: 8px;

            color: #cbd3e7;

            font-size: 12px;

            font-weight: 700;
        }


        .input-wrap {

            position: relative;
        }


        .input-icon {

            position: absolute;

            left: 15px;

            top: 50%;

            transform: translateY(-50%);

            color: #65718e;

            font-size: 14px;

            pointer-events: none;
        }


        input,
        select {

            width: 100%;

            height: 49px;

            padding:
                0 15px 0 43px;

            border-radius: 12px;

            outline: none;

            border:
                1px solid rgba(255,255,255,0.09);

            background:
                rgba(3,6,15,0.62);

            color: #edf2ff;

            font-size: 13px;

            transition: 0.25s ease;
        }


        select {

            padding-left: 43px;

            cursor: pointer;
        }


        input::placeholder {

            color: #56617b;
        }


        input:focus,
        select:focus {

            border-color:
                rgba(0,229,255,0.5);

            background:
                rgba(3,8,18,0.82);

            box-shadow:
                0 0 0 4px rgba(0,229,255,0.07);
        }


        select option {

            background: #111522;

            color: white;
        }


        /* PASSWORD */

        .password-toggle {

            position: absolute;

            right: 13px;

            top: 50%;

            transform: translateY(-50%);

            border: none;

            background: none;

            color: #697590;

            cursor: pointer;

            font-size: 13px;
        }


        .password-toggle:hover {

            color: #86edff;
        }


        /* BUTTON */

        .register-btn {

            width: 100%;

            height: 52px;

            margin-top: 5px;

            border: none;

            border-radius: 13px;

            cursor: pointer;

            color: #031017;

            font-size: 13px;

            font-weight: 850;

            background:

                linear-gradient(
                    100deg,
                    #00e5ff,
                    #7e7cff
                );

            box-shadow:
                0 12px 32px rgba(0,229,255,0.14);

            transition: 0.25s ease;
        }


        .register-btn:hover {

            transform: translateY(-3px);

            box-shadow:
                0 17px 40px rgba(0,229,255,0.22);
        }


        .register-btn:active {

            transform: translateY(0);
        }


        /* LOGIN LINK */

        .login-link {

            margin-top: 23px;

            text-align: center;

            color: #707b96;

            font-size: 12px;
        }


        .login-link a {

            color: #7beaff;

            text-decoration: none;

            font-weight: 750;

            transition: 0.2s ease;
        }


        .login-link a:hover {

            color: white;
        }


        /* SECURITY */

        .security {

            margin-top: 22px;

            padding-top: 17px;

            border-top:
                1px solid rgba(255,255,255,0.06);

            text-align: center;

            color: #56617b;

            font-size: 10px;
        }


        /* RESPONSIVE */

        @media (max-width: 850px) {

            body {
                padding: 20px;
            }

            .register-shell {

                grid-template-columns: 1fr;

                max-width: 600px;
            }

            .visual-panel {

                display: none;
            }

            .form-panel {

                padding: 42px 32px;
            }

        }


        @media (max-width: 450px) {

            body {
                padding: 12px;
            }

            .register-shell {
                border-radius: 22px;
            }

            .form-panel {
                padding: 32px 22px;
            }

            .form-header h2 {
                font-size: 26px;
            }

        }

    </style>

</head>


<body>


<div class="orb one"></div>
<div class="orb two"></div>


<div class="register-shell">


    <!-- LEFT VISUAL PANEL -->

    <section class="visual-panel">


        <div class="brand">

            <div class="brand-icon">
                C
            </div>

            Campus Skill Exchange

        </div>


        <div class="visual-content">

            <span class="small">
                Join the community
            </span>

            <h1>
                Build.<br>
                Share.<br>
                Grow.
            </h1>

            <p>
                Create your student profile and connect
                with people who can teach what you want
                to learn—and learn what you can teach.
            </p>


            <div class="features">

                <div class="feature">

                    <span class="feature-icon">
                        ✓
                    </span>

                    Create your student profile

                </div>


                <div class="feature">

                    <span class="feature-icon">
                        ↗
                    </span>

                    Share your skills

                </div>


                <div class="feature">

                    <span class="feature-icon">
                        ✦
                    </span>

                    Find your skill partners

                </div>

            </div>

        </div>


        <div class="visual-footer">

            CAMPUS SKILL EXCHANGE • STUDENT NETWORK

        </div>

    </section>



    <!-- FORM PANEL -->

    <section class="form-panel">


        <div class="form-header">

            <span class="tag">
                Student Registration
            </span>

            <h2>
                Create your account
            </h2>

            <p>
                Start your skill exchange journey today.
            </p>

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


            <!-- NAME -->

            <div class="field">

                <label>
                    Full Name
                </label>

                <div class="input-wrap">

                    <span class="input-icon">
                        ◉
                    </span>

                    <input
                        type="text"
                        name="name"
                        placeholder="Enter your full name"
                        required
                    >

                </div>

            </div>



            <!-- EMAIL -->

            <div class="field">

                <label>
                    Email Address
                </label>

                <div class="input-wrap">

                    <span class="input-icon">
                        @
                    </span>

                    <input
                        type="email"
                        name="email"
                        placeholder="Enter your email"
                        required
                    >

                </div>

            </div>



            <!-- PASSWORD -->

            <div class="field">

                <label>
                    Password
                </label>

                <div class="input-wrap">

                    <span class="input-icon">
                        ◆
                    </span>

                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Create a password"
                        required
                    >

                    <button
                        type="button"
                        class="password-toggle"
                        onclick="togglePassword()"
                        id="toggleBtn"
                    >
                        Show
                    </button>

                </div>

            </div>



            <!-- DEPARTMENT -->

            <div class="field">

                <label>
                    Department
                </label>

                <div class="input-wrap">

                    <span class="input-icon">
                        ◈
                    </span>

                    <select
                        name="department_id"
                        required
                    >

                        <option value="">
                            Select your department
                        </option>

                        <?php foreach (
                            $departments as $department
                        ): ?>

                            <option
                                value="<?php
                                echo $department["department_id"];
                                ?>"
                            >

                                <?php
                                echo htmlspecialchars(
                                    $department["department_name"]
                                );
                                ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            </div>



            <!-- REGISTER -->

            <button
                type="submit"
                class="register-btn"
            >

                Create Student Account →

            </button>


        </form>



        <div class="login-link">

            Already have an account?

            <a href="login.php">
                Sign in
            </a>

        </div>



        <div class="security">

            🔒 Your password is securely encrypted before storage.

        </div>


    </section>


</div>



<script>

function togglePassword() {

    const password =
        document.getElementById("password");

    const button =
        document.getElementById("toggleBtn");


    if (password.type === "password") {

        password.type = "text";

        button.textContent = "Hide";

    } else {

        password.type = "password";

        button.textContent = "Show";

    }

}

</script>


</body>

</html>
```
