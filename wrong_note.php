<?php

session_start();

include "db.php";


$user_id = $_SESSION['user_id'];

if(!isset($_GET['certificate_id'])){
    die("잘못된 접근입니다.");
}

$certificate_id = (int)$_GET['certificate_id'];


$user_id=$_SESSION['user_id'];



$sql="

SELECT

wrong_answers.my_answer,

questions.*

FROM wrong_answers


JOIN questions

ON wrong_answers.question_id = questions.id


WHERE 
wrong_answers.user_id=?
AND
wrong_answers.certificate_id=?

ORDER BY wrong_answers.created_at DESC

";



$stmt=mysqli_prepare($conn,$sql);


mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $user_id,
    $certificate_id
);


mysqli_stmt_execute($stmt);


$result=mysqli_stmt_get_result($stmt);



$count=mysqli_num_rows($result);



?>
<!DOCTYPE html>
<html lang="ko">

<head>

<meta charset="UTF-8">

<title>오답노트 | CertHub</title>

<link rel="stylesheet" href="css/style.css">

<link rel="stylesheet" href="css/wrong_note.css">

</head>


<body>


<?php include "includes/header.php"; ?>


<div class="wrong-container">


    <div class="wrong-header">

        <h1>
            📒 나의 오답노트
        </h1>

        <p>
            틀린 문제를 다시 확인하고 실력을 향상하세요.
        </p>


        <div class="wrong-count">

            총 <?= $count ?>개의 오답

        </div>


    </div>





    <div class="wrong-list">



    <?php if($count==0){ ?>


        <div class="empty-box">

            🎉

            <h2>
                아직 오답이 없습니다.
            </h2>

            <p>
                시험을 풀고 틀린 문제를 확인해보세요.
            </p>

        </div>



    <?php } ?>





    <?php while($row=mysqli_fetch_assoc($result)){ ?>


        <div class="wrong-card">


            <div class="question-title">

                Q.

                <?= htmlspecialchars($row['question']) ?>


            </div>




            <div class="answer-box">


                <div class="my-answer">


                    ❌ 내 답

                    <strong>

                    <?= $row['my_answer'] ?>번

                    </strong>


                </div>




                <div class="correct-answer">


                    ✅ 정답

                    <strong>

                    <?= $row['answer'] ?>번

                    </strong>


                </div>


            </div>






            <div class="choices">


                <p>
                ① <?= htmlspecialchars($row['choice1']) ?>
                </p>


                <p>
                ② <?= htmlspecialchars($row['choice2']) ?>
                </p>


                <p>
                ③ <?= htmlspecialchars($row['choice3']) ?>
                </p>


                <p>
                ④ <?= htmlspecialchars($row['choice4']) ?>
                </p>


            </div>






            <div class="explanation">


                💡 해설

                <br>

                <?= htmlspecialchars($row['explanation']) ?>


            </div>



        </div>



    <?php } ?>



    </div>


</div>



<?php include "includes/footer.php"; ?>


</body>

</html>