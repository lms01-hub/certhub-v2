<?php

session_start();

if(!isset($_SESSION['nickname'])){
    header("Location: login.php");
    exit;
}

?>


<!DOCTYPE html>

<html lang="ko">

<head>

<meta charset="UTF-8">

<title>정보통신과 | CertHub</title>

<link rel="stylesheet" href="css/style.css">

</head>


<body>


<?php include "includes/header.php"; ?>



<section class="department-detail">


<h1>
📡 정보통신과
</h1>


<p>
네트워크 · 서버 · 백엔드 · 금융IT 분야로 성장하는 로드맵
</p>


</section>



<?php include "includes/footer.php"; ?>


</body>

</html>