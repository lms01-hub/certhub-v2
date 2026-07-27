<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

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

$user = $_SESSION['user_id'];
$certificate = $_SESSION['certificate_id'];

$correct = 0;
$total = count($_SESSION['exam_ids']);

foreach ($_SESSION['exam_ids'] as $id) {

    // 정답 조회
    $sql = "SELECT answer FROM questions WHERE id=?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    $userAnswer = $_SESSION['exam_answers'][$id] ?? 0;

    // 맞은 문제
    if ($userAnswer == $row['answer']) {

        $correct++;

    } else {

        // 기존 같은 오답 삭제
        $sqlDelete = "
        DELETE FROM wrong_answers
        WHERE user_id=?
        AND certificate_id=?
        AND question_id=?
        ";

        $stmtDelete = mysqli_prepare($conn, $sqlDelete);

        mysqli_stmt_bind_param(
            $stmtDelete,
            "iii",
            $user,
            $certificate,
            $id
        );

        mysqli_stmt_execute($stmtDelete);

        // 새 오답 저장
        $sqlWrong = "
        INSERT INTO wrong_answers
        (
            user_id,
            certificate_id,
            question_id,
            my_answer
        )
        VALUES
        (?,?,?,?)
        ";

        $stmtWrong = mysqli_prepare($conn, $sqlWrong);

        mysqli_stmt_bind_param(
            $stmtWrong,
            "iiii",
            $user,
            $certificate,
            $id,
            $userAnswer
        );

        if (!mysqli_stmt_execute($stmtWrong)) {
            die("오답 저장 오류 : " . mysqli_error($conn));
        }

    }

}

// 점수 계산
$score = round(($correct / $total) * 100);

// 시험 기록 저장
$sql = "
INSERT INTO exams
(
    user_id,
    certificate_id,
    total_questions,
    correct_count,
    score,
    finished_at
)
VALUES
(?,?,?,?,?,NOW())
";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "iiiii",
    $user,
    $certificate,
    $total,
    $correct,
    $score
);

mysqli_stmt_execute($stmt);

// 포인트 지급
$point = $correct * 10;

mysqli_query(
    $conn,
    "UPDATE users
     SET point = point + $point
     WHERE id = $user"
);

// 현재 포인트 조회
$sql = "SELECT point FROM users WHERE id=?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $user);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$userInfo = mysqli_fetch_assoc($result);

$currentPoint = $userInfo['point'];

$_SESSION['point'] = $currentPoint;

// 결과 페이지에서 사용할 값 저장
$_SESSION['result_score'] = $score;
$_SESSION['result_correct'] = $correct;
$_SESSION['result_total'] = $total;
$_SESSION['result_point'] = $point;
$_SESSION['result_current_point'] = $currentPoint;

// 시험 세션 정리
unset($_SESSION['exam_ids']);
unset($_SESSION['exam_answers']);
unset($_SESSION['exam_current']);
unset($_SESSION['exam_start']);

// certificate_id는 결과 페이지에서 오답노트 버튼에 사용하므로 유지

header("Location: exam_result.php");
exit;