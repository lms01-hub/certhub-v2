<?php

session_start();

include "../db.php";


// 로그인 확인
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}


// 관리자 권한 확인
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit("관리자만 접근 가능합니다.");
}


// 숫자 통계 조회 함수
function getCount(mysqli $conn, string $sql): int
{
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_row($result);

    return (int)($row[0] ?? 0);
}


// 주요 통계
$user_count = getCount(
    $conn,
    "SELECT COUNT(*) FROM users"
);

$question_count = getCount(
    $conn,
    "SELECT COUNT(*) FROM questions"
);

$certificate_count = getCount(
    $conn,
    "SELECT COUNT(*) FROM certificates"
);

$department_count = getCount(
    $conn,
    "SELECT COUNT(*) FROM departments"
);


// 관리자 수
$admin_count = getCount(
    $conn,
    "SELECT COUNT(*) FROM users WHERE role = 'admin'"
);


// 최근 등록 문제
$recent_questions_sql = "
    SELECT
        q.id,
        q.question,
        q.difficulty,
        c.name AS certificate_name,
        d.name AS department_name

    FROM questions q

    JOIN certificates c
        ON q.certificate_id = c.id

    JOIN departments d
        ON q.department_id = d.id

    ORDER BY q.id DESC

    LIMIT 5
";

$recent_questions = mysqli_query(
    $conn,
    $recent_questions_sql
);


// 자격증별 문제 수
$certificate_stats_sql = "
    SELECT
        c.id,
        c.name,
        COUNT(q.id) AS question_count

    FROM certificates c

    LEFT JOIN questions q
        ON q.certificate_id = c.id

    GROUP BY
        c.id,
        c.name

    ORDER BY
        question_count DESC,
        c.name ASC

    LIMIT 5
";

$certificate_stats = mysqli_query(
    $conn,
    $certificate_stats_sql
);


$difficulty_names = [
    "easy" => "하",
    "normal" => "중",
    "hard" => "상"
];

?>

<!DOCTYPE html>
<html lang="ko">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>관리자 대시보드 | CertHub</title>

    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">

</head>

<body>

<div class="admin-container">


    <header class="admin-header">

        <div>

            <p class="admin-label">
                CertHub Admin
            </p>

            <h1>
                관리자 대시보드
            </h1>

            <p class="admin-description">
                회원과 자격증 문제 현황을 한눈에 확인할 수 있습니다.
            </p>

        </div>


        <div class="admin-header-actions">

            <a
                href="../home.php"
                class="admin-secondary-btn"
            >
                사용자 페이지
            </a>

            <a
                href="../logout.php"
                class="admin-logout-btn"
            >
                로그아웃
            </a>

        </div>

    </header>


    <nav class="admin-navigation">

        <a
            href="dashboard.php"
            class="active"
        >
            대시보드
        </a>

        <a href="questions.php">
            문제 관리
        </a>

        <a href="question_add.php">
            문제 추가
        </a>
        <a href="question_import.php">
    PDF 문제 자동등록
</a>
    </nav>


    <section class="admin-welcome">

        <div>

            <span class="welcome-icon">
                👋
            </span>

            <div>

                <h2>
                    <?= htmlspecialchars(
                        $_SESSION['nickname'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?> 관리자님
                </h2>

                <p>
                    현재 CertHub의 운영 현황입니다.
                </p>

            </div>

        </div>

    </section>


    <section class="dashboard-cards">


        <article class="dashboard-card">

            <div class="card-icon">
                👥
            </div>

            <div>

                <p class="card-title">
                    전체 회원
                </p>

                <strong class="card-number">
                    <?= number_format($user_count) ?>
                </strong>

                <span class="card-unit">
                    명
                </span>

            </div>

        </article>


        <article class="dashboard-card">

            <div class="card-icon">
                📝
            </div>

            <div>

                <p class="card-title">
                    전체 문제
                </p>

                <strong class="card-number">
                    <?= number_format($question_count) ?>
                </strong>

                <span class="card-unit">
                    개
                </span>

            </div>

        </article>


        <article class="dashboard-card">

            <div class="card-icon">
                🏆
            </div>

            <div>

                <p class="card-title">
                    자격증
                </p>

                <strong class="card-number">
                    <?= number_format($certificate_count) ?>
                </strong>

                <span class="card-unit">
                    개
                </span>

            </div>

        </article>


        <article class="dashboard-card">

            <div class="card-icon">
                🏫
            </div>

            <div>

                <p class="card-title">
                    등록 학과
                </p>

                <strong class="card-number">
                    <?= number_format($department_count) ?>
                </strong>

                <span class="card-unit">
                    개
                </span>

            </div>

        </article>


    </section>


    <section class="admin-summary-row">

        <div class="admin-summary-item">

            <span>
                관리자 계정
            </span>

            <strong>
                <?= number_format($admin_count) ?>명
            </strong>

        </div>

        <div class="admin-summary-item">

            <span>
                일반 회원
            </span>

            <strong>
                <?= number_format(max(0, $user_count - $admin_count)) ?>명
            </strong>

        </div>

        <div class="admin-summary-item">

            <span>
                자격증당 평균 문제
            </span>

            <strong>
                <?php if ($certificate_count > 0): ?>

                    <?= number_format(
                        $question_count / $certificate_count,
                        1
                    ) ?>개

                <?php else: ?>

                    0개

                <?php endif; ?>
            </strong>

        </div>

    </section>


    <section class="dashboard-grid">


        <article class="dashboard-panel">

            <div class="panel-header">

                <div>

                    <h2>
                        최근 등록 문제
                    </h2>

                    <p>
                        가장 최근에 등록된 문제 5개입니다.
                    </p>

                </div>

                <a href="questions.php">
                    전체 보기
                </a>

            </div>


            <div class="dashboard-table-wrapper">

                <table class="dashboard-table">

                    <thead>

                    <tr>

                        <th>ID</th>
                        <th>학과</th>
                        <th>자격증</th>
                        <th>문제</th>
                        <th>난이도</th>
                        <th>관리</th>

                    </tr>

                    </thead>


                    <tbody>

                    <?php if (
                        $recent_questions
                        && mysqli_num_rows($recent_questions) > 0
                    ): ?>

                        <?php while (
                            $question = mysqli_fetch_assoc($recent_questions)
                        ): ?>

                            <tr>

                                <td>
                                    <?= (int)$question['id'] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $question['department_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $question['certificate_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td class="question-preview">
                                    <?= htmlspecialchars(
                                        $question['question'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>

                                    <span
                                        class="difficulty <?= htmlspecialchars(
                                            $question['difficulty'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                    >
                                        <?= $difficulty_names[
                                            $question['difficulty']
                                        ] ?? '미정' ?>
                                    </span>

                                </td>

                                <td>

                                    <a
                                        href="question_edit.php?id=<?= (int)$question['id'] ?>"
                                        class="table-edit-link"
                                    >
                                        수정
                                    </a>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td
                                colspan="6"
                                class="empty-table"
                            >
                                등록된 문제가 없습니다.
                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </article>


        <article class="dashboard-panel certificate-panel">

            <div class="panel-header">

                <div>

                    <h2>
                        자격증별 문제 수
                    </h2>

                    <p>
                        문제가 많이 등록된 자격증 순위입니다.
                    </p>

                </div>

            </div>


            <div class="certificate-ranking">

                <?php if (
                    $certificate_stats
                    && mysqli_num_rows($certificate_stats) > 0
                ): ?>

                    <?php
                    $rank = 1;

                    while (
                        $certificate = mysqli_fetch_assoc($certificate_stats)
                    ):
                    ?>

                        <div class="certificate-ranking-item">

                            <span class="ranking-number">
                                <?= $rank ?>
                            </span>

                            <div class="ranking-info">

                                <strong>
                                    <?= htmlspecialchars(
                                        $certificate['name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </strong>

                                <span>
                                    등록 문제
                                    <?= number_format(
                                        (int)$certificate['question_count']
                                    ) ?>개
                                </span>

                            </div>

                        </div>

                        <?php $rank++; ?>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p class="empty-ranking">
                        등록된 자격증이 없습니다.
                    </p>

                <?php endif; ?>

            </div>

        </article>


    </section>


    <section class="quick-actions">

        <div class="panel-header">

            <div>

                <h2>
                    빠른 관리
                </h2>

                <p>
                    자주 사용하는 관리자 기능입니다.
                </p>

            </div>

        </div>


        <div class="quick-action-grid">

            <a
                href="question_add.php"
                class="quick-action-card"
            >

                <span>
                    ➕
                </span>

                <div>

                    <strong>
                        새 문제 등록
                    </strong>

                    <p>
                        자격증 CBT 문제를 추가합니다.
                    </p>

                </div>

            </a>
             <a
    href="question_import.php"
    class="quick-action-card"
>

    <span>
        📄
    </span>

    <div>

        <strong>
            PDF 문제 자동등록
        </strong>

        <p>
            기출문제 PDF를 분석하여
            문제·정답·이미지를 자동 등록합니다.
        </p>

    </div>

</a>       

            <a
                href="questions.php"
                class="quick-action-card"
            >

                <span>
                    🔍
                </span>

                <div>

                    <strong>
                        문제 검색
                    </strong>

                    <p>
                        등록된 문제를 조회하고 수정합니다.
                    </p>

                </div>

            </a>


            <a
                href="../home.php"
                class="quick-action-card"
            >

                <span>
                    🏠
                </span>

                <div>

                    <strong>
                        사용자 페이지
                    </strong>

                    <p>
                        실제 서비스 화면을 확인합니다.
                    </p>

                </div>

            </a>

        </div>

    </section>


</div>

</body>

</html>