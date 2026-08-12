<?php

session_start();


// 로그인 확인
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}


// 시험 결과 세션 확인
if (!isset($_SESSION['result_score'])) {
    header("Location: exam.php");
    exit;
}


// 결과 값
$previous_level = $_SESSION['result_previous_level'] ?? 1;
$current_level = $_SESSION['result_current_level'] ?? 1;
$is_level_up = $_SESSION['result_level_up'] ?? false;
$score = (int)($_SESSION['result_score'] ?? 0);

$correct = (int)($_SESSION['result_correct'] ?? 0);
$wrong = (int)($_SESSION['result_wrong'] ?? 0);
$unanswered = (int)($_SESSION['result_unanswered'] ?? 0);
$total = (int)($_SESSION['result_total'] ?? 0);

$point = (int)($_SESSION['result_point'] ?? 0);
$current_point = (int)($_SESSION['result_current_point'] ?? 0);

$pass_score = (int)($_SESSION['result_pass_score'] ?? 60);
$is_passed = (bool)($_SESSION['result_is_passed'] ?? false);

$certificate_id =
    (int)($_SESSION['result_certificate_id']
    ?? $_SESSION['certificate_id']
    ?? 0);

$certificate_name =
    $_SESSION['result_certificate_name']
    ?? '자격증 시험';

$time_over =
    isset($_SESSION['result_time_over'])
    && $_SESSION['result_time_over'] === true;


// 정답률
$accuracy = $total > 0
    ? round(($correct / $total) * 100, 1)
    : 0;


// 결과 화면 상태
$result_class = $is_passed
    ? 'passed'
    : 'failed';

$result_icon = $is_passed
    ? '🎉'
    : '📚';

$result_title = $is_passed
    ? '합격입니다!'
    : '조금만 더 힘내세요!';

$result_message = $is_passed
    ? '목표 점수를 달성했습니다.'
    : '오답노트를 확인하고 다시 도전해보세요.';

?>

<!DOCTYPE html>

<html lang="ko">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>시험 결과 | CertHub</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/exam_result.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@400;500;700;800&display=swap"
        rel="stylesheet"
    >

</head>


<body>


<?php include "includes/header.php"; ?>


<div class="result-container">


    <div class="result-card <?= $result_class ?>">


        <div class="result-icon">
            <?= $result_icon ?>
        </div>


        <span class="result-certificate">

            <?= htmlspecialchars(
                $certificate_name,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

        </span>


        <h1>
            <?= $result_title ?>
        </h1>


        <p class="result-sub">

            <?= $result_message ?>

            <br>

            합격 기준은
            <?= number_format($pass_score) ?>점입니다.

        </p>


        <?php if ($time_over): ?>

            <div class="time-over-message">

                ⏱ 시험 시간이 종료되어 자동 제출되었습니다.

            </div>

        <?php endif; ?>


        <div class="score-circle">

            <span>
                <?= number_format($score) ?>
            </span>

            <small>
                점
            </small>

        </div>


        <div class="pass-status <?= $result_class ?>">

            <?= $is_passed ? '합격' : '불합격' ?>

        </div>


        <div class="result-grid">


            <div class="info-box">

                <h3>
                    정답
                </h3>

                <strong>
                    <?= number_format($correct) ?>개
                </strong>

            </div>


            <div class="info-box">

                <h3>
                    오답
                </h3>

                <strong>
                    <?= number_format($wrong) ?>개
                </strong>

            </div>


            <div class="info-box">

                <h3>
                    미응답
                </h3>

                <strong>
                    <?= number_format($unanswered) ?>개
                </strong>

            </div>


            <div class="info-box">

                <h3>
                    정답률
                </h3>

                <strong>
                    <?= number_format($accuracy, 1) ?>%
                </strong>

            </div>


            <div class="info-box">

                <h3>
                    획득 포인트
                </h3>

                <strong class="point-value">
                    +<?= number_format($point) ?>P
                </strong>

            </div>


            <div class="info-box">

                <h3>
                    현재 포인트
                </h3>

                <strong>
                    <?= number_format($current_point) ?>P
                </strong>

            </div>


        </div>
            </div>


    <?php if ($is_level_up): ?>

        <div class="level-up-box">

            <span class="level-up-label">
                LEVEL UP!
            </span>

            <strong class="level-up-level">

                Lv. <?= (int)$previous_level ?>

                <span>→</span>

                Lv. <?= (int)$current_level ?>

            </strong>

            <p>
                새로운 레벨에 도달했습니다! 🎉
            </p>

        </div>

    <?php endif; ?>


    <div class="result-summary">    

        <div class="result-summary">

            <div>

                <span>
                    전체 문제
                </span>

                <strong>
                    <?= number_format($total) ?>문제
                </strong>

            </div>

            <div>

                <span>
                    합격 기준
                </span>

                <strong>
                    <?= number_format($pass_score) ?>점
                </strong>

            </div>

            <div>

                <span>
                    최종 결과
                </span>

                <strong class="<?= $result_class ?>-text">
                    <?= $is_passed ? '합격' : '불합격' ?>
                </strong>

            </div>

        </div>


        <div class="result-buttons">


            <a
                href="exam.php"
                class="btn-primary"
            >
                🚀 다른 시험 보기
            </a>


            <?php if ($certificate_id > 0): ?>

                <a
                    href="wrong_note.php?certificate_id=<?= $certificate_id ?>"
                    class="btn-secondary"
                >
                    📒 오답노트 보기
                </a>

            <?php endif; ?>


            <a
                href="home.php"
                class="btn-home"
            >
                🏠 홈으로
            </a>


        </div>


    </div>


</div>


<?php include "includes/footer.php"; ?>


</body>

</html>