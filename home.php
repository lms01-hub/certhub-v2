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

<title>CertHub</title>

<link rel="stylesheet" href="css/style.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@400;500;700;800&display=swap" rel="stylesheet">
<script src="js/main.js" defer></script>

</head>


<body>



<?php include "includes/header.php"; ?>
<?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>

<section class="admin-access-bar">

    <div>

        <span>
            🛠 관리자 계정으로 접속 중입니다.
        </span>

        <a href="admin/dashboard.php">
            관리자 대시보드 이동 →
        </a>

    </div>

</section>

<?php endif; ?>



<section class="hero">

    <div class="hero-left">

        <span class="badge">
            🚀 인천전자마이스터고 학생들을 위한 플랫폼
        </span>

        <h1>
            자격증부터 취업까지,<br>
            한 곳에서 준비하세요.
        </h1>

        <p>
            학과별 추천 자격증,
            CBT 문제풀이,
            취업 정보,
            기업 정보를 제공합니다.
        </p>

        <div class="hero-buttons">

            <button onclick="location.href='quiz.php'">
                📝 오늘의 문제
            </button>

            <button class="white-btn">
                💼 취업 정보
            </button>

        </div>

    </div>

    <div class="hero-right">

        <div class="floating-card card1">
            💻 SQLD
        </div>

        <div class="floating-card card2">
            🌐 Network
        </div>

        <div class="floating-card card3">
            ☁ Linux
        </div>

        <div class="main-circle">

            <h2>📚</h2>

            <h3>CertHub</h3>

            <p>오늘도 성장중</p>

        </div>

    </div>

</section>

<section class="department">


    <div class="section-title">

        <h2>
            🎓 학과별 추천 로드맵
        </h2>

        <p>
            나에게 맞는 자격증과 취업 분야를 확인하세요.
        </p>

    </div>



    <div class="department-grid">



        <div class="department-card"
        onclick="alert('준비중입니다.')">

            <div class="icon">
                📡
            </div>


            <h3>
                정보통신과
            </h3>


            <p>
                네트워크 · 서버 · 금융IT
            </p>


            <span>
                추천 자격증 →
            </span>


        </div>




        <div class="department-card">


            <div class="icon">
                ⚡
            </div>


            <h3>
                전자제어과
            </h3>


            <p>
                임베디드 · 반도체 · 제어
            </p>


            <span>
                추천 자격증 →
            </span>


        </div>




        <div class="department-card">
        

            <div class="icon">
                🤖
            </div>


            <h3>
                인공지능전자과
            </h3>


            <p>
                AI · 데이터 · 개발
            </p>


            <span>
                추천 자격증 →
            </span>


        </div>




        <div class="department-card">


            <div class="icon">
                🔌
            </div>


            <h3>
                전자회로과
            </h3>


            <p>
                회로 · 전자 · 임베디드
            </p>


            <span>
                추천 자격증 →
            </span>


        </div>



    </div>


</section>




<section class="dashboard">


<div class="stat-card">

<div class="stat-icon">
⭐
</div>

<h3>
Point
</h3>

<strong>
<?= $_SESSION['point'] ?? 0 ?>P
</strong>

<p>
학습 보상
</p>

</div>



<div class="stat-card">

<div class="stat-icon">
🔥
</div>

<h3>
Level
</h3>

<strong>
Lv.1
</strong>

<p>
성장중
</p>

</div>




<div class="stat-card">

<div class="stat-icon">
🏆
</div>

<h3>
Ranking
</h3>

<strong>
TOP 10
</strong>

<p>
나의 위치
</p>

</div>





<div class="stat-card">

<div class="stat-icon">
📚
</div>

<h3>
오늘 학습
</h3>

<strong>
12문제
</strong>

<p>
풀이 완료
</p>

</div>


</section>

<section class="job-section">


    <div class="section-title">

        <h2>
            💼 추천 취업 분야
        </h2>

        <p>
            나의 전공과 관심 분야에 맞는 진로를 찾아보세요.
        </p>

    </div>




    <div class="job-grid">



        <div class="job-card">


            <div class="job-icon">
                💰
            </div>


            <h3>
                금융 IT
            </h3>


            <p>
                금융 시스템 개발<br>
                데이터 처리<br>
                보안
            </p>


            <div class="company">
                코스콤 · 한국거래소
            </div>


        </div>





        <div class="job-card">


            <div class="job-icon">
                💻
            </div>


            <h3>
                백엔드 개발
            </h3>


            <p>
                Java<br>
                Spring<br>
                Database
            </p>


            <div class="company">
                SI · IT 기업
            </div>


        </div>





        <div class="job-card">


            <div class="job-icon">
                ☁
            </div>


            <h3>
                클라우드
            </h3>


            <p>
                Linux<br>
                AWS<br>
                서버 운영
            </p>


            <div class="company">
                Cloud Engineer
            </div>


        </div>





        <div class="job-card">


            <div class="job-icon">
                🔐
            </div>


            <h3>
                정보보안
            </h3>


            <p>
                네트워크 보안<br>
                취약점 분석<br>
                관제
            </p>


            <div class="company">
                Security Engineer
            </div>


        </div>


    </div>


</section>





<section class="certificate-section">


<h2>
🔥 인기 자격증
</h2>




<div class="slider">


<button class="slide-btn">
←
</button>



<div class="slider-box">



<div class="slider-track">



<div class="cert-card">

<h3>
정보처리기사
</h3>


<p>
⭐⭐⭐⭐⭐
</p>


<p>
IT 대표 자격증
</p>


</div>





<div class="cert-card">

<h3>
SQLD
</h3>


<p>
⭐⭐⭐⭐
</p>


<p>
데이터 전문가
</p>


</div>






<div class="cert-card">

<h3>
네트워크관리사
</h3>


<p>
⭐⭐⭐⭐
</p>


<p>
네트워크 기초
</p>


</div>






<div class="cert-card">

<h3>
리눅스마스터
</h3>


<p>
⭐⭐⭐⭐
</p>


<p>
서버 관리
</p>


</div>




</div>



</div>





<button class="slide-btn">
→
</button>


</div>


</section>







<section class="goal">


<h2>
오늘의 학습 목표
</h2>


<div class="progress">


<div></div>


</div>


<p>
오늘 20문제 풀이 추천
</p>


</section>





<?php include "includes/footer.php"; ?>

<!-- 스크롤 이동 버튼 -->

<div class="scroll-btn">

<button onclick="goTop()">
↑
<br>
TOP
</button>


<button onclick="goBottom()">
↓
<br>
BOTTOM
</button>

</div>

</body>

</html>