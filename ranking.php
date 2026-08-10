<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

include "db.php";


$current_user_id =
    isset($_SESSION['user_id'])
        ? (int)$_SESSION['user_id']
        : 0;


/*
 * =========================================
 * 전체 랭킹 조회
 *
 * 정렬 기준
 * 1. 포인트 높은 순
 * 2. 레벨 높은 순
 * 3. 가입일 빠른 순
 * =========================================
 */

$sql = "
    SELECT
        id,
        nickname,
        point,
        level,
        streak,
        created_at
    FROM users
    ORDER BY
        point DESC,
        level DESC,
        created_at ASC
";


$result = mysqli_query(
    $conn,
    $sql
);


if (!$result) {

    die(
        "랭킹 정보를 불러오는 중 오류가 발생했습니다."
    );
}


$ranking_list = [];

$rank = 1;

$my_rank = null;
$my_data = null;


while ($row = mysqli_fetch_assoc($result)) {

    $row['rank'] = $rank;

    $ranking_list[] = $row;


    if (
        $current_user_id > 0
        && (int)$row['id'] === $current_user_id
    ) {

        $my_rank = $rank;
        $my_data = $row;
    }


    $rank++;
}


?>

<!DOCTYPE html>
<html lang="ko">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        랭킹 | CertHub
    </title>


    <link
        rel="stylesheet"
        href="css/style.css"
    >


    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@400;500;700;800&display=swap"
        rel="stylesheet"
    >

</head>


<body class="ranking-body">


<header class="ranking-header">

    <div class="ranking-header-inner">

        <a
            href="home.php"
            class="ranking-logo"
        >
            CertHub
        </a>


        <nav class="ranking-nav">

            <a href="home.php">
                홈
            </a>

            <a href="exam.php">
                CBT
            </a>

            <a href="wrong_note.php">
                오답노트
            </a>

            <a
                href="ranking.php"
                class="active"
            >
                랭킹
            </a>

            <a href="mypage.php">
                마이페이지
            </a>

        </nav>

    </div>

</header>


<main class="ranking-container">


    <!-- 페이지 제목 -->

    <section class="ranking-intro">

        <div>

            <span class="ranking-eyebrow">
                CERTHUB RANKING
            </span>


            <h1>
                🏆 학습 랭킹
            </h1>


            <p>
                포인트를 모으고
                CertHub 랭킹에 도전해보세요.
            </p>

        </div>


        <a
            href="home.php"
            class="ranking-home-button"
        >
            홈으로 돌아가기
        </a>

    </section>



    <!-- TOP 3 -->

    <?php if (!empty($ranking_list)): ?>

        <section class="ranking-top-three">


            <?php
            $top_three = array_slice(
                $ranking_list,
                0,
                3
            );
            ?>


            <?php foreach ($top_three as $user): ?>

                <?php

                $user_rank =
                    (int)$user['rank'];

                $rank_class =
                    "rank-" . $user_rank;


                if ($user_rank === 1) {

                    $medal = "🥇";

                } elseif ($user_rank === 2) {

                    $medal = "🥈";

                } else {

                    $medal = "🥉";
                }


                $is_me =
                    $current_user_id > 0
                    && (int)$user['id']
                        === $current_user_id;

                ?>


                <article
                    class="
                        ranking-podium-card
                        <?= $rank_class ?>
                        <?= $is_me ? 'is-me' : '' ?>
                    "
                >

                    <div class="ranking-medal">
                        <?= $medal ?>
                    </div>


                    <span class="ranking-position">
                        <?= $user_rank ?>위
                    </span>


                    <div class="ranking-avatar">

                        <?= htmlspecialchars(
                            mb_substr(
                                $user['nickname'],
                                0,
                                1,
                                'UTF-8'
                            ),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </div>


                    <h2>

                        <?= htmlspecialchars(
                            $user['nickname'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                        <?php if ($is_me): ?>

                            <span class="ranking-me-badge">
                                ME
                            </span>

                        <?php endif; ?>

                    </h2>


                    <strong class="ranking-point">

                        <?= number_format(
                            (int)$user['point']
                        ) ?>P

                    </strong>


                    <div class="ranking-user-meta">

                        <span>
                            Lv.
                            <?= (int)$user['level'] ?>
                        </span>

                        <span>
                            🔥
                            <?= (int)$user['streak'] ?>일
                        </span>

                    </div>

                </article>


            <?php endforeach; ?>


        </section>

    <?php endif; ?>



    <!-- 내 랭킹 -->

    <?php if ($my_data): ?>

        <section class="my-ranking-card">

            <div class="my-ranking-title">

                <div>

                    <span class="my-ranking-eyebrow">
                        MY RANK
                    </span>

                    <h2>
                        내 랭킹
                    </h2>

                </div>


                <strong>
                    <?= (int)$my_rank ?>위
                </strong>

            </div>


            <div class="my-ranking-grid">


                <div>

                    <span>
                        닉네임
                    </span>

                    <strong>

                        <?= htmlspecialchars(
                            $my_data['nickname'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </strong>

                </div>


                <div>

                    <span>
                        레벨
                    </span>

                    <strong>
                        Lv.
                        <?= (int)$my_data['level'] ?>
                    </strong>

                </div>


                <div>

                    <span>
                        포인트
                    </span>

                    <strong class="my-ranking-point">

                        <?= number_format(
                            (int)$my_data['point']
                        ) ?>P

                    </strong>

                </div>


                <div>

                    <span>
                        연속 학습
                    </span>

                    <strong>

                        🔥
                        <?= (int)$my_data['streak'] ?>일

                    </strong>

                </div>


            </div>

        </section>

    <?php endif; ?>



    <!-- 전체 랭킹 -->

    <section class="ranking-table-card">


        <div class="ranking-section-heading">

            <div>

                <span>
                    ALL RANKING
                </span>

                <h2>
                    전체 랭킹
                </h2>

            </div>


            <small>

                총
                <?= count($ranking_list) ?>명

            </small>

        </div>



        <div class="ranking-table-wrapper">


            <table class="ranking-table">


                <thead>

                    <tr>

                        <th>
                            순위
                        </th>

                        <th>
                            사용자
                        </th>

                        <th>
                            레벨
                        </th>

                        <th>
                            포인트
                        </th>

                        <th>
                            연속 학습
                        </th>

                    </tr>

                </thead>


                <tbody>


                <?php if (!empty($ranking_list)): ?>


                    <?php foreach ($ranking_list as $user): ?>


                        <?php

                        $user_rank =
                            (int)$user['rank'];


                        $is_me =
                            $current_user_id > 0
                            && (int)$user['id']
                                === $current_user_id;


                        if ($user_rank === 1) {

                            $rank_display = "🥇";

                        } elseif ($user_rank === 2) {

                            $rank_display = "🥈";

                        } elseif ($user_rank === 3) {

                            $rank_display = "🥉";

                        } else {

                            $rank_display =
                                $user_rank;
                        }

                        ?>


                        <tr
                            class="
                                <?= $is_me
                                    ? 'my-ranking-row'
                                    : ''
                                ?>
                            "
                        >


                            <td
                                class="ranking-number"
                            >

                                <?= $rank_display ?>

                            </td>


                            <td>

                                <div class="ranking-user">


                                    <div class="ranking-user-avatar">

                                        <?= htmlspecialchars(
                                            mb_substr(
                                                $user['nickname'],
                                                0,
                                                1,
                                                'UTF-8'
                                            ),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </div>


                                    <div>

                                        <strong>

                                            <?= htmlspecialchars(
                                                $user['nickname'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>

                                        </strong>


                                        <?php if ($is_me): ?>

                                            <span
                                                class="ranking-user-me"
                                            >
                                                내 계정
                                            </span>

                                        <?php endif; ?>

                                    </div>


                                </div>

                            </td>


                            <td>

                                <span
                                    class="ranking-level"
                                >

                                    Lv.
                                    <?= (int)$user['level'] ?>

                                </span>

                            </td>


                            <td>

                                <strong
                                    class="ranking-table-point"
                                >

                                    <?= number_format(
                                        (int)$user['point']
                                    ) ?>P

                                </strong>

                            </td>


                            <td>

                                <span
                                    class="ranking-streak"
                                >

                                    🔥
                                    <?= (int)$user['streak'] ?>일

                                </span>

                            </td>


                        </tr>


                    <?php endforeach; ?>


                <?php else: ?>


                    <tr>

                        <td
                            colspan="5"
                            class="ranking-empty"
                        >

                            아직 랭킹 데이터가 없습니다.

                        </td>

                    </tr>


                <?php endif; ?>


                </tbody>


            </table>


        </div>


    </section>



    <div class="ranking-bottom-actions">

        <a
            href="exam.php"
            class="ranking-primary-button"
        >
            🎯 CBT 시험 보기
        </a>


        <a
            href="home.php"
            class="ranking-secondary-button"
        >
            🏠 홈으로
        </a>

    </div>


</main>


</body>

</html>