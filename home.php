<?php

session_start();

require_once "db.php";


/* =========================================
   로그인 확인
========================================= */

if (!isset($_SESSION["user_id"])) {

    header("Location: login.php");
    exit;
}

$userId = (int)$_SESSION["user_id"];


/* =========================================
   사용자 정보
========================================= */

$userSql = "
    SELECT
        id,
        nickname,
        point,
        streak
    FROM users
    WHERE id = ?
    LIMIT 1
";

$userStmt = $conn->prepare($userSql);

if (!$userStmt) {
    die("사용자 정보를 불러오는 중 오류가 발생했습니다.");
}

$userStmt->bind_param(
    "i",
    $userId
);

$userStmt->execute();

$userResult =
    $userStmt->get_result();

$user =
    $userResult->fetch_assoc();

$userStmt->close();


if (!$user) {

    session_unset();
    session_destroy();

    header("Location: login.php");
    exit;
}


/* =========================================
   사용자 출력 데이터
========================================= */

$nickname =
    htmlspecialchars(
        $user["nickname"],
        ENT_QUOTES,
        "UTF-8"
    );

$point =
    (int)$user["point"];

$streak =
    (int)$user["streak"];


/* =========================================
   레벨
   100P = 1레벨
========================================= */

$pointsPerLevel = 100;

$level =
    intdiv(
        $point,
        $pointsPerLevel
    ) + 1;

$currentLevelPoint =
    $point % $pointsPerLevel;

$levelProgress =
    ($currentLevelPoint / $pointsPerLevel)
    * 100;


/* =========================================
   사용자 랭킹
========================================= */

$rankSql = "
    SELECT
        COUNT(*) + 1 AS user_rank
    FROM users
    WHERE point > ?
";

$rankStmt =
    $conn->prepare(
        $rankSql
    );

$userRank = 1;

if ($rankStmt) {

    $rankStmt->bind_param(
        "i",
        $point
    );

    $rankStmt->execute();

    $rankResult =
        $rankStmt->get_result();

    $rankData =
        $rankResult->fetch_assoc();

    $userRank =
        (int)$rankData["user_rank"];

    $rankStmt->close();
}


/* =========================================
   전체 사용자 수
========================================= */

$totalUserSql = "
    SELECT COUNT(*) AS total_users
    FROM users
";

$totalUserResult =
    mysqli_query(
        $conn,
        $totalUserSql
    );

$totalUsers = 0;

if ($totalUserResult) {

    $totalUserData =
        mysqli_fetch_assoc(
            $totalUserResult
        );

    $totalUsers =
        (int)$totalUserData["total_users"];
}


/* =========================================
   오늘 학습한 문제 수

   오늘 완료한 CBT의
   total_questions 합계
========================================= */

$todaySql = "
    SELECT
        COALESCE(
            SUM(total_questions),
            0
        ) AS today_questions

    FROM exams

    WHERE user_id = ?
      AND finished_at IS NOT NULL
      AND DATE(finished_at) = CURDATE()
";

$todayStmt =
    $conn->prepare(
        $todaySql
    );

$todayQuestions = 0;

if ($todayStmt) {

    $todayStmt->bind_param(
        "i",
        $userId
    );

    $todayStmt->execute();

    $todayResult =
        $todayStmt->get_result();

    $todayData =
        $todayResult->fetch_assoc();

    $todayQuestions =
        (int)$todayData["today_questions"];

    $todayStmt->close();
}


/* =========================================
   오늘 목표
========================================= */

$dailyGoal = 20;

$goalProgress = 0;

if ($dailyGoal > 0) {

    $goalProgress =
        min(
            100,
            ($todayQuestions / $dailyGoal)
            * 100
        );
}


/* =========================================
   최근 CBT 기록
========================================= */

$recentSql = "
    SELECT
        c.name AS certificate_name,
        e.score

    FROM exams e

    JOIN certificates c
        ON c.id = e.certificate_id

    WHERE e.user_id = ?
      AND e.finished_at IS NOT NULL

    ORDER BY
        e.finished_at DESC

    LIMIT 1
";

$recentStmt =
    $conn->prepare(
        $recentSql
    );

$recentExam = null;

if ($recentStmt) {

    $recentStmt->bind_param(
        "i",
        $userId
    );

    $recentStmt->execute();

    $recentResult =
        $recentStmt->get_result();

    $recentExam =
        $recentResult->fetch_assoc();

    $recentStmt->close();
}
/* =========================================
   추천 자격증
========================================= */

$certificateSql = "
    SELECT
        d.id AS department_id,
        d.name AS department_name,
        d.icon AS department_icon,

        c.id AS certificate_id,
        c.name AS certificate_name,
        c.description,
        c.difficulty

    FROM department_certificates dc

    JOIN departments d
        ON d.id = dc.department_id

    JOIN certificates c
        ON c.id = dc.certificate_id

    ORDER BY
        c.id ASC,
        d.id ASC
";

$certificateResult =
    mysqli_query(
        $conn,
        $certificateSql
    );


$recommendedCertificates = [];


if ($certificateResult) {

    while (
        $row =
            mysqli_fetch_assoc(
                $certificateResult
            )
    ) {

        $certificateId =
            (int)$row["certificate_id"];


        /*
         * 같은 자격증은 카드 하나만 만들고
         * 추천 학과만 배열에 추가
         */
        if (
            !isset(
                $recommendedCertificates[
                    $certificateId
                ]
            )
        ) {

            $recommendedCertificates[
                $certificateId
            ] = [

                "id" =>
                    $certificateId,

                "name" =>
                    $row["certificate_name"],

                "description" =>
                    $row["description"],

                "difficulty" =>
                    $row["difficulty"],

                "departments" =>
                    []
            ];
        }


        $recommendedCertificates[
            $certificateId
        ]["departments"][] = [

            "id" =>
                (int)$row["department_id"],

            "name" =>
                $row["department_name"],

            "icon" =>
                $row["department_icon"]
        ];
    }
}
?>

<!DOCTYPE html>

<html lang="ko">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        CertHub
    </title>


    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@400;500;700;800&display=swap"
        rel="stylesheet"
    >


    <script
        src="js/main.js"
        defer
    ></script>

</head>


<body>



<?php include "includes/header.php"; ?>



<!-- ========================================
     관리자 접근
========================================= -->

<?php if (
    isset($_SESSION["role"])
    &&
    $_SESSION["role"] === "admin"
): ?>

<section class="admin-access-bar">

    <div>

        <span>
            🛠 관리자 계정으로 접속 중입니다.
        </span>

        <a href="admin/dashboard.php">
            관리자 대시보드 이동 →
        </a>

    </div>

</section>

<?php endif; ?>



<!-- ========================================
     HERO
========================================= -->

<section class="hero">


    <div class="hero-left">


        <span class="badge">

            🚀 인천전자마이스터고 학생들을 위한
            자격증 · 취업 플랫폼

        </span>


        <h1>

            자격증부터 취업까지,<br>

            한 곳에서 준비하세요.

        </h1>


        <p>

            학과별 추천 자격증과 진로를 확인하고,<br>

            CBT 문제풀이를 통해 실력을 키워보세요.

        </p>


        <div class="hero-buttons">


            <button
                type="button"
                onclick="location.href='exam.php'"
            >

                🎯 CBT 시작하기

            </button>


            <button
                type="button"
                class="white-btn"
                onclick="location.href='information.php'"
            >

                🎓 학과 정보 보기

            </button>


        </div>


    </div>



    <div class="hero-right">


        <div class="floating-card card1">
            💻 SQLD
        </div>


        <div class="floating-card card2">
            🌐 Network
        </div>


        <div class="floating-card card3">
            ☁ Linux
        </div>


        <div class="main-circle">

            <h2>
                📚
            </h2>

            <h3>
                CertHub
            </h3>

            <p>
                <?= $nickname ?>님 오늘도 성장 중
            </p>

        </div>


    </div>


</section>



<!-- ========================================
     사용자 대시보드
========================================= -->

<section class="dashboard">


    <!-- Point -->

    <div class="stat-card">

        <div class="stat-icon">
            ⭐
        </div>

        <h3>
            Point
        </h3>

        <strong>
            <?= number_format($point) ?>P
        </strong>

        <p>
            학습 보상
        </p>

    </div>



    <!-- Level -->

    <div class="stat-card">

        <div class="stat-icon">
            🔥
        </div>

        <h3>
            Level
        </h3>

        <strong>
            Lv.<?= $level ?>
        </strong>

        <p>
            다음 레벨까지
            <?= $currentLevelPoint ?>/100P
        </p>

    </div>



    <!-- Ranking -->

    <div
        class="stat-card"
        onclick="location.href='ranking.php'"
        style="cursor:pointer;"
    >

        <div class="stat-icon">
            🏆
        </div>

        <h3>
            Ranking
        </h3>

        <strong>
            <?= $userRank ?>위
        </strong>

        <p>
            전체 <?= number_format($totalUsers) ?>명
        </p>

    </div>



    <!-- 오늘 학습 -->

    <div
        class="stat-card"
        onclick="location.href='exam.php'"
        style="cursor:pointer;"
    >

        <div class="stat-icon">
            📚
        </div>

        <h3>
            오늘 학습
        </h3>

        <strong>
            <?= $todayQuestions ?>문제
        </strong>

        <p>
            목표 <?= $dailyGoal ?>문제
        </p>

    </div>


</section>



<!-- ========================================
     학과별 로드맵
========================================= -->

<section class="department">


    <div class="section-title">

        <h2>
            🎓 학과별 추천 로드맵
        </h2>

        <p>
            나의 학과에 맞는 자격증과 취업 분야를 확인하세요.
        </p>

    </div>



    <div class="department-grid">


        <!-- 정보통신과 -->

        <div
            class="department-card"
            onclick="location.href='information.php?department_id=1'"
        >

            <div class="icon">
                📡
            </div>

            <h3>
                정보통신과
            </h3>

            <p>
                네트워크 · 서버 · 백엔드 · 금융IT
            </p>

            <span>
                자격증 · 진로 보기 →
            </span>

        </div>



        <!-- 전자제어과 -->

        <div
            class="department-card"
            onclick="location.href='information.php?department_id=2'"
        >

            <div class="icon">
                ⚙️
            </div>

            <h3>
                전자제어과
            </h3>

            <p>
                제어 · 자동화 · PLC · 임베디드
            </p>

            <span>
                자격증 · 진로 보기 →
            </span>

        </div>



        <!-- 인공지능전자과 -->

        <div
            class="department-card"
            onclick="location.href='information.php?department_id=3'"
        >

            <div class="icon">
                🤖
            </div>

            <h3>
                인공지능전자과
            </h3>

            <p>
                인공지능 · IoT · 데이터 · 임베디드
            </p>

            <span>
                자격증 · 진로 보기 →
            </span>

        </div>



        <!-- 전자회로과 -->

        <div
            class="department-card"
            onclick="location.href='information.php?department_id=4'"
        >

            <div class="icon">
                🔧
            </div>

            <h3>
                전자회로과
            </h3>

            <p>
                전자회로 · PCB · 반도체 · 전자기기
            </p>

            <span>
                자격증 · 진로 보기 →
            </span>

        </div>


    </div>


</section>



<!-- ========================================
     주요 기능
========================================= -->

<section class="job-section">


    <div class="section-title">

        <h2>
            🚀 CertHub 주요 기능
        </h2>

        <p>
            자격증 준비부터 학습 기록까지 한 곳에서 관리하세요.
        </p>

    </div>



    <div class="job-grid">


        <!-- CBT -->

        <div
            class="job-card"
            onclick="location.href='exam.php'"
            style="cursor:pointer;"
        >

            <div class="job-icon">
                🎯
            </div>

            <h3>
                CBT 시험
            </h3>

            <p>
                학과별 자격증<br>
                실전 문제풀이<br>
                자동 채점
            </p>

            <div class="company">
                시험 시작하기 →
            </div>

        </div>



        <!-- 오답노트 -->

        <div
            class="job-card"
            onclick="location.href='wrong_note.php'"
            style="cursor:pointer;"
        >

            <div class="job-icon">
                📒
            </div>

            <h3>
                오답노트
            </h3>

            <p>
                틀린 문제 저장<br>
                다시 풀기<br>
                취약점 복습
            </p>

            <div class="company">
                오답 확인하기 →
            </div>

        </div>



        <!-- 랭킹 -->

        <div
            class="job-card"
            onclick="location.href='ranking.php'"
            style="cursor:pointer;"
        >

            <div class="job-icon">
                🏆
            </div>

            <h3>
                학습 랭킹
            </h3>

            <p>
                포인트 경쟁<br>
                레벨 성장<br>
                연속 학습
            </p>

            <div class="company">
                현재 <?= $userRank ?>위
            </div>

        </div>



        <!-- 마이페이지 -->

        <div
            class="job-card"
            onclick="location.href='mypage.php'"
            style="cursor:pointer;"
        >

            <div class="job-icon">
                👤
            </div>

            <h3>
                마이페이지
            </h3>

            <p>
                시험 기록<br>
                학습 통계<br>
                계정 관리
            </p>

            <div class="company">
                내 기록 확인 →
            </div>

        </div>


    </div>


</section>



<!-- ========================================
     추천 자격증
========================================= -->

<section class="certificate-section">

    <div class="section-title certificate-title">

        <span class="section-eyebrow">
            CERTIFICATE ROADMAP
        </span>

        <h2>
            🔥 추천 자격증
        </h2>

        <p>
            학과를 선택하고 내 진로에 맞는 자격증을 확인해보세요.
        </p>

    </div>



    <!-- =================================
         학과 필터
    ================================== -->

    <div class="certificate-filter">

        <button
            type="button"
            class="certificate-filter-btn active"
            data-department="all"
        >
            ✨ 전체
        </button>


        <?php foreach (
            $certificateDepartments
            as $department
        ): ?>

            <button
                type="button"
                class="certificate-filter-btn"
                data-department="<?= (int)$department["id"] ?>"
            >

                <?= htmlspecialchars(
                    $department["icon"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

                <?= htmlspecialchars(
                    $department["name"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

            </button>

        <?php endforeach; ?>

    </div>



    <!-- =================================
         Slider
    ================================== -->

    <div class="certificate-slider-wrap">


        <button
    type="button"
    class="cert-nav cert-prev-btn"
    aria-label="이전 자격증"
>
    <span class="cert-nav-icon">‹</span>
</button>



        <div class="certificate-slider-box">

            <div class="certificate-slider-track">


                <?php foreach (
                    $recommendedCertificates
                    as $certificate
                ): ?>


                    <?php

                    $departmentIds = [];

                    foreach (
                        $certificate["departments"]
                        as $department
                    ) {

                        $departmentIds[] =
                            (int)$department["id"];
                    }


                    /*
                     * CBT 이동 시
                     * 첫 번째 추천 학과를 기본 학과로 사용
                     */
                    $firstDepartmentId =
                        !empty($departmentIds)
                            ? $departmentIds[0]
                            : 1;


                    $difficultyLabel =
                        match (
                            $certificate["difficulty"]
                        ) {

                            "easy" =>
                                "입문",

                            "normal" =>
                                "보통",

                            "hard" =>
                                "도전",

                            default =>
                                "추천"
                        };

                    ?>


                    <article
                        class="cert-card modern"
                        data-departments="<?= implode(",", $departmentIds) ?>"
                        onclick="location.href='exam.php?department_id=<?= $firstDepartmentId ?>&certificate_id=<?= (int)$certificate["id"] ?>'"
                    >


                        <div class="cert-top">


                            <span class="cert-badge">

                                <?= htmlspecialchars(
                                    $difficultyLabel,
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </span>


                            <span class="cert-id">

                                CERT
                                <?= str_pad(
                                    (string)$certificate["id"],
                                    2,
                                    "0",
                                    STR_PAD_LEFT
                                ) ?>

                            </span>


                        </div>



                        <div class="cert-symbol">

                            📘

                        </div>



                        <h3>

                            <?= htmlspecialchars(
                                $certificate["name"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </h3>



                        <p class="cert-desc">

                            <?= htmlspecialchars(
                                $certificate["description"]
                                ?: "자격증 정보를 확인하고 CBT 문제풀이에 도전해보세요.",
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>

                        </p>



                        <div class="cert-meta">


                            <?php foreach (
                                $certificate["departments"]
                                as $department
                            ): ?>

                                <span>

                                    <?= htmlspecialchars(
                                        $department["icon"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                    <?= htmlspecialchars(
                                        $department["name"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </span>

                            <?php endforeach; ?>


                        </div>



                        <div class="cert-card-footer">

                            <span>
                                CBT 문제풀이
                            </span>

                            <strong>
                                시작하기 →
                            </strong>

                        </div>


                    </article>


                <?php endforeach; ?>


            </div>

        </div>



        <button
    type="button"
    class="cert-nav cert-next-btn"
    aria-label="다음 자격증"
>
    <span class="cert-nav-icon">›</span>
</button>


    </div>



    <!-- =================================
         Slider Indicator
    ================================== -->

    <div class="certificate-slider-status">

        <span class="certificate-slider-current">
            1
        </span>

        <span>
            /
        </span>

        <span class="certificate-slider-total">
            <?= count($recommendedCertificates) ?>
        </span>

    </div>


</section>


<!-- ========================================
     오늘 학습 목표
========================================= -->

<section class="goal">


    <h2>
        🎯 오늘의 학습 목표
    </h2>


    <div class="progress">

        <div
            style="width: <?= $goalProgress ?>%;"
        ></div>

    </div>


    <?php if ($todayQuestions >= $dailyGoal): ?>

        <p>
            🎉 오늘 목표를 달성했습니다!
            <?= $todayQuestions ?>문제를 풀었어요.
        </p>

    <?php else: ?>

        <p>

            오늘 <?= $todayQuestions ?>문제 완료 ·

            목표까지
            <?= $dailyGoal - $todayQuestions ?>문제 남았습니다.

        </p>

    <?php endif; ?>


    <div class="hero-buttons">

        <button
            type="button"
            onclick="location.href='exam.php'"
        >
            문제 풀러 가기
        </button>

        <?php if ($recentExam): ?>

            <button
                type="button"
                class="white-btn"
                onclick="location.href='mypage.php'"
            >

                최근 기록:
                <?= htmlspecialchars(
                    $recentExam["certificate_name"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

                <?= (int)$recentExam["score"] ?>점

            </button>

        <?php endif; ?>

    </div>


</section>



<?php include "includes/footer.php"; ?>



<div
    class="page-floating-nav"
    id="pageFloatingNav"
>

    <div class="floating-nav-label">
        PAGE
    </div>


    <button
        type="button"
        class="floating-nav-btn floating-top-btn"
        onclick="goTop()"
        aria-label="페이지 맨 위로"
    >

        <span class="floating-nav-icon">
            ↑
        </span>

        <span class="floating-nav-text">
            TOP
        </span>

    </button>


    <div class="floating-nav-line">
        <div
            class="floating-nav-progress"
            id="floatingNavProgress"
        ></div>
    </div>


    <button
        type="button"
        class="floating-nav-btn floating-bottom-btn"
        onclick="goBottom()"
        aria-label="페이지 맨 아래로"
    >

        <span class="floating-nav-text">
            END
        </span>

        <span class="floating-nav-icon">
            ↓
        </span>

    </button>

</div>


</body>

</html>