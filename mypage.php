<?php

session_start();

if (!isset($_SESSION['nickname'])) {
    header("Location: login.php");
    exit;
}

require_once "db.php";

$sessionNickname = $_SESSION['nickname'];


/* =========================================
   사용자 기본 정보 조회
========================================= */

$userSql = "
    SELECT
        id,
        email,
        nickname,
        point,
        level,
        streak,
        created_at
    FROM users
    WHERE nickname = ?
    LIMIT 1
";

$userStmt = $conn->prepare($userSql);

if (!$userStmt) {
    die("회원정보 조회 준비 중 오류가 발생했습니다.");
}

$userStmt->bind_param("s", $sessionNickname);
$userStmt->execute();

$userResult = $userStmt->get_result();
$user = $userResult->fetch_assoc();

$userStmt->close();


/* 사용자가 존재하지 않는 경우 */
if (!$user) {

    session_unset();
    session_destroy();

    header("Location: login.php");
    exit;
}


/* =========================================
   사용자 ID
========================================= */

$userId = (int)$user["id"];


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

$statsStmt = $conn->prepare($statsSql);

$statsStmt->bind_param("i", $userId);
$statsStmt->execute();

$statsResult = $statsStmt->get_result();
$stats = $statsResult->fetch_assoc();

$statsStmt->close();


/* =========================================
   전체 정답률 계산
========================================= */

$totalCorrect = (int)$stats["total_correct"];
$totalQuestions = (int)$stats["total_questions"];

$accuracy = 0;

if ($totalQuestions > 0) {

    $accuracy = round(
        ($totalCorrect / $totalQuestions) * 100
    );
}


/* =========================================
   현재 오답 개수
========================================= */

$wrongSql = "
    SELECT COUNT(*) AS wrong_count
    FROM wrong_answers
    WHERE user_id = ?
";

$wrongStmt = $conn->prepare($wrongSql);

$wrongStmt->bind_param("i", $userId);
$wrongStmt->execute();

$wrongResult = $wrongStmt->get_result();
$wrongData = $wrongResult->fetch_assoc();

$wrongStmt->close();

$wrongCount = (int)$wrongData["wrong_count"];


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

    ORDER BY e.finished_at DESC

    LIMIT 5
";
$recentStmt = $conn->prepare($recentSql);

$recentStmt->bind_param("i", $userId);
$recentStmt->execute();

$recentResult = $recentStmt->get_result();

$recentExams = [];

while ($row = $recentResult->fetch_assoc()) {

    $recentExams[] = $row;
}

$recentStmt->close();


/* =========================================
   출력용 데이터
========================================= */

$email = htmlspecialchars(
    $user["email"],
    ENT_QUOTES,
    "UTF-8"
);

$nickname = htmlspecialchars(
    $user["nickname"],
    ENT_QUOTES,
    "UTF-8"
);

$point = (int)$user["point"];
$level = (int)$user["level"];
$streak = (int)$user["streak"];

$examCount = (int)$stats["exam_count"];
$averageScore = (int)$stats["average_score"];
$highestScore = (int)$stats["highest_score"];

$createdAt = $user["created_at"];

$joinedDate = $createdAt
    ? date("Y년 m월 d일", strtotime($createdAt))
    : "정보 없음";

$profileLetter = mb_substr(
    $nickname,
    0,
    1,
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

    <title>마이페이지 | CertHub</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body class="mypage-body">

<header class="mypage-header">
    <div class="mypage-header-inner">

        <a href="home.php" class="mypage-logo">
            CertHub
        </a>

        <nav class="mypage-nav">
            <a href="home.php">홈</a>
            <a href="exam.php">CBT 시험</a>
            <a href="wrong_note.php">오답노트</a>
            <a href="ranking.php">랭킹</a>
            <a href="mypage.php" class="active">마이페이지</a>
        </nav>

    </div>
</header>

<main class="mypage-container">

    <section class="mypage-intro">
        <div>
            <span class="mypage-eyebrow">MY DASHBOARD</span>

            <h1>
                <?= $nickname ?>님의 마이페이지
            </h1>

            <p>
                내 정보와 학습 현황을 한눈에 확인하세요.
            </p>
        </div>

        <a href="home.php" class="mypage-home-button">
            홈으로 돌아가기
        </a>
    </section>

    <section class="mypage-grid">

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
                    <span>닉네임</span>
                    <strong><?= $nickname ?></strong>
                </div>

                <div class="profile-information-row">
                    <span>이메일</span>
                    <strong><?= $email ?></strong>
                </div>

                <div class="profile-information-row">
                    <span>가입일</span>
                    <strong><?= $joinedDate ?></strong>
                </div>

                <div class="profile-information-row">
                    <span>보유 포인트</span>
                    <strong class="point-value">
                        <?= $point ?>P
                    </strong>
                </div>

            </div>

        </article>

        <article class="mypage-card level-card">

            <div class="mypage-card-heading">
                <div>
                    <span class="mypage-card-icon">LV</span>

                    <div>
                        <h2>레벨</h2>
                        <p>레벨 시스템 준비 중</p>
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

    <div class="level-information">

        <div>
            <span>보유 포인트</span>

            <b>
                <?= number_format($point) ?>P
            </b>
        </div>

        <div>
            <span>연속 학습</span>

            <b>
                <?= $streak ?>일
            </b>
        </div>

    </div>

</div>

        </article>

    </section>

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

    <section class="mypage-content-grid">

        <article class="mypage-card">

            <div class="mypage-card-heading">
                <div>
                    <span class="mypage-card-icon">01</span>

                    <div>
                        <h2>최근 시험 기록</h2>
                        <p>최근 응시한 시험을 확인합니다.</p>
                    </div>
                </div>
            </div>

            <div class="recent-exam-list">

    <?php if (empty($recentExams)): ?>

        <div class="mypage-empty-state">

            <span class="empty-state-icon">CBT</span>

            <h3>아직 응시한 시험이 없습니다.</h3>

            <p>
                CBT 시험에 응시하면 최근 기록이 여기에 표시됩니다.
            </p>

            <a href="exam.php" class="mypage-primary-button">
                CBT 시험 보러 가기
            </a>

        </div>

    <?php else: ?>

        <?php foreach ($recentExams as $exam): ?>

            <?php
            $recentScore = (int)$exam["score"];
            $recentCorrect = (int)$exam["correct_count"];
            $recentTotal = (int)$exam["total_questions"];

            $finishedAt = date(
                "Y.m.d H:i",
                strtotime($exam["finished_at"])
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
    <span>결과</span>

    <strong class="<?= $recentScore >= 60 ? 'pass-text' : 'fail-text' ?>">
        <?= $recentScore >= 60 ? '합격' : '불합격' ?>
    </strong>
</div>
                    <div>
                        <span>점수</span>

                        <strong>
                            <?= $recentScore ?>점
                        </strong>
                    </div>

                    <div>
                        <span>정답</span>

                        <strong>
                            <?= $recentCorrect ?> / <?= $recentTotal ?>
                        </strong>
                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

        </article>

        <article class="mypage-card">

            <div class="mypage-card-heading">
                <div>
                    <span class="mypage-card-icon">02</span>

                    <div>
                        <h2>계정 관리</h2>
                        <p>계정 관련 메뉴를 관리합니다.</p>
                    </div>
                </div>
            </div>

            <div class="account-menu">

                <button
                    type="button"
                    class="account-menu-item disabled"
                    disabled
                >
                    <span>
                        <strong>회원정보 수정</strong>
                        <small>추후 제공 예정</small>
                    </span>

                    <span>→</span>
                </button>

                <button
                    type="button"
                    class="account-menu-item disabled"
                    disabled
                >
                    <span>
                        <strong>비밀번호 변경</strong>
                        <small>추후 제공 예정</small>
                    </span>

                    <span>→</span>
                </button>

                <a
                    href="logout.php"
                    class="account-menu-item logout-item"
                    onclick="return confirm('로그아웃하시겠습니까?');"
                >
                    <span>
                        <strong>로그아웃</strong>
                        <small>현재 계정에서 로그아웃합니다.</small>
                    </span>

                    <span>→</span>
                </a>

            </div>

        </article>

    </section>

</main>

</body>

</html>