<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit("관리자만 접근 가능합니다.");
}
?>

<!DOCTYPE html>

<html lang="ko">

<head>

<meta charset="UTF-8">

<title>관리자</title>

<link rel="stylesheet" href="../css/style.css">

</head>

<body>

<h1>관리자 페이지</h1>

<hr>

<p>

<a href="questions.php">

문제 관리

</a>

</p>

</body>

</html>