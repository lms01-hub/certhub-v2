<?php

session_start();

include "db.php";


if(!isset($_SESSION['user_id'])){

    header("Location: login.php");
    exit;

}


// 자격증 목록 가져오기

$sql = "
SELECT *
FROM certificates
ORDER BY id
";


$result = mysqli_query($conn,$sql);


?>


<!DOCTYPE html>

<html lang="ko">

<head>

<meta charset="UTF-8">

<title>CBT 시험 | CertHub</title>

<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/exam.css">

<link rel="preconnect" href="https://fonts.googleapis.com">

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@400;500;700;800&display=swap" rel="stylesheet">


</head>


<body>


<?php include "includes/header.php"; ?>



<div class="exam-container">



    <!-- Hero -->

    <section class="exam-hero">


        <div class="exam-badge-main">

            🚀 CERT HUB CBT CENTER

        </div>



        <h1>

            실전처럼 풀고,<br>
            자격증에 도전하세요.

        </h1>



        <p>

            실제 시험 환경과 비슷한 CBT 시스템으로<br>
            나의 실력을 확인하고 성장하세요.

        </p>



    </section>



    <?php if (
    isset($_SESSION['role'])
    && $_SESSION['role'] === 'admin'
): ?>

<div class="admin-exam-menu">

    <a href="admin/questions.php">
        ⚙ 관리자 문제 관리
    </a>

</div>

<?php endif; ?>



    <!-- 시험 카드 영역 -->

    <section class="exam-section">


        <div class="section-header">


            <h2>

            🎯 시험 선택

            </h2>


            <p>

            원하는 자격증 시험을 선택하세요.

            </p>


        </div>





        <div class="exam-grid">



        <?php while($cert=mysqli_fetch_assoc($result)){ ?>



            <div class="exam-card">


                <div class="exam-icon">

                    📚

                </div>



                <h2>

                    <?= htmlspecialchars($cert['name']) ?>

                </h2>



                <p class="exam-description">


                    <?= htmlspecialchars($cert['description']) ?>


                </p>




                <div class="exam-info">


                    <span class="exam-badge">

                        ⭐ 
                        <?= htmlspecialchars($cert['difficulty']) ?>

                    </span>



                    <span class="exam-badge">

                        📝 20문제

                    </span>



                    <span class="exam-badge">

                        ⏱ 30분

                    </span>


                </div>




<div class="exam-footer">

    <form action="exam_start.php" method="post">

        <input
            type="hidden"
            name="certificate_id"
            value="<?= $cert['id'] ?>">

        <button class="exam-start-btn">

            🚀 시험 시작하기

        </button>

    </form>

    <a
        href="wrong_note.php?certificate_id=<?= $cert['id'] ?>"
        class="wrong-btn">

        📒 오답노트

    </a>

</div>


                
</div>


          



        <?php } ?>


        </div>
        



    </section>




</div>




<?php include "includes/footer.php"; ?>



</body>

</html>