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



$total = count($_SESSION['exam_ids']);

$current = $_SESSION['exam_current'];



// 문제 번호 이동
if(isset($_GET['q'])){

    $move = (int)$_GET['q'];

    if($move >=0 && $move < $total){

        $_SESSION['exam_current']=$move;

    }

    header("Location: exam_play.php");
    exit;

}



// 답 저장
if($_SERVER['REQUEST_METHOD']=="POST"){


    $qid = $_SESSION['exam_ids'][$current];


    if(isset($_POST['answer'])){

        $_SESSION['exam_answers'][$qid]
        =
        (int)$_POST['answer'];

    }



    // 이전
    if(isset($_POST['prev'])){


        if($_SESSION['exam_current']>0){

            $_SESSION['exam_current']--;

        }


        header("Location: exam_play.php");
        exit;

    }



    // 다음

    if(isset($_POST['next'])){


        if($_SESSION['exam_current'] < $total-1){

            $_SESSION['exam_current']++;

        }
        else{

            header("Location: exam_submit.php");
            exit;

        }


        header("Location: exam_play.php");
        exit;


    }



}



// 현재 문제 가져오기

$current=$_SESSION['exam_current'];

$questionId=$_SESSION['exam_ids'][$current];



$sql="

SELECT questions.*,
certificates.name AS certificate_name

FROM questions

JOIN certificates

ON questions.certificate_id=certificates.id

WHERE questions.id=?

";



$stmt=mysqli_prepare($conn,$sql);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $questionId
);


mysqli_stmt_execute($stmt);


$result=mysqli_stmt_get_result($stmt);


$question=mysqli_fetch_assoc($result);



$selected = 
$_SESSION['exam_answers'][$questionId] ?? 0;
// 남은 시험 시간 계산
$limit = 30 * 60; // 30분

$elapsed = time() - $_SESSION['exam_start'];

$remaining = $limit - $elapsed;


// 시간이 끝난 경우 자동 제출
if($remaining <= 0){

    header("Location: exam_submit.php");
    exit;

}

?>

<!DOCTYPE html>
<html lang="ko">

<head>

<meta charset="UTF-8">

<title>CBT 시험 | CertHub</title>

<link rel="stylesheet" href="css/style.css">

<link rel="stylesheet" href="css/exam_play.css">

</head>


<body>


<?php include "includes/header.php"; ?>


<div class="cbt-container">


    <!-- 왼쪽 시험 영역 -->

    <div class="cbt-main">


        <div class="cbt-header">


            <div>

                <span class="cbt-badge">

                    <?= htmlspecialchars($question['certificate_name']) ?>

                </span>


                <h1>
                    CBT 시험
                </h1>


            </div>

            <div class="timer" id="timer">

                 ⏱ 계산중...

            </div>
            


        </div>




        <!-- 진행률 -->

        <div class="progress-box">


            <div>

                문제

                <?= $current+1 ?>

                /

                <?= $total ?>

            </div>



            <div class="progress">

                <div class="progress-bar" style="width: <?= (($current + 1) / $total) * 100 ?>%;"></div>

            </div>


        </div>





        <!-- 문제 -->

        <div class="question-box">


            <h2>

            <?= htmlspecialchars($question['question']) ?>

            </h2>


        </div>





        <!-- 보기 -->

        <form method="post" id="examForm">


        <div class="choices">



            <label class="choice">


            <input
            type="radio"
            name="answer"
            value="1"

            <?= $selected==1 ? "checked":"" ?>

            >


            <span>

            ① <?= htmlspecialchars($question['choice1']) ?>

            </span>


            </label>




            <label class="choice">


            <input
            type="radio"
            name="answer"
            value="2"

            <?= $selected==2 ? "checked":"" ?>

            >


            <span>

            ② <?= htmlspecialchars($question['choice2']) ?>

            </span>


            </label>




            <label class="choice">


            <input
            type="radio"
            name="answer"
            value="3"

            <?= $selected==3 ? "checked":"" ?>

            >


            <span>

            ③ <?= htmlspecialchars($question['choice3']) ?>

            </span>


            </label>





            <label class="choice">


            <input
            type="radio"
            name="answer"
            value="4"

            <?= $selected==4 ? "checked":"" ?>

            >


            <span>

            ④ <?= htmlspecialchars($question['choice4']) ?>

            </span>


            </label>



        </div>





        <!-- 버튼 -->


        <div class="cbt-buttons">


            <?php if($current>0){ ?>

            <button
            class="prev"
            name="prev">

                ← 이전

            </button>


            <?php } ?>




            <button
            class="next"
            name="next">


                <?=

                ($current==$total-1)

                ?

                "시험 제출"

                :

                "다음 문제 →"

                ?>


            </button>


        </div>



        </form>


    </div>






    <!-- 오른쪽 문제 번호 -->

    <div class="question-nav">


        <h3>

        문제 번호

        </h3>



        <div class="number-grid">


        <?php for($i=0;$i<$total;$i++){ ?>


            <?php

            $class="number";


            if($i==$current){

                $class.=" active";

            }


            $qid=$_SESSION['exam_ids'][$i];


            if(isset($_SESSION['exam_answers'][$qid])){

                $class.=" solved";

            }


            ?>



            <a

            href="exam_play.php?q=<?= $i ?>"

            class="<?= $class ?>">


                <?= $i+1 ?>


            </a>



        <?php } ?>



        </div>



    </div>



</div>



<?php include "includes/footer.php"; ?>

<script>

let examTime = <?= $remaining ?>;


const timer = document.getElementById("timer");



function updateTimer(){


    let min = Math.floor(examTime / 60);

    let sec = examTime % 60;


    min = String(min).padStart(2,"0");

    sec = String(sec).padStart(2,"0");


    timer.innerHTML = 
    "⏱ " + min + ":" + sec;



    if(examTime <= 0){

        location.href="exam_submit.php";

        return;

    }


    examTime--;

}


updateTimer();


setInterval(updateTimer,1000);


</script>
</body>

</html>