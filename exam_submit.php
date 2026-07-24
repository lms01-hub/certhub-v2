<?php

session_start();
include "db.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

if(!isset($_SESSION['exam_ids'])){
    header("Location: exam.php");
    exit;
}

$correct=0;

foreach($_SESSION['exam_ids'] as $id){

    $sql="SELECT answer FROM questions WHERE id=?";

    $stmt=mysqli_prepare($conn,$sql);

    mysqli_stmt_bind_param($stmt,"i",$id);

    mysqli_stmt_execute($stmt);

    $result=mysqli_stmt_get_result($stmt);

    $row=mysqli_fetch_assoc($result);

    $userAnswer=$_SESSION['exam_answers'][$id] ?? 0;

    if($userAnswer==$row['answer']){

        $correct++;

    }

}

$total=count($_SESSION['exam_ids']);

$score=round(($correct/$total)*100);
// 시험기록 저장

$certificate=$_SESSION['certificate_id'];

$user=$_SESSION['user_id'];

$sql="INSERT INTO exams
(
user_id,
certificate_id,
total_questions,
correct_count,
score
)

VALUES

(?,?,?,?,?)";

$stmt=mysqli_prepare($conn,$sql);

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
$point=$correct*10;

mysqli_query(

$conn,

"UPDATE users
SET point=point+$point
WHERE id=".$user

);
// 현재 포인트 다시 조회

$sql = "SELECT point FROM users WHERE id=?";

$stmt = mysqli_prepare($conn,$sql);

mysqli_stmt_bind_param($stmt,"i",$user);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$userInfo = mysqli_fetch_assoc($result);

$currentPoint = $userInfo['point'];
$_SESSION['point']+=$point;

unset($_SESSION['exam_ids']);

unset($_SESSION['exam_answers']);

unset($_SESSION['exam_current']);

unset($_SESSION['certificate_id']);
?>

<!DOCTYPE html>

<html lang="ko">

<head>

<meta charset="UTF-8">

<title>시험 결과</title>

<link rel="stylesheet" href="css/style.css">

</head>

<body>

<?php include "includes/header.php"; ?>

<div class="exam-result">
<div class="emoji">
🎉
</div>

<h1>

시험 완료

</h1>

<div class="exam-score">

<?= $score ?>점

</div>

<div class="exam-info">

<div class="info-card">

<h3>

정답

</h3>

<strong>

<?= $correct ?>

/

<?= $total ?>

</strong>

</div>

<div class="info-card">

<h3>

획득 포인트

</h3>

<strong>

+<?= $point ?>P

</strong>

</div>

</div>

<div class="point-card">

<h2>

현재 보유 포인트

</h2>

<strong>

<?= number_format($currentPoint) ?> P

</strong>

</div>

<div class="exam-buttons">

<a href="exam.php">

<button class="retry">

다시 시험보기

</button>

</a>

<a href="home.php">

<button class="home">

홈으로

</button>

</a>

</div>

<?php include "includes/footer.php"; ?>

</body>

</html>