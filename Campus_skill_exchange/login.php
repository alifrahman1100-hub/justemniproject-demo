<?php
session_start();

$host = "localhost";
$user = "root";
$password = "";
$database = "campus_skill_exchange";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password_input = $_POST["password"] ?? "";

    if ($email === "" || $password_input === "") {

        $message = "Please enter email and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT
                student_id,
                student_code,
                full_name,
                email,
                password_hash,
                account_status
             FROM student
             WHERE email = ?
             LIMIT 1"
        );

        if (!$stmt) {

            $message = "Database query error: " . $conn->error;

        } else {

            $stmt->bind_param("s", $email);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($result->num_rows === 1) {

                $student = $result->fetch_assoc();

                if ($student["account_status"] !== "Active") {

                    $message =
                        "Your account is currently " .
                        strtolower($student["account_status"]) .
                        ".";

                } elseif (
                    password_verify(
                        $password_input,
                        $student["password_hash"]
                    )
                ) {

                    session_regenerate_id(true);

                    $_SESSION["student_id"] =
                        $student["student_id"];

                    $_SESSION["student_code"] =
                        $student["student_code"];

                    $_SESSION["student_name"] =
                        $student["full_name"];

                    $_SESSION["student_email"] =
                        $student["email"];

                    $_SESSION["login_time"] = time();

                    $stmt->close();
                    $conn->close();

                    header("Location: dashboard.php");
                    exit();

                } else {

                    $message = "Incorrect password.";
                }

            } else {

                $message = "No account found with this email.";
            }

            $stmt->close();
        }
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

<title>Campus Skill Exchange — Neural Gateway</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link
    rel="preconnect"
    href="https://fonts.gstatic.com"
    crossorigin
>

<link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Orbitron:wght@500;600;700;800;900&display=swap"
    rel="stylesheet"
>

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
>


<style>

/* =========================================================
   ROOT
   ========================================================= */

:root{
    --cyan:#00f2fe;
    --cyan2:#67f7ff;
    --purple:#7928ca;
    --purple2:#a855f7;
    --green:#62ffd8;
    --bg:#010309;
    --panel:rgba(6,10,20,.78);
    --line:rgba(0,242,254,.18);
    --muted:#718096;
    --white:#f8fbff;
}


/* =========================================================
   RESET
   ========================================================= */

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

html,
body{
    width:100%;
    height:100%;
}


/* =========================================================
   BODY
   ========================================================= */

body{
    background:
        radial-gradient(
            circle at 18% 50%,
            rgba(0,242,254,.075),
            transparent 28%
        ),
        radial-gradient(
            circle at 82% 40%,
            rgba(121,40,202,.10),
            transparent 32%
        ),
        #010309;

    color:white;

    font-family:'Plus Jakarta Sans',sans-serif;

    overflow:hidden;
}


/* =========================================================
   AMBIENT
   ========================================================= */

.ambient{
    position:fixed;
    inset:0;
    pointer-events:none;
    overflow:hidden;
    z-index:0;
}

.ambient::before{
    content:"";

    position:absolute;

    width:700px;
    height:700px;

    left:-260px;
    top:20%;

    background:
        radial-gradient(
            circle,
            rgba(0,242,254,.07),
            transparent 65%
        );

    filter:blur(25px);
}

.ambient::after{
    content:"";

    position:absolute;

    width:700px;
    height:700px;

    right:-300px;
    top:5%;

    background:
        radial-gradient(
            circle,
            rgba(121,40,202,.08),
            transparent 65%
        );

    filter:blur(30px);
}


/* =========================================================
   GRID
   ========================================================= */

.grid{
    position:fixed;

    inset:-50%;

    background-image:
        linear-gradient(
            rgba(0,242,254,.035) 1px,
            transparent 1px
        ),
        linear-gradient(
            90deg,
            rgba(0,242,254,.035) 1px,
            transparent 1px
        );

    background-size:50px 50px;

    transform:
        perspective(600px)
        rotateX(65deg)
        translateY(160px);

    transform-origin:center;

    mask-image:
        linear-gradient(
            to bottom,
            transparent,
            black 25%,
            black 70%,
            transparent
        );

    opacity:.7;

    animation:gridMove 18s linear infinite;
}

@keyframes gridMove{
    from{
        background-position:0 0;
    }

    to{
        background-position:0 50px;
    }
}


/* =========================================================
   PARTICLES
   ========================================================= */

.particles{
    position:absolute;
    inset:0;
}

.particle{
    position:absolute;

    width:2px;
    height:2px;

    border-radius:50%;

    background:var(--cyan);

    box-shadow:
        0 0 8px var(--cyan),
        0 0 18px rgba(0,242,254,.45);

    animation:
        particleFloat
        var(--duration)
        ease-in-out
        infinite;
}

@keyframes particleFloat{

    0%,
    100%{
        transform:
            translate3d(0,0,0)
            scale(.7);

        opacity:.2;
    }

    50%{
        transform:
            translate3d(
                var(--x),
                var(--y),
                0
            )
            scale(1.8);

        opacity:.9;
    }
}


/* =========================================================
   LOADER
   ========================================================= */

#loader{
    position:fixed;

    inset:0;

    z-index:9999;

    display:flex;

    align-items:center;
    justify-content:center;

    flex-direction:column;

    background:#010207;

    transition:
        opacity 1.2s ease,
        visibility 1.2s ease;
}

#loader.done{
    opacity:0;
    visibility:hidden;
}

.loader-orbit{
    position:relative;

    width:120px;
    height:120px;

    margin-bottom:35px;
}

.loader-ring{
    position:absolute;

    inset:0;

    border-radius:50%;

    border:
        1px solid
        rgba(0,242,254,.2);

    animation:
        loaderSpin
        5s
        linear
        infinite;
}

.loader-ring:nth-child(2){
    inset:12px;

    border-color:
        rgba(168,85,247,.35);

    animation-direction:reverse;

    animation-duration:4s;
}

.loader-ring:nth-child(3){
    inset:25px;

    border-style:dashed;

    border-color:
        rgba(0,242,254,.35);

    animation-duration:7s;
}

.loader-core{
    position:absolute;

    inset:38px;

    border-radius:50%;

    display:grid;
    place-items:center;

    background:
        radial-gradient(
            circle,
            rgba(0,242,254,.4),
            rgba(0,242,254,.04) 55%,
            transparent 70%
        );

    border:
        1px solid
        rgba(0,242,254,.7);

    box-shadow:
        0 0 25px rgba(0,242,254,.45),
        inset 0 0 20px rgba(0,242,254,.2);
}

.loader-core span{
    font:
        900 22px
        Orbitron;

    color:white;

    text-shadow:
        0 0 15px
        var(--cyan);
}

@keyframes loaderSpin{
    to{
        transform:rotate(360deg);
    }
}

.loader-title{
    font:
        800 25px
        Orbitron;

    letter-spacing:6px;

    text-align:center;

    background:
        linear-gradient(
            90deg,
            #fff,
            var(--cyan),
            #fff
        );

    background-size:200%;

    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent;

    animation:
        titleShine
        3s
        linear
        infinite;
}

@keyframes titleShine{
    to{
        background-position:200%;
    }
}

.loader-sub{
    margin-top:10px;

    font:
        600 9px
        Orbitron;

    letter-spacing:4px;

    color:#64748b;
}

.loader-progress{
    margin-top:30px;

    width:300px;
    height:3px;

    background:
        rgba(255,255,255,.06);

    overflow:hidden;

    border-radius:10px;
}

.loader-progress span{
    display:block;

    height:100%;
    width:0;

    background:
        linear-gradient(
            90deg,
            var(--purple),
            var(--cyan)
        );

    box-shadow:
        0 0 15px
        var(--cyan);

    animation:
        loading
        3s
        cubic-bezier(.2,.8,.2,1)
        forwards;
}

@keyframes loading{
    to{
        width:100%;
    }
}

.loader-status{
    width:300px;

    display:flex;

    justify-content:space-between;

    margin-top:10px;

    font:
        600 8px
        Orbitron;

    letter-spacing:2px;

    color:var(--cyan);
}


/* =========================================================
   APP
   ========================================================= */

.app{
    position:relative;

    z-index:10;

    width:min(1180px,94vw);
    height:min(700px,90vh);

    margin:auto;

    border:
        1px solid
        rgba(0,242,254,.17);

    border-radius:30px;

    background:
        linear-gradient(
            135deg,
            rgba(9,15,28,.88),
            rgba(3,7,15,.82)
        );

    backdrop-filter:blur(28px);

    box-shadow:
        0 40px 100px rgba(0,0,0,.55),
        0 0 70px rgba(0,242,254,.08),
        inset 0 0 40px rgba(0,242,254,.025);

    overflow:hidden;

    display:flex;
    flex-direction:column;

    opacity:0;

    transform:
        translateY(25px)
        scale(.97);

    animation:
        appReveal
        1.5s
        3s
        cubic-bezier(.16,1,.3,1)
        forwards;
}

@keyframes appReveal{
    to{
        opacity:1;

        transform:
            translateY(0)
            scale(1);
    }
}

.app::before{
    content:"";

    position:absolute;

    top:0;
    left:10%;

    width:80%;
    height:1px;

    background:
        linear-gradient(
            90deg,
            transparent,
            var(--cyan),
            transparent
        );

    box-shadow:
        0 0 20px
        var(--cyan);

    opacity:.6;
}


/* =========================================================
   NAV
   ========================================================= */

.nav{
    height:76px;

    display:flex;

    align-items:center;

    justify-content:space-between;

    padding:0 34px;

    border-bottom:
        1px solid
        rgba(255,255,255,.055);
}

.brand{
    display:flex;

    align-items:center;

    gap:12px;
}

.brand-logo{
    width:38px;
    height:38px;

    border-radius:10px;

    display:grid;

    place-items:center;

    background:
        linear-gradient(
            135deg,
            var(--cyan),
            var(--purple)
        );

    color:#02050a;

    font-size:17px;

    box-shadow:
        0 0 22px
        rgba(0,242,254,.25);
}

.brand-name{
    font:
        800 14px
        Orbitron;

    letter-spacing:1px;
}

.brand-name span{
    color:var(--cyan);
}

.status{
    display:flex;

    align-items:center;

    gap:9px;

    font:
        600 8px
        Orbitron;

    letter-spacing:2px;

    color:#64748b;
}

.status-dot{
    width:6px;
    height:6px;

    border-radius:50%;

    background:var(--green);

    box-shadow:
        0 0 10px
        var(--green);

    animation:
        blink
        1.8s
        infinite;
}

@keyframes blink{
    50%{
        opacity:.25;
    }
}


/* =========================================================
   CONTENT
   ========================================================= */

.content{
    flex:1;

    display:grid;

    grid-template-columns:
        .9fr 1.1fr;

    min-height:0;
}


/* =========================================================
   LOGIN
   ========================================================= */

.login{
    padding:50px 55px;

    display:flex;

    justify-content:center;

    flex-direction:column;

    position:relative;
}

.login::after{
    content:"";

    position:absolute;

    right:0;
    top:10%;

    width:1px;
    height:80%;

    background:
        linear-gradient(
            transparent,
            rgba(0,242,254,.16),
            transparent
        );
}

.tag{
    width:max-content;

    padding:7px 13px;

    border-radius:20px;

    border:
        1px solid
        rgba(0,242,254,.2);

    background:
        rgba(0,242,254,.045);

    color:var(--cyan);

    font:
        700 8px
        Orbitron;

    letter-spacing:2px;

    margin-bottom:17px;
}

.login h1{
    font:
        900 31px
        Orbitron;

    letter-spacing:-1px;

    margin-bottom:8px;
}

.login-description{
    font-size:12px;

    color:#64748b;

    line-height:1.7;

    margin-bottom:30px;

    max-width:370px;
}


/* =========================================================
   FORM
   ========================================================= */

.field{
    margin-bottom:19px;
}

.field label{
    display:block;

    margin-bottom:8px;

    color:#8aa4b5;

    font:
        700 8px
        Orbitron;

    letter-spacing:2px;
}

.input{
    position:relative;
}

.input input{
    width:100%;

    height:53px;

    padding:
        0 48px 0 18px;

    border-radius:14px;

    border:
        1px solid
        rgba(255,255,255,.09);

    background:
        rgba(0,4,12,.7);

    color:white;

    outline:none;

    font-size:13px;

    transition:.35s;
}

.input input::placeholder{
    color:#334155;
}

.input input:focus{
    border-color:
        rgba(0,242,254,.65);

    background:
        rgba(0,242,254,.025);

    box-shadow:
        0 0 0 3px
        rgba(0,242,254,.045),

        0 0 30px
        rgba(0,242,254,.10);
}

.input i{
    position:absolute;

    right:17px;

    top:50%;

    transform:
        translateY(-50%);

    color:#475569;

    cursor:pointer;

    transition:.3s;
}

.input i:hover{
    color:var(--cyan);

    text-shadow:
        0 0 10px
        var(--cyan);
}


/* =========================================================
   ERROR
   ========================================================= */

.error{
    padding:11px 14px;

    border-radius:11px;

    margin-bottom:18px;

    color:#ff6b9d;

    background:
        rgba(255,0,100,.06);

    border:
        1px solid
        rgba(255,0,100,.18);

    font-size:11px;
}


/* =========================================================
   SUBMIT
   ========================================================= */

.submit{
    width:100%;

    height:54px;

    margin-top:7px;

    border:0;

    border-radius:14px;

    cursor:pointer;

    color:#01050b;

    background:
        linear-gradient(
            100deg,
            var(--cyan),
            #6cecff 35%,
            #7c5cff 100%
        );

    background-size:200%;

    font:
        900 11px
        Orbitron;

    letter-spacing:2px;

    box-shadow:
        0 15px 35px
        rgba(0,242,254,.17);

    transition:.4s;

    position:relative;

    overflow:hidden;
}

.submit::before{
    content:"";

    position:absolute;

    top:0;
    left:-100%;

    width:70%;
    height:100%;

    background:
        linear-gradient(
            90deg,
            transparent,
            rgba(255,255,255,.65),
            transparent
        );

    transform:
        skewX(-20deg);

    transition:.7s;
}

.submit:hover{
    background-position:right;

    transform:
        translateY(-2px);

    box-shadow:
        0 20px 45px
        rgba(0,242,254,.27);
}

.submit:hover::before{
    left:130%;
}


/* =========================================================
   REGISTER
   ========================================================= */

.register{
    text-align:center;

    margin-top:21px;

    color:#475569;

    font-size:11px;
}

.register a{
    color:var(--cyan);

    text-decoration:none;

    margin-left:5px;

    font-weight:700;
}


/* =========================================================
   VISUAL
   ========================================================= */

.visual{
    position:relative;

    overflow:hidden;

    display:flex;

    align-items:center;

    justify-content:center;

    perspective:1800px;
}

.visual::before{
    content:"";

    position:absolute;

    width:500px;
    height:500px;

    border-radius:50%;

    background:
        radial-gradient(
            circle,
            rgba(0,242,254,.09),
            transparent 66%
        );

    filter:blur(25px);
}


/* =========================================================
   FLOOR
   ========================================================= */

.floor{
    position:absolute;

    width:440px;
    height:155px;

    bottom:55px;

    border-radius:50%;

    border:
        1px solid
        rgba(0,242,254,.12);

    transform:
        rotateX(70deg);

    box-shadow:
        0 0 45px
        rgba(0,242,254,.08),

        inset 0 0 35px
        rgba(121,40,202,.10);
}

.floor::before{
    content:"";

    position:absolute;

    inset:28px;

    border-radius:50%;

    border:
        1px dashed
        rgba(121,40,202,.22);

    animation:
        spin
        14s
        linear
        infinite;
}

@keyframes spin{
    to{
        transform:rotate(360deg);
    }
}


/* =========================================================
   ORBITS
   ========================================================= */

.orbits{
    position:absolute;

    width:470px;
    height:340px;

    transform-style:preserve-3d;

    opacity:.65;
}

.orbit{
    position:absolute;

    left:50%;
    top:50%;

    border-radius:50%;

    border:
        1px solid
        rgba(0,242,254,.16);

    transform-style:preserve-3d;
}

.o1{
    width:430px;
    height:140px;

    transform:
        translate(-50%,-50%)
        rotateX(69deg)
        rotateZ(7deg);

    animation:
        orbitOne
        15s
        linear
        infinite;
}

.o2{
    width:350px;
    height:110px;

    transform:
        translate(-50%,-50%)
        rotateX(72deg)
        rotateY(25deg)
        rotateZ(-20deg);

    border-color:
        rgba(168,85,247,.18);

    animation:
        orbitTwo
        11s
        linear
        infinite
        reverse;
}

.o3{
    width:465px;
    height:175px;

    transform:
        translate(-50%,-50%)
        rotateY(72deg)
        rotateZ(20deg);

    border-color:
        rgba(0,242,254,.08);

    animation:
        orbitThree
        18s
        linear
        infinite;
}

@keyframes orbitOne{

    to{
        transform:
            translate(-50%,-50%)
            rotateX(69deg)
            rotateZ(367deg);
    }
}

@keyframes orbitTwo{

    to{
        transform:
            translate(-50%,-50%)
            rotateX(72deg)
            rotateY(25deg)
            rotateZ(-380deg);
    }
}

@keyframes orbitThree{

    to{
        transform:
            translate(-50%,-50%)
            rotateY(432deg)
            rotateZ(20deg);
    }
}


/* =========================================================
   LAPTOP
   ========================================================= */

.laptop-wrap{
    position:relative;

    width:470px;
    height:360px;

    display:flex;

    align-items:center;
    justify-content:center;

    transform-style:preserve-3d;

    transition:
        transform
        .18s
        cubic-bezier(.2,.8,.2,1);

    z-index:8;
}

.laptop{
    position:relative;

    width:400px;
    height:300px;

    transform-style:preserve-3d;

    transform:
        rotateX(9deg)
        rotateY(-23deg)
        rotateZ(-1.5deg);

    animation:
        realisticLaptopFloat
        6.5s
        ease-in-out
        infinite;
}

@keyframes realisticLaptopFloat{

    0%,
    100%{
        transform:
            rotateX(9deg)
            rotateY(-23deg)
            rotateZ(-1.5deg)
            translateY(0);
    }

    50%{
        transform:
            rotateX(11deg)
            rotateY(-16deg)
            rotateZ(-1deg)
            translateY(-10px);
    }
}


/* =========================================================
   LAPTOP LID
   ========================================================= */

.lid{
    position:absolute;

    left:48px;
    top:4px;

    width:315px;
    height:211px;

    padding:8px;

    border-radius:
        15px
        15px
        7px
        7px;

    background:
        linear-gradient(
            135deg,
            #eef2f5 0%,
            #aeb5bb 10%,
            #596169 30%,
            #20272e 56%,
            #9ba2a8 82%,
            #d8dde0 100%
        );

    border:
        1px solid
        rgba(255,255,255,.60);

    box-shadow:
        0 0 0 1px rgba(0,0,0,.45),
        inset 1px 1px 2px rgba(255,255,255,.75),
        inset -2px -3px 5px rgba(0,0,0,.55),
        22px 32px 45px rgba(0,0,0,.58);

    transform:
        translateZ(12px);
}

.lid::before{
    content:"";

    position:absolute;

    inset:1px;

    border-radius:
        14px
        14px
        6px
        6px;

    background:
        linear-gradient(
            120deg,
            rgba(255,255,255,.55),
            transparent 13%,
            transparent 72%,
            rgba(255,255,255,.18)
        );

    pointer-events:none;
}


/* =========================================================
   SCREEN
   ========================================================= */

.screen{
    position:relative;

    width:100%;
    height:100%;

    overflow:hidden;

    border-radius:8px;

    background:
        radial-gradient(
            circle at 52% 52%,
            rgba(0,242,254,.10),
            transparent 28%
        ),

        linear-gradient(
            145deg,
            #020407,
            #050b11 48%,
            #09070e 100%
        );

    border:
        1px solid
        rgba(0,0,0,.95);

    box-shadow:
        inset 0 0 25px
        rgba(0,0,0,.95),

        inset 0 0 2px
        rgba(255,255,255,.25);
}

.screen::before{
    content:"";

    position:absolute;

    inset:0;

    z-index:15;

    pointer-events:none;

    background:
        linear-gradient(
            118deg,
            rgba(255,255,255,.13),
            transparent 17%,
            transparent 63%,
            rgba(255,255,255,.025)
        );

    mix-blend-mode:screen;
}

.screen::after{
    content:"";

    position:absolute;

    top:-80px;
    left:-180px;

    width:80px;
    height:390px;

    z-index:16;

    pointer-events:none;

    transform:rotate(25deg);

    background:
        linear-gradient(
            90deg,
            transparent,
            rgba(255,255,255,.08),
            transparent
        );

    filter:blur(2px);

    animation:
        glassReflection
        8s
        ease-in-out
        infinite;
}

@keyframes glassReflection{

    0%{
        left:-180px;
    }

    52%{
        left:370px;
    }

    100%{
        left:370px;
    }
}


/* =========================================================
   SCREEN GRID
   ========================================================= */

.screen-grid{
    position:absolute;

    inset:0;

    background-image:
        linear-gradient(
            rgba(0,242,254,.045) 1px,
            transparent 1px
        ),

        linear-gradient(
            90deg,
            rgba(0,242,254,.045) 1px,
            transparent 1px
        );

    background-size:17px 17px;

    opacity:.42;

    mask-image:
        linear-gradient(
            to bottom,
            black 10%,
            transparent 90%
        );
}

.screen .screen-grid::after{
    content:"";

    position:absolute;

    left:0;
    right:0;
    top:-5%;

    height:1px;

    background:
        linear-gradient(
            90deg,
            transparent,
            rgba(0,242,254,.32),
            transparent
        );

    box-shadow:
        0 0 10px
        var(--cyan);

    animation:
        scanLine
        4s
        linear
        infinite;
}

@keyframes scanLine{

    from{
        top:-5%;
    }

    to{
        top:105%;
    }
}


/* =========================================================
   SCREEN HEADER
   ========================================================= */

.screen-header{
    position:absolute;

    top:11px;
    left:13px;
    right:13px;

    display:flex;

    align-items:center;

    gap:7px;

    z-index:5;

    font:
        700 6px
        Orbitron;

    letter-spacing:1.5px;

    color:#dffcff;
}

.screen-c{
    width:18px;
    height:18px;

    border:
        1px solid
        rgba(0,242,254,.65);

    border-radius:5px;

    display:grid;

    place-items:center;

    color:var(--cyan);

    font:
        900 9px
        Orbitron;

    box-shadow:
        0 0 10px
        rgba(0,242,254,.25);
}

.screen-online{
    margin-left:auto;

    color:var(--green);

    font-size:5px;
}


/* =========================================================
   NETWORK
   ========================================================= */

.network{
    position:absolute;

    left:37px;
    right:37px;
    top:43px;
    bottom:31px;
}

.net-line{
    position:absolute;

    height:1px;

    transform-origin:left;

    background:
        linear-gradient(
            90deg,
            rgba(0,242,254,.55),
            rgba(121,40,202,.08)
        );

    box-shadow:
        0 0 5px
        rgba(0,242,254,.25);
}

.nl1{
    width:93px;
    left:32px;
    top:45px;
    transform:rotate(-20deg);
}

.nl2{
    width:77px;
    left:88px;
    top:48px;
    transform:rotate(28deg);
}

.nl3{
    width:72px;
    left:94px;
    top:77px;
    transform:rotate(-35deg);
}

.nl4{
    width:93px;
    left:103px;
    top:80px;
    transform:rotate(25deg);
}

.nl5{
    width:77px;
    left:144px;
    top:47px;
    transform:rotate(-20deg);
}


/* =========================================================
   NETWORK NODES
   ========================================================= */

.net-node{
    position:absolute;

    width:6px;
    height:6px;

    border-radius:50%;

    background:var(--cyan);

    box-shadow:
        0 0 7px var(--cyan),
        0 0 16px rgba(0,242,254,.6);

    animation:
        nodePulse
        2s
        ease-in-out
        infinite;
}

.net-node.purple{
    background:#bd8cff;

    box-shadow:
        0 0 7px #a855f7,
        0 0 16px rgba(168,85,247,.6);
}

.n1{
    left:30px;
    top:42px;
}

.n2{
    left:88px;
    top:20px;
}

.n3{
    left:90px;
    top:76px;
}

.n4{
    left:158px;
    top:39px;
}

.n5{
    left:169px;
    top:94px;
}

.n6{
    left:218px;
    top:59px;
}

@keyframes nodePulse{

    0%,
    100%{
        transform:scale(.7);
        opacity:.45;
    }

    50%{
        transform:scale(1.7);
        opacity:1;
    }
}


/* =========================================================
   NETWORK CORE
   ========================================================= */

.network-core{
    position:absolute;

    left:50%;
    top:52%;

    transform:
        translate(-50%,-50%);

    width:39px;
    height:39px;

    border-radius:50%;

    display:grid;

    place-items:center;

    background:
        radial-gradient(
            circle,
            rgba(0,242,254,.24),
            rgba(3,8,14,.95) 68%
        );

    border:
        1px solid
        rgba(0,242,254,.68);

    box-shadow:
        0 0 20px
        rgba(0,242,254,.30),

        inset 0 0 15px
        rgba(121,40,202,.27);

    font:
        800 6px
        Orbitron;

    color:white;
}

.network-core::before{
    content:"";

    position:absolute;

    inset:-8px;

    border-radius:50%;

    border:
        1px dashed
        rgba(0,242,254,.27);

    animation:
        spin
        6s
        linear
        infinite;
}


/* =========================================================
   SCREEN FOOTER
   ========================================================= */

.screen-footer{
    position:absolute;

    left:13px;
    right:13px;
    bottom:8px;

    display:flex;

    justify-content:space-between;

    font:
        600 4.5px
        Orbitron;

    letter-spacing:1px;

    color:#4d6574;
}

.screen-footer b{
    color:var(--cyan);
}


/* =========================================================
   LID DETAILS
   ========================================================= */

.lid::after{
    content:"";

    position:absolute;

    width:5px;
    height:5px;

    border-radius:50%;

    left:50%;
    bottom:-3px;

    transform:
        translateX(-50%);

    background:#020406;

    box-shadow:
        0 0 2px
        rgba(255,255,255,.45),

        inset 0 0 2px
        rgba(0,242,254,.2);

    z-index:20;
}


/* =========================================================
   BASE
   ========================================================= */

.base{
    position:absolute;

    left:0;
    top:194px;

    width:400px;
    height:74px;

    border-radius:
        5px
        5px
        24px
        24px;

    background:
        linear-gradient(
            145deg,
            #e1e5e8 0%,
            #a7adb2 13%,
            #686f76 33%,
            #454c52 55%,
            #aeb4b9 79%,
            #656d74 100%
        );

    border:
        1px solid
        rgba(255,255,255,.55);

    box-shadow:
        inset 1px 1px 2px
        rgba(255,255,255,.70),

        inset -2px -5px 8px
        rgba(0,0,0,.40),

        0 17px 38px
        rgba(0,0,0,.58);

    transform:
        perspective(600px)
        rotateX(58deg);

    transform-origin:
        top center;
}

.base::before{
    content:"";

    position:absolute;

    inset:0;

    border-radius:inherit;

    background:
        linear-gradient(
            110deg,
            rgba(255,255,255,.38),
            transparent 17%,
            transparent 72%,
            rgba(255,255,255,.16)
        );

    pointer-events:none;
}

.base::after{
    content:"";

    position:absolute;

    left:65px;
    top:-4px;

    width:270px;
    height:7px;

    border-radius:50%;

    background:
        linear-gradient(
            180deg,
            #1c2227,
            #737a80,
            #1b2025
        );

    box-shadow:
        0 1px 3px
        rgba(0,0,0,.6);
}


/* =========================================================
   KEYBOARD
   ========================================================= */

.keyboard{
    position:absolute;

    left:45px;
    top:12px;

    width:235px;
    height:44px;

    transform:
        skewX(-7deg);

    display:grid;

    grid-template-columns:
        repeat(14,1fr);

    grid-template-rows:
        repeat(4,1fr);

    gap:3px;

    padding:1px;
}

.key{
    display:block;

    border-radius:2px;

    background:
        linear-gradient(
            145deg,
            #3d4449,
            #1b2024
        );

    border:
        1px solid
        rgba(255,255,255,.08);

    box-shadow:
        0 1px 1px
        rgba(0,0,0,.65),

        inset 0 1px 1px
        rgba(255,255,255,.08);

    position:relative;
}

.key::after{
    content:"";

    position:absolute;

    top:1px;
    left:1px;
    right:1px;

    height:1px;

    border-radius:50%;

    background:
        rgba(255,255,255,.10);
}


/* =========================================================
   TRACKPAD
   ========================================================= */

.trackpad{
    position:absolute;

    right:49px;
    top:14px;

    width:75px;
    height:42px;

    border-radius:7px;

    background:
        linear-gradient(
            145deg,
            rgba(220,225,228,.20),
            rgba(70,76,82,.13)
        );

    border:
        1px solid
        rgba(50,56,61,.55);

    box-shadow:
        inset 0 1px 2px
        rgba(255,255,255,.22),

        inset 0 -1px 2px
        rgba(0,0,0,.25);

    transform:
        skewX(-7deg);
}

.trackpad::after{
    content:"";

    position:absolute;

    left:12px;
    right:12px;
    top:3px;

    height:1px;

    background:
        linear-gradient(
            90deg,
            transparent,
            rgba(255,255,255,.18),
            transparent
        );
}


/* =========================================================
   LAPTOP LIGHT
   ========================================================= */

.laptop-light{
    position:absolute;

    left:28px;
    top:263px;

    width:344px;
    height:11px;

    border-radius:
        0 0 20px 20px;

    background:
        linear-gradient(
            180deg,
            #8d959b,
            #3c4349,
            #242a2f
        );

    border:
        1px solid
        rgba(255,255,255,.24);

    box-shadow:
        0 5px 10px
        rgba(0,0,0,.55);

    transform:
        translateZ(12px);
}

.laptop::before{
    content:"";

    position:absolute;

    left:8px;
    top:253px;

    width:383px;
    height:5px;

    border-radius:50%;

    background:
        linear-gradient(
            90deg,
            #4d555c,
            #c7ccd0,
            #5a6268
        );

    opacity:.75;

    transform:
        translateZ(8px);
}

.laptop::after{
    content:"";

    position:absolute;

    left:47px;
    bottom:-15px;

    width:315px;
    height:35px;

    border-radius:50%;

    background:
        rgba(0,0,0,.75);

    filter:blur(17px);

    transform:
        rotateX(72deg);

    z-index:-2;
}


/* =========================================================
   DATA LABELS
   ========================================================= */

.data-label{
    position:absolute;

    z-index:20;

    padding:7px 10px;

    border:
        1px solid
        rgba(0,242,254,.14);

    border-radius:7px;

    background:
        rgba(2,8,15,.48);

    backdrop-filter:blur(9px);

    font:
        600 6px
        Orbitron;

    letter-spacing:1.5px;

    color:#5d8594;

    box-shadow:
        0 0 18px
        rgba(0,242,254,.035);
}

.data-label b{
    display:block;

    margin-top:4px;

    color:var(--cyan);

    font-size:7px;
}

.label-a{
    left:12px;
    top:105px;

    animation:
        labelFloat
        4s
        ease-in-out
        infinite;
}

.label-b{
    right:12px;
    top:142px;

    animation:
        labelFloat
        4.5s
        .8s
        ease-in-out
        infinite;
}

.label-c{
    right:38px;
    bottom:80px;

    animation:
        labelFloat
        5s
        1.2s
        ease-in-out
        infinite;
}

@keyframes labelFloat{
    50%{
        transform:
            translateY(-8px);
    }
}

.label-a::after,
.label-b::after,
.label-c::after{
    content:"";

    position:absolute;

    width:35px;
    height:1px;

    background:
        linear-gradient(
            90deg,
            var(--cyan),
            transparent
        );

    opacity:.25;
}

.label-a::after{
    right:-35px;
    top:50%;
}

.label-b::after{
    left:-35px;
    top:50%;

    transform:
        rotate(180deg);
}

.label-c::after{
    left:-35px;
    top:50%;
}


/* =========================================================
   RESPONSIVE
   ========================================================= */

@media(max-width:900px){

    body{
        overflow:auto;
    }

    .app{
        height:auto;

        min-height:94vh;
    }

    .content{
        grid-template-columns:1fr;
    }

    .login{
        padding:35px;

        order:2;
    }

    .login::after{
        display:none;
    }

    .visual{
        min-height:520px;

        order:1;

        border-bottom:
            1px solid
            rgba(255,255,255,.05);
    }

    .nav{
        padding:0 22px;
    }

    .status{
        display:none;
    }
}

@media(max-width:600px){

    .app{
        width:96vw;

        border-radius:22px;
    }

    .brand-name{
        font-size:11px;
    }

    .visual{
        min-height:450px;
    }

    .laptop-wrap{
        transform:scale(.70);
    }

    .orbits{
        transform:scale(.72);
    }

    .floor{
        transform:
            rotateX(70deg)
            scale(.72);
    }

    .data-label{
        display:none;
    }

    .login{
        padding:30px 24px;
    }

    .loader-title{
        font-size:17px;

        letter-spacing:3px;
    }
}

</style>

</head>


<body>


<!-- =========================================================
     AMBIENT BACKGROUND
     ========================================================= -->

<div class="ambient">

    <div class="grid"></div>

    <div class="particles">

        <i
            class="particle"
            style="
                left:8%;
                top:22%;
                --x:25px;
                --y:-40px;
                --duration:5s
            "
        ></i>

        <i
            class="particle"
            style="
                left:18%;
                top:75%;
                --x:-20px;
                --y:-50px;
                --duration:7s
            "
        ></i>

        <i
            class="particle"
            style="
                left:32%;
                top:15%;
                --x:30px;
                --y:35px;
                --duration:6s
            "
        ></i>

        <i
            class="particle"
            style="
                left:48%;
                top:82%;
                --x:-35px;
                --y:-30px;
                --duration:8s
            "
        ></i>

        <i
            class="particle"
            style="
                left:63%;
                top:18%;
                --x:25px;
                --y:45px;
                --duration:5s
            "
        ></i>

        <i
            class="particle"
            style="
                left:77%;
                top:70%;
                --x:-30px;
                --y:-45px;
                --duration:7s
            "
        ></i>

        <i
            class="particle"
            style="
                left:90%;
                top:32%;
                --x:-25px;
                --y:40px;
                --duration:6s
            "
        ></i>

        <i
            class="particle"
            style="
                left:55%;
                top:48%;
                --x:40px;
                --y:-25px;
                --duration:9s
            "
        ></i>

    </div>

</div>


<!-- =========================================================
     LOADER
     ========================================================= -->

<div id="loader">

    <div class="loader-orbit">

        <div class="loader-ring"></div>
        <div class="loader-ring"></div>
        <div class="loader-ring"></div>

        <div class="loader-core">
            <span>C</span>
        </div>

    </div>


    <div class="loader-title">
        CAMPUS SKILL EXCHANGE
    </div>


    <div class="loader-sub">
        PEER NETWORK ACCESS SYSTEM
    </div>


    <div class="loader-progress">
        <span></span>
    </div>


    <div class="loader-status">

        <span id="loaderStatus">
            INITIALIZING...
        </span>

        <span id="loaderPercent">
            0%
        </span>

    </div>

</div>


<!-- =========================================================
     MAIN APP
     ========================================================= -->

<div class="app">


    <!-- NAVIGATION -->

    <nav class="nav">

        <div class="brand">

            <div class="brand-logo">
                <i class="fa-solid fa-bolt"></i>
            </div>

            <div class="brand-name">
                Campus
                <span>Skill</span>
                Exchange
            </div>

        </div>


        <div class="status">

            <span class="status-dot"></span>

            NETWORK ONLINE

        </div>

    </nav>


    <!-- CONTENT -->

    <div class="content">


        <!-- =================================================
             LOGIN SECTION
             ================================================= -->

        <section class="login">

            <div class="tag">
                AUTHENTICATION NODE
            </div>


            <h1>
                Welcome Back
            </h1>


            <p class="login-description">
                Enter the peer network and connect with students
                who teach, learn and exchange skills.
            </p>


            <?php if ($message !== ""): ?>

                <div class="error">

                    ⚠️

                    <?php
                    echo htmlspecialchars(
                        $message,
                        ENT_QUOTES,
                        "UTF-8"
                    );
                    ?>

                </div>

            <?php endif; ?>


            <form method="POST" id="loginForm">


                <!-- EMAIL -->

                <div class="field">

                    <label>
                        CAMPUS EMAIL
                    </label>

                    <div class="input">

                        <input
                            type="email"
                            name="email"
                            id="emailInput"
                            placeholder="student@university.edu"
                            required
                            autocomplete="email"
                        >

                    </div>

                </div>


                <!-- PASSWORD -->

                <div class="field">

                    <label>
                        PASSWORD
                    </label>

                    <div class="input">

                        <input
                            type="password"
                            id="passwordInput"
                            name="password"
                            placeholder="Enter your password"
                            required
                            autocomplete="current-password"
                        >

                        <i
                            class="fa-solid fa-eye"
                            id="togglePassword"
                        ></i>

                    </div>

                </div>


                <!-- SUBMIT -->

                <button
                    class="submit"
                    id="loginButton"
                    type="submit"
                >

                    ENTER NETWORK
                    <span> →</span>

                </button>

            </form>


            <!-- REGISTER -->

            <div class="register">

                New to the network?

                <a href="register.php">
                    Create Account
                </a>

            </div>

        </section>


        <!-- =================================================
             VISUAL SECTION
             ================================================= -->

        <section
            class="visual"
            id="visualArea"
        >

            <div class="floor"></div>


            <!-- ORBITS -->

            <div class="orbits">

                <div class="orbit o1"></div>
                <div class="orbit o2"></div>
                <div class="orbit o3"></div>

            </div>


            <!-- DATA LABELS -->

            <div class="data-label label-a">

                NODE STATUS

                <b>
                    CONNECTED
                </b>

            </div>


            <div class="data-label label-b">

                ACTIVE PEERS

                <b>
                    128+
                </b>

            </div>


            <div class="data-label label-c">

                SKILL NODES

                <b>
                    24 ONLINE
                </b>

            </div>


            <!-- =================================================
                 LAPTOP
                 ================================================= -->

            <div
                class="laptop-wrap"
                id="laptopWrap"
            >

                <div class="laptop">


                    <!-- LID -->

                    <div class="lid">

                        <div class="screen">

                            <div class="screen-grid"></div>


                            <!-- SCREEN HEADER -->

                            <div class="screen-header">

                                <div class="screen-c">
                                    C
                                </div>

                                CAMPUS / SKILL

                                <div class="screen-online">
                                    ● LIVE
                                </div>

                            </div>


                            <!-- NETWORK -->

                            <div class="network">

                                <i class="net-line nl1"></i>
                                <i class="net-line nl2"></i>
                                <i class="net-line nl3"></i>
                                <i class="net-line nl4"></i>
                                <i class="net-line nl5"></i>


                                <i class="net-node n1"></i>

                                <i class="net-node purple n2"></i>

                                <i class="net-node n3"></i>

                                <i class="net-node purple n4"></i>

                                <i class="net-node n5"></i>

                                <i class="net-node n6"></i>


                                <div class="network-core">
                                    CORE
                                </div>

                            </div>


                            <!-- SCREEN FOOTER -->

                            <div class="screen-footer">

                                <span>
                                    SKILLS
                                    <b>24</b>
                                </span>

                                <span>
                                    PEERS
                                    <b>128</b>
                                </span>

                                <span>
                                    LIVE
                                    <b>●</b>
                                </span>

                            </div>

                        </div>

                    </div>


                    <!-- BASE -->

                    <div class="base">

                        <div class="keyboard">

                            <?php
                            for($i = 1; $i <= 42; $i++):
                            ?>

                                <i class="key"></i>

                            <?php endfor; ?>

                        </div>


                        <div class="trackpad"></div>

                    </div>


                    <div class="laptop-light"></div>

                </div>

            </div>

        </section>

    </div>

</div>


<script>

/* =========================================================
   LOADER
   ========================================================= */

const loaderStatus =
    document.getElementById("loaderStatus");

const loaderPercent =
    document.getElementById("loaderPercent");

const loaderMessages = [

    "INITIALIZING CORE...",

    "CALIBRATING NETWORK...",

    "SYNCING SKILL NODES...",

    "ESTABLISHING PEERS...",

    "SYSTEM READY"

];


let progress = 0;


const loaderInterval = setInterval(() => {

    progress += 2;

    if(progress > 100){

        clearInterval(loaderInterval);

        return;
    }


    loaderPercent.textContent =
        progress + "%";


    if(progress < 25){

        loaderStatus.textContent =
            loaderMessages[0];

    }
    else if(progress < 50){

        loaderStatus.textContent =
            loaderMessages[1];

    }
    else if(progress < 72){

        loaderStatus.textContent =
            loaderMessages[2];

    }
    else if(progress < 90){

        loaderStatus.textContent =
            loaderMessages[3];

    }
    else{

        loaderStatus.textContent =
            loaderMessages[4];

    }

},60);


setTimeout(() => {

    document
        .getElementById("loader")
        .classList
        .add("done");

},3200);


/* =========================================================
   PASSWORD EYE
   ========================================================= */

const toggle =
    document.getElementById("togglePassword");

const password =
    document.getElementById("passwordInput");


toggle.addEventListener("click", () => {

    const type =
        password.type === "password"
            ? "text"
            : "password";

    password.type = type;


    toggle.classList.toggle(
        "fa-eye"
    );

    toggle.classList.toggle(
        "fa-eye-slash"
    );

});


/* =========================================================
   3D LAPTOP MOVEMENT
   ========================================================= */

const visual =
    document.getElementById("visualArea");

const laptopWrap =
    document.getElementById("laptopWrap");


let targetX = 0;
let targetY = 0;

let currentX = 0;
let currentY = 0;


visual.addEventListener(
    "mousemove",
    (event) => {

        const rect =
            visual.getBoundingClientRect();


        const x =
            (event.clientX - rect.left)
            / rect.width;


        const y =
            (event.clientY - rect.top)
            / rect.height;


        targetX =
            (x - .5) * 12;


        targetY =
            (y - .5) * -9;

    }
);


visual.addEventListener(
    "mouseleave",
    () => {

        targetX = 0;
        targetY = 0;

    }
);


function animate3D(){

    currentX +=
        (targetX - currentX) * .045;

    currentY +=
        (targetY - currentY) * .045;


    laptopWrap.style.transform =
        `rotateY(${currentX}deg) rotateX(${currentY}deg)`;


    requestAnimationFrame(animate3D);
}


animate3D();


/* =========================================================
   PARTICLES / NODES
   ========================================================= */

document
    .querySelectorAll(".net-node")
    .forEach((node, index) => {

        node.style.animationDelay =
            (index * .35) + "s";

    });


document
    .querySelectorAll(".particle")
    .forEach((particle, index) => {

        particle.style.animationDelay =
            (index * -.8) + "s";

    });

</script>

</body>

</html>