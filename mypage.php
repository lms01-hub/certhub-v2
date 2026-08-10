<?php

session_start();

if (!isset($_SESSION['nickname'])) {
    header("Location: login.php");
    exit;
}

require_once "db.php";

$nickname = $_SESSION['nickname'];

$sql = "
    SELECT
        id,
        email,
        nickname,
        point,
        created_at
    FROM users
    WHERE nickname = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("회원정보 조회 준비 중 오류가 발생했습니다.");
}

$stmt->bind_param("s", $nickname);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();

if (!$user) {
    session_unset();
    session_destroy();

    header("Location: login.php");
    exit;
}

$email = htmlspecialchars($user["email"] ?? "", ENT_QUOTES, "UTF-8");
$nickname = htmlspecialchars($user["nickname"] ?? "", ENT_QUOTES, "UTF-8");
$point = number_format((int)($user["point"] ?? 0));

$createdAt = $user["created_at"] ?? null;
$joinedDate = $createdAt
    ? date("Y년 m월 d일", strtotime($createdAt))
    : "정보 없음";

$profileLetter = mb_substr($nickname, 0, 1, "UTF-8");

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
                <strong>Lv. 1</strong>

                <div class="level-progress">
                    <div class="level-progress-bar"></div>
                </div>

                <span>
                    포인트 기반 레벨 시스템이 추가될 예정입니다.
                </span>
            </div>

        </article>

    </section>

    <section class="mypage-stat-grid">

        <article class="mypage-stat-card">
            <span class="stat-title">응시 시험</span>
            <strong>-</strong>
            <p>시험 통계 준비 중</p>
        </article>

        <article class="mypage-stat-card">
            <span class="stat-title">평균 점수</span>
            <strong>-</strong>
            <p>시험 통계 준비 중</p>
        </article>

        <article class="mypage-stat-card">
            <span class="stat-title">정답률</span>
            <strong>-</strong>
            <p>시험 통계 준비 중</p>
        </article>

        <article class="mypage-stat-card">
            <span class="stat-title">연속 학습</span>
            <strong>-</strong>
            <p>출석 기능 준비 중</p>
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

            <div class="mypage-empty-state">
                <span class="empty-state-icon">CBT</span>

                <h3>최근 시험 기록을 준비하고 있습니다.</h3>

                <p>
                    다음 개발 단계에서 시험 결과 데이터와 연결합니다.
                </p>

                <a href="exam.php" class="mypage-primary-button">
                    CBT 시험 보러 가기
                </a>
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