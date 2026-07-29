<?php

session_start();

include "../db.php";


if(!isset($_SESSION['user_id'])){

    header("Location: ../login.php");
    exit;

}


if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit("관리자만 접근 가능합니다.");
}


if(!isset($_GET['id'])){

    die("잘못된 접근");

}


$id = $_GET['id'];



$sql = "

DELETE FROM questions

WHERE id=?

";


$stmt=mysqli_prepare($conn,$sql);


mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id
);


mysqli_stmt_execute($stmt);



header("Location: questions.php");

exit;

?>