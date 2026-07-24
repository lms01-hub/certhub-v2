<?php
session_start();
include "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";
$showExplanation = false;

// ------------------------
// 현재 사용자 정보 조회
// ------------------------

$userId = $_SESSION['user_id'];

$stmt = mysqli_prepare($conn, "SELECT nickname, point FROM users WHERE id=?");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);

$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$currentPoint = $user['point'];
$nickname = $user['nickname'];


// ------------------------
// 푼 문제 수
// ------------------------

$stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM user_answers
     WHERE user_id=?"
);

mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);

$solve = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$solvedCount = $solve['total'];


// ------------------------
// 정답률
// ------------------------

$stmt = mysqli_prepare(
    $conn,
    "SELECT
    COUNT(*) AS total,
    SUM(is_correct) AS correct
    FROM user_answers
    WHERE user_id=?"
);

mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);

$rate = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$total = (int)$rate['total'];
$correct = (int)$rate['correct'];

$accuracy = 0;

if ($total > 0) {
    $accuracy = round(($correct / $total) * 100);
}


// ------------------------
// 정답 제출
// ------------------------

if ($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['question_id'])) {

    $question_id = (int)$_POST['question_id'];
    $selected = (int)$_POST['answer'];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT questions.*, certificates.name AS certificate_name
         FROM questions
         JOIN certificates
         ON questions.certificate_id = certificates.id
         WHERE questions.id=?"
    );

    mysqli_stmt_bind_param($stmt, "i", $question_id);
    mysqli_stmt_execute($stmt);

    $question = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($question) {

        $correctAnswer = ($selected == $question['answer']);

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO user_answers
            (user_id, question_id, selected_answer, is_correct)
            VALUES(?,?,?,?)"
        );

        $isCorrect = $correctAnswer ? 1 : 0;

        mysqli_stmt_bind_param(
            $stmt,
            "iiii",
            $userId,
            $question_id,
            $selected,
            $isCorrect
        );

        mysqli_stmt_execute($stmt);

        if ($correctAnswer) {

            mysqli_query(
                $conn,
                "UPDATE users
                 SET point = point + 10
                 WHERE id=$userId"
            );

            $currentPoint += 10;

            $_SESSION['point'] = $currentPoint;

            $message = "🎉 정답입니다! (+10P)";

        } else {

            mysqli_query(
                $conn,
                "INSERT INTO wrong_notes(user_id,question_id)
                 VALUES($userId,$question_id)"
            );

            $message = "❌ 오답입니다.";

        }

        $showExplanation = true;

    }

} else {

    $sql = "
    SELECT
    questions.*,
    certificates.name AS certificate_name
    FROM questions
    JOIN certificates
    ON questions.certificate_id = certificates.id
    ORDER BY RAND()
    LIMIT 1";

    $result = mysqli_query($conn, $sql);

    $question = mysqli_fetch_assoc($result);

}
?>

<!DOCTYPE html>
<html lang="ko">

<head>

<meta charset="UTF-8">

<title>오늘의 문제 | CertHub</title>

<link rel="stylesheet" href="css/style.css">

</head>

<body>

<?php include "includes/header.php"; ?>

<div class="quiz-container">

    <!-- 상단 정보 -->
    <div class="quiz-top">

        <h1>📝 오늘의 문제</h1>

        <p class="welcome">
            👋 <strong><?= htmlspecialchars($nickname) ?></strong>님, 오늘도 성장해봅시다!
        </p>

        <div class="quiz-dashboard">

            <div class="quiz-stat">
                <span>⭐</span>
                <h3><?= $currentPoint ?>P</h3>
                <p>현재 포인트</p>
            </div>

            <div class="quiz-stat">
                <span>📚</span>
                <h3><?= $solvedCount ?></h3>
                <p>푼 문제</p>
            </div>

            <div class="quiz-stat">
                <span>🎯</span>
                <h3><?= $accuracy ?>%</h3>
                <p>정답률</p>
            </div>

        </div>

        <!-- 진행률 -->
        <div class="progress-box">

            <div class="progress-text">
                오늘 목표 (20문제)
            </div>

            <div class="progress">

                <div
                    class="progress-fill"
                    style="width: <?= min(($solvedCount / 20) * 100, 100) ?>%;">
                </div>

            </div>

            <p><?= $solvedCount ?> / 20 문제</p>

        </div>

    </div>


<?php if(!$showExplanation){ ?>

    <div class="quiz-card">

        <span class="certificate-badge">
            📚 <?= htmlspecialchars($question['certificate_name']) ?>
        </span>

        <h2 class="question-title">
            <?= htmlspecialchars($question['question']) ?>
        </h2>

        <form method="post">

            <input
                type="hidden"
                name="question_id"
                value="<?= $question['id'] ?>">

            <label class="option-card">
                <input type="radio" name="answer" value="1" required>
                <span>① <?= htmlspecialchars($question['choice1']) ?></span>
            </label>

            <label class="option-card">
                <input type="radio" name="answer" value="2">
                <span>② <?= htmlspecialchars($question['choice2']) ?></span>
            </label>

            <label class="option-card">
                <input type="radio" name="answer" value="3">
                <span>③ <?= htmlspecialchars($question['choice3']) ?></span>
            </label>

            <label class="option-card">
                <input type="radio" name="answer" value="4">
                <span>④ <?= htmlspecialchars($question['choice4']) ?></span>
            </label>

            <button class="submit-btn" type="submit">
                정답 제출
            </button>

        </form>

    </div>

<?php } else { ?>

    <div class="result-card">

        <h2><?= $message ?></h2>

        <div class="point-box">

            ⭐ 현재 포인트 :
            <strong><?= $currentPoint ?>P</strong>

        </div>

        <hr>

        <h3>💡 해설</h3>

        <p class="explanation">
            <?= nl2br(htmlspecialchars($question['explanation'])) ?>
        </p>

        <a href="quiz.php">

            <button class="next-btn">
                다음 문제 →
            </button>

        </a>

    </div>

<?php } ?>

</div>

<?php include "includes/footer.php"; ?>

</body>
</html>