<?php

session_start();
include "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['exam_ids'])) {
    header("Location: exam.php");
    exit;
}

$current = $_SESSION['exam_current'];

$questionId = $_SESSION['exam_ids'][$current];

$sql = "SELECT * FROM questions WHERE id=?";

$stmt = mysqli_prepare($conn,$sql);
mysqli_stmt_bind_param($stmt,"i",$questionId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$question = mysqli_fetch_assoc($result);
// --------------------
// 답 저장 + 다음 문제
// --------------------

if ($_SERVER['REQUEST_METHOD'] == "POST") {

    $selected = (int)$_POST['answer'];

    $_SESSION['exam_answers'][$questionId] = $selected;

    if ($_SESSION['exam_current'] < count($_SESSION['exam_ids']) - 1) {

        $_SESSION['exam_current']++;

        header("Location: exam_play.php");
        exit;

    } else {

        header("Location: exam_submit.php");
        exit;

    }

}
?>
<!DOCTYPE html>
<html lang="ko">

<head>

<meta charset="UTF-8">

<title>CBT 시험</title>

<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/exam.css">

</head>

<body>

<?php include "includes/header.php"; ?>

<div class="exam-wrapper">

    <!-- 왼쪽 -->
    <div class="exam-main">

        <div class="exam-top">

            <div>

                <span class="badge">
                    <?= htmlspecialchars($question['certificate_name']) ?>
                </span>

                <h1>
                    CBT 시험
                </h1>

            </div>

            <div class="timer">

                ⏱ 준비중

            </div>

        </div>

        <div class="progress-area">

            <div class="progress-text">

                문제

                <?= $_SESSION['exam_current']+1 ?>

                /

                <?= count($_SESSION['exam_ids']) ?>

            </div>

            <div class="progress">

                <div
                    class="progress-bar"
                    style="width: <?= (($_SESSION['exam_current']+1) / count($_SESSION['exam_ids'])) * 100 ?>%;">
                </div>

            </div>

        </div>

        <div class="question-card">

            <h2>

                <?= htmlspecialchars($question['question']) ?>

            </h2>

        </div>

        <form method="post">

            <div class="choices">

                <label class="choice">

                    <input type="radio"
                    name="answer"
                    value="1"
                    required>

                    <span>

                        <?= htmlspecialchars($question['choice1']) ?>

                    </span>

                </label>

                <label class="choice">

                    <input type="radio"
                    name="answer"
                    value="2">

                    <span>

                        <?= htmlspecialchars($question['choice2']) ?>

                    </span>

                </label>

                <label class="choice">

                    <input type="radio"
                    name="answer"
                    value="3">

                    <span>

                        <?= htmlspecialchars($question['choice3']) ?>

                    </span>

                </label>

                <label class="choice">

                    <input type="radio"
                    name="answer"
                    value="4">

                    <span>

                        <?= htmlspecialchars($question['choice4']) ?>

                    </span>

                </label>

            </div>

            <div class="exam-bottom">

                <button type="submit">

                    <?= ($_SESSION['exam_current']==count($_SESSION['exam_ids'])-1)

                    ? "시험 제출"

                    : "다음 문제 →" ?>

                </button>

            </div>

        </form>

    </div>

    <!-- 오른쪽 -->

    <div class="exam-side">

        <h3>

            문제 번호

        </h3>

        <div class="number-grid">

<?php

$total = count($_SESSION['exam_ids']);

$current = $_SESSION['exam_current'];

for($i=0;$i<$total;$i++){

    $class = "number-box";

    if($i == $current){

        $class .= " current";

    }

    if(isset($_SESSION['exam_answers'])){

        $qid = $_SESSION['exam_ids'][$i];

        if(isset($_SESSION['exam_answers'][$qid])){

            $class .= " solved";

        }

    }

    echo "<div class='$class'>".($i+1)."</div>";

}

?>

</div>

    </div>

</div>

<?php include "includes/footer.php"; ?>

</body>

</html>