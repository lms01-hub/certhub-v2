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
   CSRF 토큰
========================================= */

if (empty($_SESSION["csrf_token"])) {

    $_SESSION["csrf_token"] =
        bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];


/* =========================================
   사용자 기본 정보 조회
========================================= */

$userSql = "
    SELECT
        id,
        email,
        nickname,
        password,
        point,
        level,
        streak,
        created_at
    FROM users
    WHERE id = ?
    LIMIT 1
";

$userStmt = $conn->prepare($userSql);

if (!$userStmt) {

    die(
        "회원정보 조회 준비 중 오류가 발생했습니다."
    );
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


/* =========================================
   회원이 존재하지 않는 경우
========================================= */

if (!$user) {

    session_unset();
    session_destroy();

    header("Location: login.php");
    exit;
}


/* =========================================
   계정 관리 메시지
========================================= */

$accountSuccess = "";
$accountError = "";


/* =========================================
   URL 성공 메시지
========================================= */

$status =
    $_GET["status"] ?? "";

if ($status === "nickname_changed") {

    $accountSuccess =
        "닉네임이 변경되었습니다.";

} elseif ($status === "password_changed") {

    $accountSuccess =
        "비밀번호가 변경되었습니다.";
}


/* =========================================
   계정 관리 POST
========================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {


    /* CSRF 검사 */

    $requestCsrfToken =
        $_POST["csrf_token"] ?? "";

    if (
        !$requestCsrfToken
        || !hash_equals(
            $_SESSION["csrf_token"],
            $requestCsrfToken
        )
    ) {

        $accountError =
            "잘못된 요청입니다. 페이지를 새로고침한 뒤 다시 시도해주세요.";

    } else {


        $action =
            $_POST["action"] ?? "";


        /* =================================
           닉네임 변경
        ================================= */

        if ($action === "change_nickname") {

            $newNickname =
                trim(
                    $_POST["new_nickname"]
                    ?? ""
                );


            if ($newNickname === "") {

                $accountError =
                    "새 닉네임을 입력해주세요.";

            } elseif (
                mb_strlen(
                    $newNickname,
                    "UTF-8"
                ) < 2
                ||
                mb_strlen(
                    $newNickname,
                    "UTF-8"
                ) > 20
            ) {

                $accountError =
                    "닉네임은 2자 이상 20자 이하로 입력해주세요.";

            } elseif (
                $newNickname
                === $user["nickname"]
            ) {

                $accountError =
                    "현재 닉네임과 동일합니다.";

            } else {


                /* 닉네임 중복 검사 */

                $checkSql = "
                    SELECT id
                    FROM users
                    WHERE nickname = ?
                      AND id != ?
                    LIMIT 1
                ";

                $checkStmt =
                    $conn->prepare(
                        $checkSql
                    );


                if (!$checkStmt) {

                    $accountError =
                        "닉네임 확인 중 오류가 발생했습니다.";

                } else {

                    $checkStmt->bind_param(
                        "si",
                        $newNickname,
                        $userId
                    );

                    $checkStmt->execute();

                    $checkResult =
                        $checkStmt->get_result();


                    if (
                        $checkResult->num_rows > 0
                    ) {

                        $accountError =
                            "이미 사용 중인 닉네임입니다.";

                    } else {


                        $updateSql = "
                            UPDATE users
                            SET nickname = ?
                            WHERE id = ?
                        ";

                        $updateStmt =
                            $conn->prepare(
                                $updateSql
                            );


                        if (!$updateStmt) {

                            $accountError =
                                "닉네임 변경 준비 중 오류가 발생했습니다.";

                        } else {

                            $updateStmt->bind_param(
                                "si",
                                $newNickname,
                                $userId
                            );


                            if (
                                $updateStmt->execute()
                            ) {

                                /*
                                 * 기존 코드와의 호환을 위해
                                 * nickname 세션도 같이 갱신
                                 */

                                $_SESSION["nickname"] =
                                    $newNickname;


                                header(
                                    "Location: mypage.php?status=nickname_changed"
                                );

                                exit;

                            } else {

                                $accountError =
                                    "닉네임 변경 중 오류가 발생했습니다.";
                            }

                            $updateStmt->close();
                        }
                    }

                    $checkStmt->close();
                }
            }
        }


        /* =================================
           비밀번호 변경
        ================================= */

        elseif (
            $action
            === "change_password"
        ) {

            $currentPassword =
                $_POST["current_password"]
                ?? "";

            $newPassword =
                $_POST["new_password"]
                ?? "";

            $confirmPassword =
                $_POST["confirm_password"]
                ?? "";


            if (
                $currentPassword === ""
                ||
                $newPassword === ""
                ||
                $confirmPassword === ""
            ) {

                $accountError =
                    "비밀번호 입력란을 모두 입력해주세요.";

            } elseif (
                !password_verify(
                    $currentPassword,
                    $user["password"]
                )
            ) {

                $accountError =
                    "현재 비밀번호가 올바르지 않습니다.";

            } elseif (
                strlen($newPassword) < 8
            ) {

                $accountError =
                    "새 비밀번호는 8자 이상으로 입력해주세요.";

            } elseif (
                $newPassword
                !== $confirmPassword
            ) {

                $accountError =
                    "새 비밀번호와 비밀번호 확인이 일치하지 않습니다.";

            } elseif (
                password_verify(
                    $newPassword,
                    $user["password"]
                )
            ) {

                $accountError =
                    "현재 비밀번호와 다른 비밀번호를 사용해주세요.";

            } else {


                $newPasswordHash =
                    password_hash(
                        $newPassword,
                        PASSWORD_DEFAULT
                    );


                $passwordSql = "
                    UPDATE users
                    SET password = ?
                    WHERE id = ?
                ";

                $passwordStmt =
                    $conn->prepare(
                        $passwordSql
                    );


                if (!$passwordStmt) {

                    $accountError =
                        "비밀번호 변경 준비 중 오류가 발생했습니다.";

                } else {

                    $passwordStmt->bind_param(
                        "si",
                        $newPasswordHash,
                        $userId
                    );


                    if (
                        $passwordStmt->execute()
                    ) {

                        /*
                         * 로그인 세션 자체는 유지
                         * 다음 로그인부터 새 비밀번호 사용
                         */

                        header(
                            "Location: mypage.php?status=password_changed"
                        );

                        exit;

                    } else {

                        $accountError =
                            "비밀번호 변경 중 오류가 발생했습니다.";
                    }

                    $passwordStmt->close();
                }
            }
        }

        else {

            $accountError =
                "지원하지 않는 요청입니다.";
        }
    }
}


/* =========================================
   시험 통계 조회
========================================= */

$statsSql = "
    SELECT

        COUNT(*) AS exam_count,

        COALESCE(
            ROUND(AVG(score)),
            0
        ) AS average_score,

        COALESCE(
            MAX(score),
            0
        ) AS highest_score,

        COALESCE(
            SUM(correct_count),
            0
        ) AS total_correct,

        COALESCE(
            SUM(total_questions),
            0
        ) AS total_questions

    FROM exams

    WHERE user_id = ?
      AND finished_at IS NOT NULL
";

$statsStmt =
    $conn->prepare(
        $statsSql
    );

if (!$statsStmt) {

    die(
        "시험 통계 조회 준비 중 오류가 발생했습니다."
    );
}

$statsStmt->bind_param(
    "i",
    $userId
);

$statsStmt->execute();

$statsResult =
    $statsStmt->get_result();

$stats =
    $statsResult->fetch_assoc();

$statsStmt->close();


/* =========================================
   전체 정답률
========================================= */

$totalCorrect =
    (int)$stats["total_correct"];

$totalQuestions =
    (int)$stats["total_questions"];

$accuracy = 0;

if ($totalQuestions > 0) {

    $accuracy = round(
        (
            $totalCorrect
            /
            $totalQuestions
        ) * 100
    );
}


/* =========================================
   오답 개수
========================================= */

$wrongSql = "
    SELECT
        COUNT(*) AS wrong_count
    FROM wrong_answers
    WHERE user_id = ?
";

$wrongStmt =
    $conn->prepare(
        $wrongSql
    );

if (!$wrongStmt) {

    die(
        "오답 정보 조회 준비 중 오류가 발생했습니다."
    );
}

$wrongStmt->bind_param(
    "i",
    $userId
);

$wrongStmt->execute();

$wrongResult =
    $wrongStmt->get_result();

$wrongData =
    $wrongResult->fetch_assoc();

$wrongStmt->close();

$wrongCount =
    (int)$wrongData["wrong_count"];


/* =========================================
   최근 시험 기록
========================================= */

$recentSql = "
    SELECT
        e.id,
        e.certificate_id,
        c.name AS certificate_name,
        e.total_questions,
        e.correct_count,
        e.score,
        e.finished_at

    FROM exams e

    JOIN certificates c
        ON e.certificate_id = c.id

    WHERE e.user_id = ?
      AND e.finished_at IS NOT NULL

    ORDER BY
        e.finished_at DESC

    LIMIT 5
";

$recentStmt =
    $conn->prepare(
        $recentSql
    );

if (!$recentStmt) {

    die(
        "최근 시험 기록 조회 준비 중 오류가 발생했습니다."
    );
}

$recentStmt->bind_param(
    "i",
    $userId
);

$recentStmt->execute();

$recentResult =
    $recentStmt->get_result();

$recentExams = [];

while (
    $row =
        $recentResult->fetch_assoc()
) {

    $recentExams[] =
        $row;
}

$recentStmt->close();


/* =========================================
   출력용 데이터
========================================= */

$email =
    htmlspecialchars(
        $user["email"],
        ENT_QUOTES,
        "UTF-8"
    );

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
   레벨 계산
   100P = 1 Level
========================================= */

$pointsPerLevel = 100;

$level =
    intdiv(
        $point,
        $pointsPerLevel
    ) + 1;

$currentLevelPoint =
    $point
    % $pointsPerLevel;

$nextLevelPoint =
    $pointsPerLevel;

$levelProgress =
    (
        $currentLevelPoint
        /
        $nextLevelPoint
    ) * 100;


/* =========================================
   통계 출력 데이터
========================================= */

$examCount =
    (int)$stats["exam_count"];

$averageScore =
    (int)$stats["average_score"];

$highestScore =
    (int)$stats["highest_score"];


/* =========================================
   가입일
========================================= */

$createdAt =
    $user["created_at"];

$joinedDate =
    $createdAt
        ? date(
            "Y년 m월 d일",
            strtotime(
                $createdAt
            )
        )
        : "정보 없음";


/* =========================================
   프로필 글자
========================================= */

$profileLetter =
    mb_substr(
        $user["nickname"],
        0,
        1,
        "UTF-8"
    );

$profileLetter =
    htmlspecialchars(
        $profileLetter,
        ENT_QUOTES,
        "UTF-8"
    );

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
        마이페이지 | CertHub
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

</head>


<body class="mypage-body">


<header class="mypage-header">

    <div class="mypage-header-inner">

        <a
            href="home.php"
            class="mypage-logo"
        >
            CertHub
        </a>


        <nav class="mypage-nav">

            <a href="home.php">
                홈
            </a>

            <a href="exam.php">
                CBT 시험
            </a>

            <a href="wrong_note.php">
                오답노트
            </a>

            <a href="ranking.php">
                랭킹
            </a>

            <a
                href="mypage.php"
                class="active"
            >
                마이페이지
            </a>

        </nav>

    </div>

</header>



<main class="mypage-container">


    <!-- =====================================
         Intro
    ====================================== -->

    <section class="mypage-intro">

        <div>

            <span class="mypage-eyebrow">
                MY DASHBOARD
            </span>

            <h1>
                <?= $nickname ?>님의 마이페이지
            </h1>

            <p>
                내 정보와 학습 현황을
                한눈에 확인하세요.
            </p>

        </div>


        <a
            href="home.php"
            class="mypage-home-button"
        >
            홈으로 돌아가기
        </a>

    </section>



    <!-- =====================================
         프로필 / 레벨
    ====================================== -->

    <section class="mypage-grid">


        <!-- 프로필 -->

        <article class="mypage-card profile-card">

            <div class="profile-summary">

                <div class="profile-avatar">
                    <?= $profileLetter ?>
                </div>


                <div class="profile-summary-text">

                    <span class="profile-label">
                        CertHub 학습자
                    </span>

                    <h2>
                        <?= $nickname ?>
                    </h2>

                    <p>
                        <?= $email ?>
                    </p>

                </div>

            </div>


            <div class="profile-information">


                <div class="profile-information-row">

                    <span>
                        닉네임
                    </span>

                    <strong>
                        <?= $nickname ?>
                    </strong>

                </div>


                <div class="profile-information-row">

                    <span>
                        이메일
                    </span>

                    <strong>
                        <?= $email ?>
                    </strong>

                </div>


                <div class="profile-information-row">

                    <span>
                        가입일
                    </span>

                    <strong>
                        <?= $joinedDate ?>
                    </strong>

                </div>


                <div class="profile-information-row">

                    <span>
                        보유 포인트
                    </span>

                    <strong class="point-value">
                        <?= number_format($point) ?>P
                    </strong>

                </div>

            </div>

        </article>



        <!-- 레벨 -->

        <article class="mypage-card level-card">

            <div class="mypage-card-heading">

                <div>

                    <span class="mypage-card-icon">
                        LV
                    </span>

                    <div>

                        <h2>
                            레벨
                        </h2>

                        <p>
                            포인트를 모아 레벨을 올려보세요.
                        </p>

                    </div>

                </div>

            </div>


            <div class="level-preview">

                <span class="level-small-title">
                    CURRENT LEVEL
                </span>


                <strong>
                    Lv. <?= $level ?>
                </strong>


                <div class="mypage-level-progress">

                    <div class="mypage-level-progress-info">

                        <span>
                            다음 레벨까지
                        </span>

                        <strong>
                            <?= $currentLevelPoint ?>
                            /
                            <?= $nextLevelPoint ?>P
                        </strong>

                    </div>


                    <div class="mypage-level-progress-track">

                        <div
                            class="mypage-level-progress-bar"
                            style="width: <?= $levelProgress ?>%;"
                        ></div>

                    </div>

                </div>


                <div class="level-information">

                    <div>

                        <span>
                            보유 포인트
                        </span>

                        <b>
                            <?= number_format($point) ?>P
                        </b>

                    </div>


                    <div>

                        <span>
                            연속 학습
                        </span>

                        <b>
                            🔥 <?= $streak ?>일
                        </b>

                    </div>

                </div>

            </div>

        </article>

    </section>



    <!-- =====================================
         통계
    ====================================== -->

    <section class="mypage-stat-grid">


        <article class="mypage-stat-card">

            <span class="stat-title">
                응시 시험
            </span>

            <strong>
                <?= $examCount ?>회
            </strong>

            <p>
                완료한 CBT 시험
            </p>

        </article>


        <article class="mypage-stat-card">

            <span class="stat-title">
                평균 점수
            </span>

            <strong>
                <?= $averageScore ?>점
            </strong>

            <p>
                최고 <?= $highestScore ?>점
            </p>

        </article>


        <article class="mypage-stat-card">

            <span class="stat-title">
                전체 정답률
            </span>

            <strong>
                <?= $accuracy ?>%
            </strong>

            <p>
                <?= $totalCorrect ?>
                /
                <?= $totalQuestions ?>
                문제 정답
            </p>

        </article>


        <article class="mypage-stat-card">

            <span class="stat-title">
                오답노트
            </span>

            <strong>
                <?= $wrongCount ?>문제
            </strong>

            <p>
                현재 복습이 필요한 문제
            </p>

        </article>

    </section>



    <!-- =====================================
         최근 시험 / 계정 관리
    ====================================== -->

    <section class="mypage-content-grid">


        <!-- 최근 시험 -->

        <article class="mypage-card">

            <div class="mypage-card-heading">

                <div>

                    <span class="mypage-card-icon">
                        01
                    </span>

                    <div>

                        <h2>
                            최근 시험 기록
                        </h2>

                        <p>
                            최근 응시한 시험을 확인합니다.
                        </p>

                    </div>

                </div>

            </div>


            <div class="recent-exam-list">


                <?php if (empty($recentExams)): ?>


                    <div class="mypage-empty-state">

                        <span class="empty-state-icon">
                            CBT
                        </span>

                        <h3>
                            아직 응시한 시험이 없습니다.
                        </h3>

                        <p>
                            CBT 시험에 응시하면
                            최근 기록이 여기에 표시됩니다.
                        </p>

                        <a
                            href="exam.php"
                            class="mypage-primary-button"
                        >
                            CBT 시험 보러 가기
                        </a>

                    </div>


                <?php else: ?>


                    <?php foreach ($recentExams as $exam): ?>


                        <?php

                        $recentScore =
                            (int)$exam["score"];

                        $recentCorrect =
                            (int)$exam["correct_count"];

                        $recentTotal =
                            (int)$exam["total_questions"];

                        $finishedAt =
                            date(
                                "Y.m.d H:i",
                                strtotime(
                                    $exam["finished_at"]
                                )
                            );

                        ?>


                        <div class="recent-exam-item">


                            <div class="recent-exam-main">

                                <span class="recent-exam-certificate">

                                    <?= htmlspecialchars(
                                        $exam["certificate_name"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </span>


                                <span class="recent-exam-date">
                                    <?= $finishedAt ?>
                                </span>

                            </div>


                            <div class="recent-exam-result">


                                <div>

                                    <span>
                                        결과
                                    </span>

                                    <strong
                                        class="<?= $recentScore >= 60
                                            ? "pass-text"
                                            : "fail-text"
                                        ?>"
                                    >

                                        <?= $recentScore >= 60
                                            ? "합격"
                                            : "불합격"
                                        ?>

                                    </strong>

                                </div>


                                <div>

                                    <span>
                                        점수
                                    </span>

                                    <strong>
                                        <?= $recentScore ?>점
                                    </strong>

                                </div>


                                <div>

                                    <span>
                                        정답
                                    </span>

                                    <strong>
                                        <?= $recentCorrect ?>
                                        /
                                        <?= $recentTotal ?>
                                    </strong>

                                </div>

                            </div>

                        </div>


                    <?php endforeach; ?>


                <?php endif; ?>


            </div>

        </article>



        <!-- 계정 관리 -->

        <article class="mypage-card">

            <div class="mypage-card-heading">

                <div>

                    <span class="mypage-card-icon">
                        02
                    </span>

                    <div>

                        <h2>
                            계정 관리
                        </h2>

                        <p>
                            닉네임과 비밀번호를 관리합니다.
                        </p>

                    </div>

                </div>

            </div>



            <div class="account-menu">


                <!-- 성공 메시지 -->

                <?php if ($accountSuccess): ?>

                    <div class="account-message success">

                        <?= htmlspecialchars(
                            $accountSuccess,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>

                    </div>

                <?php endif; ?>



                <!-- 오류 메시지 -->

                <?php if ($accountError): ?>

                    <div class="account-message error">

                        <?= htmlspecialchars(
                            $accountError,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>

                    </div>

                <?php endif; ?>



                <!-- 닉네임 변경 -->

                <form
                    method="post"
                    action="mypage.php"
                    class="account-form"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $csrfToken,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="change_nickname"
                    >


                    <div class="account-form-heading">

                        <strong>
                            닉네임 변경
                        </strong>

                        <small>
                            현재 닉네임:
                            <?= $nickname ?>
                        </small>

                    </div>


                    <input
                        type="text"
                        name="new_nickname"
                        class="account-input"
                        placeholder="새 닉네임"
                        minlength="2"
                        maxlength="20"
                        autocomplete="nickname"
                        required
                    >


                    <button
                        type="submit"
                        class="account-submit-button"
                    >
                        닉네임 변경
                    </button>

                </form>



                <!-- 비밀번호 변경 -->

                <form
                    method="post"
                    action="mypage.php"
                    class="account-form"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $csrfToken,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="change_password"
                    >


                    <div class="account-form-heading">

                        <strong>
                            비밀번호 변경
                        </strong>

                        <small>
                            8자 이상의 새로운 비밀번호를 사용하세요.
                        </small>

                    </div>


                    <input
                        type="password"
                        name="current_password"
                        class="account-input"
                        placeholder="현재 비밀번호"
                        autocomplete="current-password"
                        required
                    >


                    <input
                        type="password"
                        name="new_password"
                        class="account-input"
                        placeholder="새 비밀번호 (8자 이상)"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >


                    <input
                        type="password"
                        name="confirm_password"
                        class="account-input"
                        placeholder="새 비밀번호 확인"
                        minlength="8"
                        autocomplete="new-password"
                        required
                    >


                    <button
                        type="submit"
                        class="account-submit-button"
                    >
                        비밀번호 변경
                    </button>

                </form>



                <!-- 로그아웃 -->

                <a
                    href="logout.php"
                    class="account-menu-item logout-item"
                    onclick="return confirm('로그아웃하시겠습니까?');"
                >

                    <span>

                        <strong>
                            로그아웃
                        </strong>

                        <small>
                            현재 계정에서 로그아웃합니다.
                        </small>

                    </span>

                    <span>
                        →
                    </span>

                </a>

            </div>

        </article>

    </section>

</main>


</body>

</html>