<?php

session_start();

require_once "../db.php";


if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}


if (
    !isset($_SESSION['role'])
    || $_SESSION['role'] !== 'admin'
) {
    http_response_code(403);
    exit("관리자만 접근 가능합니다.");
}


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: questions.php");
    exit;
}


$csrfToken =
    $_POST['csrf_token'] ?? '';


if (
    empty($_SESSION['admin_csrf_token'])
    ||
    !hash_equals(
        $_SESSION['admin_csrf_token'],
        $csrfToken
    )
) {
    exit("잘못된 요청입니다.");
}


$id =
    isset($_POST['id'])
        ? (int)$_POST['id']
        : 0;


if ($id <= 0) {
    header("Location: questions.php");
    exit;
}


$sql = "
    DELETE FROM questions
    WHERE id = ?
";


$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


if (!$stmt) {
    exit("문제 삭제 준비 중 오류가 발생했습니다.");
}


mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id
);


if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    exit("문제를 삭제하는 중 오류가 발생했습니다.");
}


mysqli_stmt_close($stmt);


header(
    "Location: questions.php?deleted=1"
);

exit;