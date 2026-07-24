<?php

session_start();

include "../db.php";


// 로그인 확인

if(!isset($_SESSION['user_id'])){

    header("Location: ../login.php");
    exit;

}



// 자격증 목록 가져오기

$sql = "
SELECT *
FROM certificates
ORDER BY id
";

$result = mysqli_query($conn,$sql);



// 문제 등록 처리

if($_SERVER["REQUEST_METHOD"] == "POST"){


    $certificate_id = $_POST['certificate_id'];

    $question = $_POST['question'];

    $choice1 = $_POST['choice1'];
    $choice2 = $_POST['choice2'];
    $choice3 = $_POST['choice3'];
    $choice4 = $_POST['choice4'];

    $answer = $_POST['answer'];

    $explanation = $_POST['explanation'];

    $difficulty = $_POST['difficulty'];



    $sql = "
    INSERT INTO questions
    (
        certificate_id,
        question,
        choice1,
        choice2,
        choice3,
        choice4,
        answer,
        explanation,
        difficulty
    )
    VALUES
    (?,?,?,?,?,?,?,?,?)
    ";



    $stmt = mysqli_prepare($conn,$sql);



    mysqli_stmt_bind_param(
        $stmt,
        "isssssiss",
        $certificate_id,
        $question,
        $choice1,
        $choice2,
        $choice3,
        $choice4,
        $answer,
        $explanation,
        $difficulty
    );



    if(mysqli_stmt_execute($stmt)){


        echo "
        <script>
        alert('문제 등록 완료!');
        location.href='question_write.php';
        </script>
        ";


    }else{


        echo mysqli_error($conn);


    }


}


?>


<!DOCTYPE html>

<html lang="ko">

<head>

<meta charset="UTF-8">

<title>문제 등록 | CertHub</title>

<link rel="stylesheet" href="../css/style.css">


</head>


<body>


<div class="admin-container">


<h1>
📝 문제 등록
</h1>



<form method="post">



<label>
자격증 선택
</label>


<select name="certificate_id">


<?php while($cert=mysqli_fetch_assoc($result)){ ?>


<option value="<?= $cert['id'] ?>">

<?= htmlspecialchars($cert['name']) ?>

</option>


<?php } ?>


</select>




<label>
문제
</label>


<textarea
name="question"
placeholder="문제를 입력하세요"
required></textarea>





<label>
보기 1
</label>

<input
type="text"
name="choice1"
required>





<label>
보기 2
</label>

<input
type="text"
name="choice2"
required>





<label>
보기 3
</label>

<input
type="text"
name="choice3"
required>





<label>
보기 4
</label>

<input
type="text"
name="choice4"
required>





<label>
정답 번호
</label>


<select name="answer">

<option value="1">
1번
</option>

<option value="2">
2번
</option>

<option value="3">
3번
</option>

<option value="4">
4번
</option>


</select>





<label>
해설
</label>


<textarea

name="explanation"

placeholder="문제 해설 입력">

</textarea>





<label>
난이도
</label>


<select name="difficulty">


<option value="easy">
쉬움
</option>


<option value="normal">
보통
</option>


<option value="hard">
어려움
</option>


</select>




<button type="submit">

문제 등록

</button>



</form>



</div>


</body>

</html>