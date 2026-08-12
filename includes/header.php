<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<header>

    <div class="logo">
        CertHub<span>.</span>
    </div>

    <nav>

        <a href="home.php">🏠홈</a>

        <a href="certificate.php">📚자격증</a>

        <a href="exam.php">🎯CBT</a>

        <a href="information.php">💼취업정보</a>

        <a href="ranking.php">🏆랭킹</a>

        <a href="mypage.php">👤마이페이지</a>

    </nav>

    <div class="user">

        👋 <?= htmlspecialchars($_SESSION['nickname']) ?>님

        <a href="logout.php">로그아웃</a>

    </div>

</header>