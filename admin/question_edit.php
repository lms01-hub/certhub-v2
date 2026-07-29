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


if(!isset($_GET['id'])){

    die("잘못된 접근");

}


$id = $_GET['id'];



// 기존 문제 가져오기

$sql = "

SELECT *

FROM questions

WHERE id=?

";


$stmt=mysqli_prepare($conn,$sql);


mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id
);


mysqli_stmt_execute($stmt);


$result=mysqli_stmt_get_result($stmt);


$question=mysqli_fetch_assoc($result);



if(!$question){

    die("문제를 찾을 수 없습니다.");

}



// 수정 처리

if($_SERVER['REQUEST_METHOD']=="POST"){


    $difficulty=$_POST['difficulty'];

    $text=$_POST['question'];

    $choice1=$_POST['choice1'];
    $choice2=$_POST['choice2'];
    $choice3=$_POST['choice3'];
    $choice4=$_POST['choice4'];

    $answer=$_POST['answer'];

    $explanation=$_POST['explanation'];



    $sql="

    UPDATE questions SET

    difficulty=?,

    question=?,

    choice1=?,

    choice2=?,

    choice3=?,

    choice4=?,

    answer=?,

    explanation=?


    WHERE id=?

    ";


    $stmt=mysqli_prepare($conn,$sql);


    mysqli_stmt_bind_param(
        $stmt,
        "ssssssisi",
        $difficulty,
        $text,
        $choice1,
        $choice2,
        $choice3,
        $choice4,
        $answer,
        $explanation,
        $id
    );


    mysqli_stmt_execute($stmt);


    header("Location: questions.php");

    exit;

}



?>


<!DOCTYPE html>

<html lang="ko">

<head>

<meta charset="UTF-8">

<title>문제 수정</title>


<link rel="stylesheet" href="../css/style.css">

<link rel="stylesheet" href="../css/admin.css">


</head>


<body>



<div class="admin-container">


<h1>✏ 문제 수정</h1>



<form method="post">



<label>난이도</label>


<select name="difficulty">


<option value="easy"
<?= $question['difficulty']=="easy"?"selected":"" ?>>
하
</option>


<option value="normal"
<?= $question['difficulty']=="normal"?"selected":"" ?>>
중
</option>


<option value="hard"
<?= $question['difficulty']=="hard"?"selected":"" ?>>
상
</option>


</select>




<label>문제</label>

<textarea name="question">

<?=htmlspecialchars($question['question'])?>

</textarea>




<label>①</label>

<input 
name="choice1"
value="<?=htmlspecialchars($question['choice1'])?>">



<label>②</label>

<input 
name="choice2"
value="<?=htmlspecialchars($question['choice2'])?>">



<label>③</label>

<input 
name="choice3"
value="<?=htmlspecialchars($question['choice3'])?>">



<label>④</label>

<input 
name="choice4"
value="<?=htmlspecialchars($question['choice4'])?>">





<label>정답</label>


<select name="answer">


<?php for($i=1;$i<=4;$i++){ ?>


<option value="<?=$i?>"
<?= $question['answer']==$i?"selected":"" ?>>

<?=$i?>

</option>


<?php } ?>


</select>





<label>해설</label>


<textarea name="explanation">

<?=htmlspecialchars($question['explanation'])?>

</textarea>




<button class="add-btn">

수정 완료

</button>



</form>



</div>



</body>

</html>