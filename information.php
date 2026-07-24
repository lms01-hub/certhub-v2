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


<section class="dept-hero">


    <div>


        <span class="badge">
            📡 Information Communication
        </span>


        <h1>
            정보통신과
        </h1>


        <p>
            네트워크 · 서버 · 백엔드 · 금융IT 분야의
            IT 인재로 성장하는 로드맵
        </p>


    </div>


</section>





<section class="roadmap">


<h2>
🎯 추천 성장 로드맵
</h2>



<div class="road-container">



<div class="road-card">

<h3>
1학년
</h3>

<p>
정보처리기능사
</p>

<p>
네트워크 기초
</p>

</div>



<div class="arrow">
↓
</div>




<div class="road-card">

<h3>
2학년
</h3>

<p>
네트워크관리사
</p>

<p>
리눅스마스터
</p>

<p>
SQLD
</p>

</div>



<div class="arrow">
↓
</div>




<div class="road-card">

<h3>
3학년
</h3>

<p>
포트폴리오 제작
</p>

<p>
취업 준비
</p>

</div>



</div>


</section>





<section class="recommend">


<h2>
📚 추천 자격증
</h2>



<div class="recommend-grid">



<div class="cert-box">

<h3>
정보처리기능사
</h3>

<p>
난이도 ⭐⭐☆
</p>

<p>
IT 기초 역량
</p>

</div>



<div class="cert-box">

<h3>
네트워크관리사
</h3>

<p>
난이도 ⭐⭐⭐
</p>

<p>
네트워크 엔지니어
</p>

</div>




<div class="cert-box">

<h3>
SQLD
</h3>

<p>
난이도 ⭐⭐⭐
</p>

<p>
데이터베이스 역량
</p>

</div>



<div class="cert-box">

<h3>
리눅스마스터
</h3>

<p>
난이도 ⭐⭐⭐
</p>

<p>
서버 운영 역량
</p>

</div>



</div>


</section>
<section class="career-section">


<h2>
💼 추천 취업 분야
</h2>



<div class="career-grid">


<div class="career-card">


<div class="career-icon">
💻
</div>


<h3>
백엔드 개발자
</h3>


<p>
Java<br>
Spring<br>
Database<br>
API 개발
</p>


</div>




<div class="career-card">


<div class="career-icon">
☁
</div>


<h3>
클라우드 엔지니어
</h3>


<p>
Linux<br>
AWS<br>
Docker<br>
Server
</p>


</div>





<div class="career-card">


<div class="career-icon">
🌐
</div>


<h3>
네트워크 엔지니어
</h3>


<p>
TCP/IP<br>
Network<br>
보안
</p>


</div>





<div class="career-card">


<div class="career-icon">
💰
</div>


<h3>
금융 IT 개발자
</h3>


<p>
Java<br>
SQL<br>
금융 시스템
</p>


</div>



</div>


</section>







<section class="company-section">


<h2>
🏢 추천 기업
</h2>



<div class="company-grid">



<div class="company-card">


<h3>
코스콤
</h3>


<p>
금융 IT 전문 기업
</p>


<span>
추천 기술
</span>

<p>
Java · SQL · 금융 시스템
</p>


</div>




<div class="company-card">


<h3>
한국거래소
</h3>


<p>
대한민국 금융시장 운영기관
</p>


<span>
추천 기술
</span>

<p>
Java · Database · Infra
</p>


</div>





<div class="company-card">


<h3>
IBK시스템
</h3>


<p>
금융 시스템 개발 기업
</p>


<span>
추천 기술
</span>

<p>
Backend · SQL
</p>


</div>





<div class="company-card">


<h3>
LG CNS
</h3>


<p>
IT 서비스 기업
</p>


<span>
추천 기술
</span>

<p>
Cloud · Java · DevOps
</p>


</div>



</div>


</section>



<?php include "includes/footer.php"; ?>


</body>

</html>