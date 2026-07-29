<?php

session_start();

include "db.php";


// 로그인 확인
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}


// GET 값 확인
$question_id =
    isset($_GET['question_id'])
        ? (int)$_GET['question_id']
        : 0;

$certificate_id =
    isset($_GET['certificate_id'])
        ? (int)$_GET['certificate_id']
        : 0;


if ($question_id <= 0 || $certificate_id <= 0) {
    header("Location: exam.php");
    exit;
}


$user_id = (int)$_SESSION['user_id'];


// 본인의 오답인지 확인
$sql = "
    SELECT
        wa.id,
        q.id AS question_id
    FROM wrong_answers AS wa

    INNER JOIN questions AS q
        ON wa.question_id = q.id

    WHERE wa.user_id = ?
    AND wa.certificate_id = ?
    AND wa.question_id = ?

    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    exit("오답 문제 확인 중 오류가 발생했습니다.");
}


mysqli_stmt_bind_param(
    $stmt,
    "iii",
    $user_id,
    $certificate_id,
    $question_id
);


mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$wrong_answer = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


if (!$wrong_answer) {
    header(
        "Location: wrong_note.php?certificate_id="
        . $certificate_id
    );
    exit;
}


// 한 문제 시험 세션 생성
$_SESSION['exam_ids'] = [$question_id];
$_SESSION['exam_answers'] = [];
$_SESSION['exam_current'] = 0;
$_SESSION['exam_total'] = 1;
$_SESSION['exam_start'] = time();
$_SESSION['certificate_id'] = $certificate_id;
$_SESSION['exam_mode'] = 'wrong_retry';


// 기존 결과 세션 제거
unset($_SESSION['result_score']);
unset($_SESSION['result_correct']);
unset($_SESSION['result_wrong']);
unset($_SESSION['result_unanswered']);
unset($_SESSION['result_total']);
unset($_SESSION['result_point']);
unset($_SESSION['result_current_point']);
unset($_SESSION['result_is_passed']);
unset($_SESSION['result_time_over']);


header("Location: exam_play.php");
exit;