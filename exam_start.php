<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_POST['certificate_id'])) {
    header("Location: exam.php");
    exit;
}

$certificate_id = (int)$_POST['certificate_id'];
// 이전 시험 세션 삭제
unset($_SESSION['exam_questions']);
unset($_SESSION['exam_index']);
unset($_SESSION['exam_ids']);
unset($_SESSION['exam_current']);
unset($_SESSION['exam_answers']);
unset($_SESSION['exam_start']);
// 랜덤 문제 ID만 가져오기
$sql = "
SELECT id
FROM questions
WHERE certificate_id=?
ORDER BY RAND()
LIMIT 10
";

$stmt = mysqli_prepare($conn,$sql);
mysqli_stmt_bind_param($stmt,"i",$certificate_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$examIds=[];

while($row=mysqli_fetch_assoc($result)){
    $examIds[]=$row['id'];
}

// 문제가 없으면
if(count($examIds)==0){
    die("등록된 문제가 없습니다.");
}
// 이전 오답노트 초기화

$deleteSql = "

DELETE FROM wrong_answers
WHERE user_id=?
AND certificate_id=?

";


$deleteStmt = mysqli_prepare($conn,$deleteSql);


mysqli_stmt_bind_param(
    $deleteStmt,
    "ii",
    $_SESSION['user_id'],
    $certificate_id
);


mysqli_stmt_execute($deleteStmt);
// 시험 세션 생성
$_SESSION['exam_ids']=$examIds;
$_SESSION['exam_current']=0;
$_SESSION['exam_answers']=[];
$_SESSION['certificate_id']=$certificate_id;

// 시험 시작 시간
$_SESSION['exam_start']=time();

header("Location: exam_play.php");
exit;