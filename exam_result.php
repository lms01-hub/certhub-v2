<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['result_score'])) {
    header("Location: exam.php");
    exit;
}

$score = $_SESSION['result_score'];
$correct = $_SESSION['result_correct'];
$total = $_SESSION['result_total'];
$point = $_SESSION['result_point'];
$currentPoint = $_SESSION['result_current_point'];
$certificate = $_SESSION['certificate_id'];
?>

<!DOCTYPE html>
<html lang="ko">

<head>

<meta charset="UTF-8">

<title>시험 결과 | CertHub</title>

<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/exam_result.css">

</head>

<body>

<?php include "includes/header.php"; ?>

<div class="result-container">

    <div class="result-card">

        <div class="result-icon">
            🎉
        </div>

        <h1>시험 완료!</h1>

        <p class="result-sub">
            수고하셨습니다.<br>
            시험 결과를 확인해보세요.
        </p>

        <div class="score-circle">

            <span><?= $score ?></span>

            <small>점</small>

        </div>

        <div class="result-grid">

            <div class="info-box">

                <h3>정답</h3>

                <strong><?= $correct ?> / <?= $total ?></strong>

            </div>

            <div class="info-box">

                <h3>획득 포인트</h3>

                <strong>+<?= $point ?>P</strong>

            </div>

            <div class="info-box">

                <h3>현재 포인트</h3>

                <strong><?= number_format($currentPoint) ?>P</strong>

            </div>

        </div>

        <div class="result-buttons">

            <a href="exam.php" class="btn-primary">

                🚀 다시 시험보기

            </a>

            <a href="wrong_note.php?certificate_id=<?= $certificate ?>" class="btn-secondary">

                📒 오답노트 보기

            </a>

            <a href="home.php" class="btn-home">

                🏠 홈으로

            </a>

        </div>

    </div>

</div>

<?php include "includes/footer.php"; ?>

</body>
</html>