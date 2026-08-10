<?php

session_start();

include "db.php";


// 로그인 확인
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}


// POST 요청만 허용
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: exam.php");
    exit;
}


$user_id = (int)$_SESSION['user_id'];

$wrong_answer_id =
    isset($_POST['wrong_answer_id'])
        ? (int)$_POST['wrong_answer_id']
        : 0;

$certificate_id =
    isset($_POST['certificate_id'])
        ? (int)$_POST['certificate_id']
        : 0;


if (
    $wrong_answer_id <= 0
    || $certificate_id <= 0
) {
    header("Location: exam.php");
    exit;
}


/*
 * 본인의 오답만 삭제 가능
 */
$sql = "
    DELETE FROM wrong_answers
    WHERE id = ?
    AND user_id = ?
    AND certificate_id = ?
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    exit("오답 삭제 준비 중 오류가 발생했습니다.");
}


mysqli_stmt_bind_param(
    $stmt,
    "iii",
    $wrong_answer_id,
    $user_id,
    $certificate_id
);


if (!mysqli_stmt_execute($stmt)) {
    exit("오답을 삭제하는 중 오류가 발생했습니다.");
}


mysqli_stmt_close($stmt);


header(
    "Location: wrong_note.php?certificate_id="
    . $certificate_id
    . "&deleted=1"
);

exit;