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
$message = ""; 
 
 
/* ========================= 
   SEND EXCHANGE REQUEST 
   ========================= */ 
 
if ($_SERVER["REQUEST_METHOD"] === "POST") { 
 
    $receiver_id = (int) ($_POST["receiver_id"] ?? 0); 
 
    if ($receiver_id <= 0 || $receiver_id === $student_id) { 
 
        $message = "Invalid student selected."; 
 
    } else { 
 
        $check = $conn->prepare( 
            "SELECT request_id 
             FROM exchange_request 
             WHERE sender_id = ? 
             AND receiver_id = ? 
             AND status = 'Pending'" 
        ); 
 
        $check->bind_param( 
            "ii", 
            $student_id, 
            $receiver_id 
        ); 
 
        $check->execute(); 
 
        $check_result = $check->get_result(); 
 
        if ($check_result->num_rows > 0) { 
 
            $message = 
                "You already have a pending request to this student."; 
 
        } else { 
 
            $stmt_request = $conn->prepare( 
                "INSERT INTO exchange_request 
                (sender_id, receiver_id, status) 
                VALUES (?, ?, 'Pending')" 
            ); 
 
            $stmt_request->bind_param( 
                "ii", 
                $student_id, 
                $receiver_id 
            ); 
 
            if ($stmt_request->execute()) { 
 
                $message = 
                    "Exchange request sent successfully!"; 
 
            } else { 
 
                $message = 
                    "Error sending request."; 
 
            } 
 
            $stmt_request->close(); 
        } 
 
        $check->close(); 
    } 
} 
 
 
/* ========================= 
   SEARCH 
   ========================= */ 
 
$search = ""; 
 
if (isset($_GET["search"])) { 
    $search = trim($_GET["search"]); 
} 
 
 
/* ========================= 
   GET OTHER STUDENTS' SKILLS 
   ========================= */ 
 
$sql = " 
    SELECT 
        s.student_id, 
        s.full_name, 
        d.department_name, 
        sk.skill_name, 
        sl.level_name, 
        ss.is_teachable,
        ss.is_learnable
    FROM Student_Skill ss 
 
    INNER JOIN Student s 
        ON ss.student_id = s.student_id 
 
    INNER JOIN Skill sk 
        ON ss.skill_id = sk.skill_id 
 
    INNER JOIN Skill_Level sl 
        ON ss.level_id = sl.level_id 
 
    LEFT JOIN Department_Directory d 
        ON s.department_id = d.department_id 
 
    WHERE s.student_id != ? 
"; 
 
 
if ($search !== "") { 
 
    $sql .= " 
        AND ( 
            sk.skill_name LIKE ? 
            OR s.full_name LIKE ? 
            OR d.department_name LIKE ? 
        ) 
    "; 
} 
 
 
$sql .= " 
    ORDER BY sk.skill_name, s.full_name 
"; 
 
 
$stmt = $conn->prepare($sql); 
 
 
if ($search !== "") { 
 
    $search_value = "%" . $search . "%"; 
 
    $stmt->bind_param( 
        "isss", 
        $student_id, 
        $search_value, 
        $search_value, 
        $search_value 
    ); 
 
} else { 
 
    $stmt->bind_param( 
        "i", 
        $student_id 
    ); 
} 
 
 
$stmt->execute(); 
 
$result = $stmt->get_result(); 
 
?> 
 
 
<!DOCTYPE html> 
 
<html lang="en"> 
 
<head> 
 
<meta charset="UTF-8"> 
 
<meta 
    name="viewport" 
    content="width=device-width, initial-scale=1.0" 
> 
 
 
<title>Find Skills • Campus Skill Exchange</title> 
 
 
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
 
    min-height: 100vh; 
 
    font-family: 
        "Segoe UI", 
        Arial, 
        sans-serif; 
 
    color: #ffffff; 
 
    background: 
        radial-gradient( 
            circle at 10% 15%, 
            rgba(0, 255, 255, 0.12), 
            transparent 28% 
        ), 
        radial-gradient( 
            circle at 90% 85%, 
            rgba(124, 58, 237, 0.14), 
            transparent 30% 
        ), 
        linear-gradient( 
            135deg, 
            #040713, 
            #091125 50%, 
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
 
    width: 350px; 
    height: 350px; 
 
    top: -150px; 
    right: -100px; 
 
    border-radius: 50%; 
 
    background: 
        rgba(98, 246, 255, 0.09); 
 
    filter: blur(90px); 
 
    pointer-events: none; 
} 
 
body::after { 
 
    content: ""; 
 
    position: fixed; 
 
    width: 350px; 
    height: 350px; 
 
    bottom: -170px; 
    left: -100px; 
 
    border-radius: 50%; 
 
    background: 
        rgba(124, 58, 237, 0.10); 
 
    filter: blur(90px); 
 
    pointer-events: none; 
} 
 
 
/* ========================= 
   CONTAINER 
   ========================= */ 
 
.container { 
 
    width: 92%; 
 
    max-width: 1250px; 
 
    margin: auto; 
 
    padding: 
        28px 0 60px; 
 
    position: relative; 
 
    z-index: 1; 
} 
 
 
/* ========================= 
   NAVBAR 
   ========================= */ 
 
.navbar { 
 
    display: flex; 
 
    align-items: center; 
 
    justify-content: space-between; 
 
    padding: 
        17px 22px; 
 
    margin-bottom: 25px; 
 
    border: 
        1px solid rgba(255,255,255,0.09); 
 
    border-radius: 18px; 
 
    background: 
        rgba(255,255,255,0.045); 
 
    backdrop-filter: 
        blur(18px); 
 
    box-shadow: 
        0 15px 50px rgba(0,0,0,0.25); 
} 
 
 
.logo { 
 
    font-size: 19px; 
 
    font-weight: 800; 
 
    letter-spacing: 0.6px; 
} 
 
 
.logo span { 
 
    color: #62f6ff; 
 
    text-shadow: 
        0 0 18px rgba(98,246,255,0.35); 
} 
 
 
.back { 
 
    text-decoration: none; 
 
    color: #b8c4df; 
 
    padding: 
        9px 15px; 
 
    border-radius: 10px; 
 
    border: 
        1px solid rgba(255,255,255,0.10); 
 
    background: 
        rgba(255,255,255,0.04); 
 
    transition: 0.25s; 
} 
 
 
.back:hover { 
 
    color: white; 
 
    background: 
        rgba(255,255,255,0.09); 
 
    transform: 
        translateY(-2px); 
} 
 
 
/* ========================= 
   HERO 
   ========================= */ 
 
.hero { 
 
    padding: 
        35px; 
 
    border-radius: 25px; 
 
    border: 
        1px solid rgba(255,255,255,0.09); 
 
    background: 
        linear-gradient( 
            135deg, 
            rgba(255,255,255,0.07), 
            rgba(255,255,255,0.025) 
        ); 
 
    backdrop-filter: 
        blur(20px); 
 
    box-shadow: 
        0 20px 70px rgba(0,0,0,0.30); 
 
    margin-bottom: 22px; 
} 
 
 
.tag { 
 
    display: inline-block; 
 
    padding: 
        6px 12px; 
 
    border-radius: 50px; 
 
    font-size: 11px; 
 
    letter-spacing: 1.2px; 
 
    color: #7ff8ff; 
 
    background: 
        rgba(98,246,255,0.07); 
 
    border: 
        1px solid rgba(98,246,255,0.18); 
 
    margin-bottom: 15px; 
} 
 
 
.hero h1 { 
 
    font-size: 
        clamp(30px, 4vw, 48px); 
 
    letter-spacing: 
        -1px; 
 
    margin-bottom: 10px; 
} 
 
 
.hero h1 span { 
 
    color: #62f6ff; 
 
    text-shadow: 
        0 0 25px rgba(98,246,255,0.25); 
} 
 
 
.hero p { 
 
    color: #8995b3; 
 
    font-size: 14px; 
 
    line-height: 1.7; 
 
    max-width: 650px; 
} 
 
 
/* ========================= 
   MESSAGE 
   ========================= */ 
 
.message { 
 
    margin-bottom: 22px; 
 
    padding: 
        15px 18px; 
 
    border-radius: 14px; 
 
    color: #bfffff; 
 
    background: 
        rgba(98,246,255,0.07); 
 
    border: 
        1px solid rgba(98,246,255,0.18); 
 
    box-shadow: 
        0 10px 30px rgba(0,0,0,0.15); 
} 
 
 
/* ========================= 
   SEARCH PANEL 
   ========================= */ 
 
.search-panel { 
 
    padding: 
        22px; 
 
    margin-bottom: 25px; 
 
    border-radius: 20px; 
 
    background: 
        rgba(255,255,255,0.045); 
 
    border: 
        1px solid rgba(255,255,255,0.08); 
 
    backdrop-filter: 
        blur(16px); 
} 
 
 
.search-title { 
 
    font-size: 14px; 
 
    font-weight: 700; 
 
    margin-bottom: 13px; 
 
    color: #dce5ff; 
} 
 
 
.search-box { 
 
    display: flex; 
 
    gap: 10px; 
} 
 
 
.search-box input { 
 
    flex: 1; 
 
    padding: 
        13px 16px; 
 
    border-radius: 12px; 
 
    border: 
        1px solid rgba(255,255,255,0.10); 
 
    outline: none; 
 
    color: white; 
 
    background: 
        rgba(0,0,0,0.20); 
 
    font-size: 14px; 
 
    transition: 0.25s; 
} 
 
 
.search-box input::placeholder { 
 
    color: #69758f; 
} 
 
 
.search-box input:focus { 
 
    border-color: 
        rgba(98,246,255,0.45); 
 
    box-shadow: 
        0 0 0 3px rgba(98,246,255,0.06); 
} 
 
 
.search-btn { 
 
    padding: 
        0 22px; 
 
    border: none; 
 
    border-radius: 12px; 
 
    cursor: pointer; 
 
    color: #041016; 
 
    background: 
        #62f6ff; 
 
    font-weight: 800; 
 
    transition: 0.25s; 
} 
 
 
.search-btn:hover { 
 
    transform: 
        translateY(-2px); 
 
    box-shadow: 
        0 8px 25px rgba(98,246,255,0.20); 
} 
 
 
.clear { 
 
    display: inline-block; 
 
    margin-top: 12px; 
 
    color: #6f7d9e; 
 
    text-decoration: none; 
 
    font-size: 12px; 
} 
 
 
.clear:hover { 
 
    color: #62f6ff; 
} 
 
 
/* ========================= 
   SECTION TITLE 
   ========================= */ 
 
.section-title { 
 
    display: flex; 
 
    align-items: end; 
 
    justify-content: space-between; 
 
    margin: 
        30px 0 16px; 
} 
 
 
.section-title h2 { 
 
    font-size: 22px; 
} 
 
 
.section-title p { 
 
    color: #65718e; 
 
    font-size: 12px; 
} 
 
 
/* ========================= 
   SKILL GRID 
   ========================= */ 
 
.skills-grid { 
 
    display: grid; 
 
    grid-template-columns: 
        repeat(3, 1fr); 
 
    gap: 17px; 
} 
 
 
/* ========================= 
   STUDENT CARD 
   ========================= */ 
 
.student-card { 
 
    padding: 
        22px; 
 
    border-radius: 20px; 
 
    border: 
        1px solid rgba(255,255,255,0.08); 
 
    background: 
        rgba(255,255,255,0.045); 
 
    backdrop-filter: 
        blur(15px); 
 
    transition: 
        0.3s ease; 
 
    position: relative; 
 
    overflow: hidden; 
} 
 
 
.student-card::after { 
 
    content: ""; 
 
    position: absolute; 
 
    width: 110px; 
    height: 110px; 
 
    right: -45px; 
    bottom: -45px; 
 
    border-radius: 50%; 
 
    background: 
        rgba(98,246,255,0.06); 
 
    filter: 
        blur(20px); 
 
    pointer-events: none; 
} 
 
 
.student-card:hover { 
 
    transform: 
        translateY(-6px); 
 
    border-color: 
        rgba(98,246,255,0.25); 
 
    background: 
        rgba(255,255,255,0.065); 
 
    box-shadow: 
        0 18px 45px rgba(0,0,0,0.25); 
} 
 
 
/* ========================= 
   STUDENT TOP 
   ========================= */ 
 
.student-top { 
 
    display: flex; 
 
    align-items: center; 
 
    gap: 13px; 
 
    margin-bottom: 18px; 
} 
 
 
.avatar { 
 
    width: 45px; 
    height: 45px; 
 
    flex-shrink: 0; 
 
    display: flex; 
 
    align-items: center; 
 
    justify-content: center; 
 
    border-radius: 14px; 
 
    font-weight: 800; 
 
    color: #071218; 
 
    background: 
        #62f6ff; 
 
    box-shadow: 
        0 0 20px rgba(98,246,255,0.14); 
} 
 
 
.student-name { 
 
    font-size: 15px; 
 
    font-weight: 750; 
} 
 
 
.department { 
 
    margin-top: 3px; 
 
    font-size: 11px; 
 
    color: #73809f; 
 
    line-height: 1.4; 
} 
 
 
/* ========================= 
   SKILL INFO 
   ========================= */ 
 
.skill-name { 
 
    font-size: 19px; 
 
    font-weight: 750; 
 
    margin-bottom: 12px; 
} 
 
 
.details { 
 
    display: flex; 
 
    flex-wrap: wrap; 
 
    gap: 7px; 
 
    margin-bottom: 18px; 
} 
 
 
.pill { 
 
    padding: 
        6px 9px; 
 
    border-radius: 8px; 
 
    font-size: 10px; 
 
    color: #aebbd7; 
 
    background: 
        rgba(255,255,255,0.055); 
 
    border: 
        1px solid rgba(255,255,255,0.07); 
} 
 
 
.type-teach { 
 
    color: #82f8ff; 
 
    border-color: 
        rgba(98,246,255,0.15); 
 
    background: 
        rgba(98,246,255,0.06); 
} 
 
 
.type-learn { 
 
    color: #c3a5ff; 
 
    border-color: 
        rgba(167,139,250,0.15); 
 
    background: 
        rgba(167,139,250,0.06); 
} 
 
 
/* ========================= 
   REQUEST BUTTON 
   ========================= */ 
 
.request-form { 
 
    position: relative; 
 
    z-index: 2; 
} 
 
 
.request-btn { 
 
    width: 100%; 
 
    padding: 
        11px; 
 
    border: none; 
 
    border-radius: 11px; 
 
    cursor: pointer; 
 
    font-size: 12px; 
 
    font-weight: 800; 
 
    color: #061117; 
 
    background: 
        #62f6ff; 
 
    transition: 
        0.25s ease; 
} 
 
 
.request-btn:hover { 
 
    transform: 
        translateY(-2px); 
 
    box-shadow: 
        0 8px 25px rgba(98,246,255,0.20); 
} 
 
 
/* ========================= 
   EMPTY STATE 
   ========================= */ 
 
.empty { 
 
    padding: 
        55px 20px; 
 
    text-align: center; 
 
    border-radius: 20px; 
 
    background: 
        rgba(255,255,255,0.035); 
 
    border: 
        1px solid rgba(255,255,255,0.07); 
} 
 
 
.empty-icon { 
 
    font-size: 35px; 
 
    margin-bottom: 12px; 
} 
 
 
.empty h3 { 
 
    margin-bottom: 7px; 
} 
 
 
.empty p { 
 
    color: #6f7b98; 
 
    font-size: 13px; 
} 
 
 
/* ========================= 
   FOOTER 
   ========================= */ 
 
.footer { 
 
    margin-top: 45px; 
 
    text-align: center; 
 
    color: #4f5a74; 
 
    font-size: 11px; 
 
    letter-spacing: 0.5px; 
} 
 
 
/* ========================= 
   RESPONSIVE 
   ========================= */ 
 
@media (max-width: 1000px) { 
 
    .skills-grid { 
 
        grid-template-columns: 
            repeat(2, 1fr); 
    } 
} 
 
 
@media (max-width: 650px) { 
 
    .container { 
 
        width: 94%; 
    } 
 
    .hero { 
 
        padding: 25px; 
    } 
 
    .search-box { 
 
        flex-direction: column; 
    } 
 
    .search-btn { 
 
        padding: 13px; 
    } 
 
    .skills-grid { 
 
        grid-template-columns: 
            1fr; 
    } 
 
    .navbar { 
 
        padding: 14px 16px; 
    } 
 
    .logo { 
 
        font-size: 15px; 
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
            href="dashboard.php" 
            class="back" 
        > 
            ← Dashboard 
        </a> 
 
    </div> 
 
 
    <!-- ========================= 
         HERO 
         ========================= --> 
 
    <section class="hero"> 
 
        <div class="tag"> 
            SKILL DISCOVERY 
        </div> 
 
        <h1> 
            Find Your 
            <span>Skill Partner</span> 
        </h1> 
 
        <p> 
            Discover talented students across your campus, 
            find the skills you need, and start a meaningful 
            knowledge exchange. 
        </p> 
 
    </section> 
 
 
    <!-- ========================= 
         MESSAGE 
         ========================= --> 
 
    <?php if ($message !== ""): ?> 
 
        <div class="message"> 
 
            ✓ 
            <?php 
            echo htmlspecialchars($message); 
            ?> 
 
        </div> 
 
    <?php endif; ?> 
 
 
    <!-- ========================= 
         SEARCH 
         ========================= --> 
 
    <div class="search-panel"> 
 
        <div class="search-title"> 
            🔎 Search Students & Skills 
        </div> 
 
        <form 
            method="GET" 
            class="search-box" 
        > 
 
            <input 
                type="text" 
                name="search" 
                placeholder="Search skill, student or department..." 
                value="<?php 
                    echo htmlspecialchars($search); 
                ?>" 
            > 
 
            <button 
                type="submit" 
                class="search-btn" 
            > 
                Search 
            </button> 
 
        </form> 
 
 
        <?php if ($search !== ""): ?> 
 
            <a 
                href="find_skills.php" 
                class="clear" 
            > 
                ✕ Clear search 
            </a> 
 
        <?php endif; ?> 
 
    </div> 
 
 
    <!-- ========================= 
         RESULTS HEADER 
         ========================= --> 
 
    <div class="section-title"> 
 
        <div> 
 
            <h2> 
                Available Skills 
            </h2> 
 
            <p> 
                Students ready to share knowledge 
            </p> 
 
        </div> 
 
    </div> 
 
 
    <!-- ========================= 
         RESULTS 
         ========================= --> 
 
    <?php if ($result->num_rows === 0): ?> 
 
        <div class="empty"> 
 
            <div class="empty-icon"> 
                🔍 
            </div> 
 
            <h3> 
                No skills found 
            </h3> 
 
            <p> 
                Try searching for another skill, 
                student or department. 
            </p> 
 
        </div> 
 
    <?php else: ?> 
 
        <div class="skills-grid"> 
 
 
            <?php while ($row = $result->fetch_assoc()): ?> 
 
 
                <div class="student-card"> 
 
 
                    <!-- STUDENT --> 
 
                    <div class="student-top"> 
 
                        <div class="avatar"> 
 
                            <?php 
                            echo strtoupper( 
                                substr( 
                                    $row["full_name"], 
                                    0, 
                                    1 
                                ) 
                            ); 
                            ?> 
 
                        </div> 
 
 
                        <div> 
 
                            <div class="student-name"> 
 
                                <?php 
                                echo htmlspecialchars( 
                                    $row["full_name"] 
                                ); 
                                ?> 
 
                            </div> 
 
                            <div class="department"> 
 
                                <?php 
                                echo htmlspecialchars( 
                                    $row["department_name"] 
                                ); 
                                ?> 
 
                            </div> 
 
                        </div> 
 
                    </div> 
 
 
                    <!-- SKILL --> 
 
                    <div class="skill-name"> 
 
                        <?php 
                        echo htmlspecialchars( 
                            $row["skill_name"] 
                        ); 
                        ?> 
 
                    </div> 
 
 
                    <!-- DETAILS --> 
 
                    <div class="details"> 
 
                        <span class="pill"> 
 
                            Level: 
                            <?php 
                            echo htmlspecialchars( 
                                $row["level_name"] 
                            ); 
                            ?> 
 
                        </span> 
 
 
                        <?php if ((int)$row["is_teachable"] === 1): ?> 
 
                            <span class="pill type-teach"> 
                                ✦ Can Teach 
                            </span> 
 
                        <?php endif; ?> 
 
 
                        <?php if ((int)$row["is_learnable"] === 1): ?> 
 
                            <span class="pill type-learn"> 
                                ◇ Wants to Learn 
                            </span> 
 
                        <?php endif; ?> 
 
                    </div> 
 
 
                    <!-- REQUEST --> 
 
                    <form 
                        method="POST" 
                        class="request-form" 
                    > 
 
                        <input 
                            type="hidden" 
                            name="receiver_id" 
                            value="<?php 
                                echo htmlspecialchars( 
                                    $row["student_id"] 
                                ); 
                            ?>" 
                        > 
 
 
                        <button 
                            type="submit" 
                            class="request-btn" 
                        > 
                            Send Exchange Request → 
                        </button> 
 
                    </form> 
 
 
                </div> 
 
 
            <?php endwhile; ?> 
 
 
        </div> 
 
    <?php endif; ?> 
 
 
    <!-- ========================= 
         FOOTER 
         ========================= --> 
 
    <div class="footer"> 
 
        Campus Skill Exchange 
        &nbsp;•&nbsp; 
        Discover • Exchange • Grow 
 
    </div> 
 
 
</div> 
 
 
</body> 
 
</html> 
 
 
<?php 
 
$stmt->close(); 
 
?>