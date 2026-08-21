<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = basename($_SERVER['PHP_SELF']);

$nickname =
    $_SESSION['nickname']
    ?? '사용자';

?>

<header class="site-header">

    <div class="site-header-inner">


        <!-- Logo -->

        <a
            href="home.php"
            class="site-logo"
        >
            CertHub<span>.</span>
        </a>


        <!-- PC Navigation -->

        <nav
            class="site-nav"
            id="siteNav"
        >

            <a
                href="home.php"
                class="<?= $currentPage === 'home.php'
                    ? 'active'
                    : ''
                ?>"
            >
                <span>🏠</span>
                홈
            </a>


            <a
                href="certificate.php"
                class="<?= in_array(
                    $currentPage,
                    [
                        'certificate.php',
                        'certification.php'
                    ]
                )
                    ? 'active'
                    : ''
                ?>"
            >
                <span>📚</span>
                자격증
            </a>


            <a
                href="exam.php"
                class="<?= in_array(
                    $currentPage,
                    [
                        'exam.php',
                        'exam_start.php',
                        'exam_play.php',
                        'exam_result.php'
                    ]
                )
                    ? 'active'
                    : ''
                ?>"
            >
                <span>🎯</span>
                CBT
            </a>


            <a
                href="information.php"
                class="<?= $currentPage === 'information.php'
                    ? 'active'
                    : ''
                ?>"
            >
                <span>💼</span>
                취업정보
            </a>


            <a
                href="ranking.php"
                class="<?= $currentPage === 'ranking.php'
                    ? 'active'
                    : ''
                ?>"
            >
                <span>🏆</span>
                랭킹
            </a>


            <a
                href="mypage.php"
                class="<?= in_array(
                    $currentPage,
                    [
                        'mypage.php',
                        'wrong_note.php',
                        'wrong_retry.php'
                    ]
                )
                    ? 'active'
                    : ''
                ?>"
            >
                <span>👤</span>
                마이페이지
            </a>


            <!-- 모바일에서만 표시 -->

            <div class="mobile-user-area">

                <div class="mobile-user-info">

                    <span>
                        👋
                    </span>

                    <strong>
                        <?= htmlspecialchars(
                            $nickname,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </strong>

                    <small>
                        님
                    </small>

                </div>


                <a
                    href="logout.php"
                    class="mobile-logout-btn"
                >
                    로그아웃
                </a>

            </div>

        </nav>


        <!-- PC User -->

        <div class="site-user">

            <div class="site-user-profile">

                <span class="site-user-icon">
                    👋
                </span>

                <span>
                    <strong>
                        <?= htmlspecialchars(
                            $nickname,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </strong>
                    님
                </span>

            </div>


            <a
                href="logout.php"
                class="site-logout-btn"
            >
                로그아웃
            </a>

        </div>


        <!-- Mobile Menu -->

        <button
            type="button"
            class="mobile-menu-btn"
            id="mobileMenuBtn"
            aria-label="메뉴 열기"
            aria-expanded="false"
        >

            <span></span>
            <span></span>
            <span></span>

        </button>


    </div>

</header>