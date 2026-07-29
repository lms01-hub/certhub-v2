<?php

session_start();
include "../db.php";

if(!isset($_SESSION['user_id'])){
    header("Location:../login.php");
    exit;
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit("관리자만 접근 가능합니다.");
}

// 자격증 목록
$certResult = mysqli_query($conn,"SELECT * FROM certificates ORDER BY id");
$deptResult = mysqli_query($conn,"
SELECT *
FROM departments
ORDER BY id
");
if($_SERVER['REQUEST_METHOD']=="POST"){
    $department = $_POST['department_id'];
    $certificate = $_POST['certificate_id'];
    $difficulty  = $_POST['difficulty'];
    $question    = trim($_POST['question']);

    $choice1 = trim($_POST['choice1']);
    $choice2 = trim($_POST['choice2']);
    $choice3 = trim($_POST['choice3']);
    $choice4 = trim($_POST['choice4']);

    $answer = $_POST['answer'];

    $explanation = trim($_POST['explanation']);

    $sql="

    INSERT INTO questions
(
    department_id,
    certificate_id,
    difficulty,
    question,
    choice1,
    choice2,
    choice3,
    choice4,
    answer,
    explanation
)

VALUES

(?,?,?,?,?,?,?,?,?,?)

    ";

    $stmt=mysqli_prepare($conn,$sql);

    mysqli_stmt_bind_param(
    $stmt,
    "iissssssis",
    $department,
    $certificate,
    $difficulty,
    $question,
    $choice1,
    $choice2,
    $choice3,
    $choice4,
    $answer,
    $explanation
);

    if(!mysqli_stmt_execute($stmt)){
    die(mysqli_error($conn));
}

    header("Location: questions.php");
    exit;

}

?>

<!DOCTYPE html>

<html lang="ko">

<head>

<meta charset="UTF-8">

<title>문제 추가</title>

<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/admin.css">

</head>

<body>

<div class="admin-container">

<h1>➕ 문제 추가</h1>

<form method="post">
<label>학과</label>

<select name="department_id">

<?php while($dept=mysqli_fetch_assoc($deptResult)){ ?>

<option value="<?= $dept['id'] ?>">

<?= htmlspecialchars($dept['name']) ?>

</option>

<?php } ?>

</select>
<label>자격증</label>

<select name="certificate_id">

<?php while($cert=mysqli_fetch_assoc($certResult)){ ?>

<option value="<?= $cert['id'] ?>">

<?= htmlspecialchars($cert['name']) ?>

</option>

<?php } ?>

</select>

<label>난이도</label>

<select name="difficulty">

    <option value="easy">하</option>

    <option value="normal" selected>중</option>

    <option value="hard">상</option>

</select>

<label>문제</label>

<textarea name="question" required></textarea>

<label>①</label>

<input type="text" name="choice1" required>

<label>②</label>

<input type="text" name="choice2" required>

<label>③</label>

<input type="text" name="choice3" required>

<label>④</label>

<input type="text" name="choice4" required>

<label>정답</label>

<select name="answer">

<option value="1">1</option>
<option value="2">2</option>
<option value="3">3</option>
<option value="4">4</option>

</select>

<label>해설</label>

<textarea name="explanation"></textarea>

<br><br>

<button class="add-btn">

문제 등록

</button>

</form>

</div>

</body>

</html>