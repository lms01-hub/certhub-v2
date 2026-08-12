<?php

session_start();

require_once "db.php";


/* =========================================
   로그인 확인
========================================= */

if (!isset($_SESSION["user_id"])) {

    header("Location: login.php");
    exit;
}


/* =========================================
   자격증 ID
========================================= */

$certificateId =
    isset($_GET["id"])
        ? (int)$_GET["id"]
        : 0;

if ($certificateId <= 0) {

    header("Location: information.php");
    exit;
}


/* =========================================
   자격증 기본 + 상세 정보
========================================= */

$sql = "
    SELECT
        c.id,
        c.name,
        c.description,
        c.difficulty,

        cd.summary,
        cd.exam_type,
        cd.exam_subjects,
        cd.question_count,
        cd.exam_time,
        cd.passing_score,
        cd.exam_fee,
        cd.eligibility,
        cd.organization,
        cd.official_url,
        cd.recommended_period,
        cd.target_students,
        cd.career_usage,
        cd.study_tip

    FROM certificates c

    LEFT JOIN certificate_details cd
        ON cd.certificate_id = c.id

    WHERE c.id = ?

    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {

    die(
        "자격증 정보를 불러오는 중 오류가 발생했습니다."
    );
}

$stmt->bind_param(
    "i",
    $certificateId
);

$stmt->execute();

$result =
    $stmt->get_result();

$certificate =
    $result->fetch_assoc();

$stmt->close();


if (!$certificate) {

    header("Location: information.php");
    exit;
}


/* =========================================
   추천 학과 조회
========================================= */

$departmentSql = "
    SELECT
        d.id,
        d.name,
        d.icon

    FROM department_certificates dc

    JOIN departments d
        ON d.id = dc.department_id

    WHERE dc.certificate_id = ?

    ORDER BY d.id ASC
";

$departmentStmt =
    $conn->prepare(
        $departmentSql
    );

$recommendedDepartments = [];

if ($departmentStmt) {

    $departmentStmt->bind_param(
        "i",
        $certificateId
    );

    $departmentStmt->execute();

    $departmentResult =
        $departmentStmt->get_result();

    while (
        $row =
            $departmentResult->fetch_assoc()
    ) {

        $recommendedDepartments[] =
            $row;
    }

    $departmentStmt->close();
}


/* =========================================
   CBT 이동 시 사용할 첫 학과
========================================= */

$firstDepartmentId =
    !empty($recommendedDepartments)
        ? (int)$recommendedDepartments[0]["id"]
        : 1;


/* =========================================
   난이도
========================================= */

$difficulty =
    $certificate["difficulty"];

$difficultyLabel =
    match ($difficulty) {

        "easy" =>
            "입문",

        "normal" =>
            "보통",

        "hard" =>
            "어려움",

        default =>
            "정보 없음"
    };


/* =========================================
   출력용 함수
========================================= */

function safeText(
    ?string $value,
    string $fallback = "정보 준비 중"
): string {

    $value = trim(
        (string)$value
    );

    return htmlspecialchars(
        $value !== ""
            ? $value
            : $fallback,
        ENT_QUOTES,
        "UTF-8"
    );
}


/* =========================================
   과목 목록
   줄바꿈 기준으로 분리
========================================= */

$subjectList = [];

if (
    !empty(
        $certificate["exam_subjects"]
    )
) {

    $subjectList =
        preg_split(
            '/\r\n|\r|\n/',
            $certificate["exam_subjects"]
        );

    $subjectList =
        array_filter(
            array_map(
                "trim",
                $subjectList
            )
        );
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
        <?= safeText($certificate["name"]) ?>
        | CertHub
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
        href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@400;500;700;800;900&display=swap"
        rel="stylesheet"
    >

</head>


<body class="certification-body">


<?php include "includes/header.php"; ?>


<main class="certification-container">


    <!-- =====================================
         Breadcrumb
    ====================================== -->

    <div class="certification-breadcrumb">

        <a href="home.php">
            홈
        </a>

        <span>
            ›
        </span>

        <a href="information.php">
            자격증
        </a>

        <span>
            ›
        </span>

        <strong>
            <?= safeText($certificate["name"]) ?>
        </strong>

    </div>



    <!-- =====================================
         Hero
    ====================================== -->

    <section class="certification-hero">


        <div class="certification-hero-main">


            <span class="certification-eyebrow">
                CERTIFICATE DETAIL
            </span>


            <div class="certification-title-row">

                <div class="certification-main-icon">
                    📘
                </div>


                <div>

                    <h1>
                        <?= safeText($certificate["name"]) ?>
                    </h1>

                    <p>
                        <?= safeText(
                            $certificate["summary"]
                            ?: $certificate["description"],
                            "자격증 상세 정보를 준비하고 있습니다."
                        ) ?>
                    </p>

                </div>

            </div>



            <div class="certification-tags">


                <span
                    class="
                        certification-difficulty
                        <?= htmlspecialchars(
                            $difficulty,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    "
                >

                    난이도
                    <?= $difficultyLabel ?>

                </span>


                <?php foreach (
                    $recommendedDepartments
                    as $department
                ): ?>

                    <a
                        href="information.php?department_id=<?= (int)$department["id"] ?>"
                    >

                        <?= safeText(
                            $department["icon"],
                            "🎓"
                        ) ?>

                        <?= safeText(
                            $department["name"]
                        ) ?>

                    </a>

                <?php endforeach; ?>


            </div>


        </div>



        <div class="certification-hero-action">


            <span>
                CertHub CBT
            </span>

            <strong>
                실전 문제로<br>
                바로 연습해보세요.
            </strong>


            <a
                href="exam.php?department_id=<?= $firstDepartmentId ?>&certificate_id=<?= $certificateId ?>"
            >

                🎯 CBT 풀기 →

            </a>


        </div>


    </section>



    <!-- =====================================
         시험 핵심 정보
    ====================================== -->

    <section class="certification-section">


        <div class="certification-section-heading">

            <span>
                EXAM INFORMATION
            </span>

            <h2>
                시험 핵심 정보
            </h2>

            <p>
                시험을 준비하기 전에 알아두면 좋은
                기본 정보를 확인하세요.
            </p>

        </div>



        <div class="certification-info-grid">


            <article>

                <span class="certification-info-icon">
                    📝
                </span>

                <small>
                    시험 방식
                </small>

                <strong>
                    <?= safeText(
                        $certificate["exam_type"]
                    ) ?>
                </strong>

            </article>



            <article>

                <span class="certification-info-icon">
                    📚
                </span>

                <small>
                    문항 수
                </small>

                <strong>

                    <?php if (
                        $certificate["question_count"]
                        !== null
                    ): ?>

                        <?= (int)$certificate["question_count"] ?>문항

                    <?php else: ?>

                        정보 준비 중

                    <?php endif; ?>

                </strong>

            </article>



            <article>

                <span class="certification-info-icon">
                    ⏱️
                </span>

                <small>
                    시험 시간
                </small>

                <strong>
                    <?= safeText(
                        $certificate["exam_time"]
                    ) ?>
                </strong>

            </article>



            <article>

                <span class="certification-info-icon">
                    ✅
                </span>

                <small>
                    합격 기준
                </small>

                <strong>
                    <?= safeText(
                        $certificate["passing_score"]
                    ) ?>
                </strong>

            </article>



            <article>

                <span class="certification-info-icon">
                    💳
                </span>

                <small>
                    응시료
                </small>

                <strong>
                    <?= safeText(
                        $certificate["exam_fee"]
                    ) ?>
                </strong>

            </article>



            <article>

                <span class="certification-info-icon">
                    🏢
                </span>

                <small>
                    시행 기관
                </small>

                <strong>
                    <?= safeText(
                        $certificate["organization"]
                    ) ?>
                </strong>

            </article>


        </div>


    </section>



    <!-- =====================================
         세부 내용
    ====================================== -->

    <section class="certification-detail-grid">


        <!-- 시험 과목 -->

        <article class="certification-detail-card">


            <div class="certification-detail-heading">

                <span>
                    01
                </span>

                <div>

                    <h2>
                        시험 과목
                    </h2>

                    <p>
                        주요 평가 영역
                    </p>

                </div>

            </div>


            <?php if (
                !empty($subjectList)
            ): ?>

                <div class="certification-subject-list">

                    <?php foreach (
                        $subjectList
                        as $index => $subject
                    ): ?>

                        <div>

                            <span>
                                <?= str_pad(
                                    (string)(
                                        $index + 1
                                    ),
                                    2,
                                    "0",
                                    STR_PAD_LEFT
                                ) ?>
                            </span>

                            <strong>
                                <?= safeText(
                                    $subject
                                ) ?>
                            </strong>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p class="certification-empty-text">
                    시험 과목 정보를 준비하고 있습니다.
                </p>

            <?php endif; ?>


        </article>



        <!-- 응시 자격 -->

        <article class="certification-detail-card">


            <div class="certification-detail-heading">

                <span>
                    02
                </span>

                <div>

                    <h2>
                        응시 자격
                    </h2>

                    <p>
                        시험 응시 조건
                    </p>

                </div>

            </div>


            <p class="certification-detail-text">

                <?= nl2br(
                    safeText(
                        $certificate["eligibility"]
                    )
                ) ?>

            </p>


        </article>



        <!-- 추천 대상 -->

        <article class="certification-detail-card">


            <div class="certification-detail-heading">

                <span>
                    03
                </span>

                <div>

                    <h2>
                        이런 학생에게 추천
                    </h2>

                    <p>
                        자격증 추천 대상
                    </p>

                </div>

            </div>


            <p class="certification-detail-text">

                <?= nl2br(
                    safeText(
                        $certificate["target_students"]
                    )
                ) ?>

            </p>


        </article>



        <!-- 준비 기간 -->

        <article class="certification-detail-card">


            <div class="certification-detail-heading">

                <span>
                    04
                </span>

                <div>

                    <h2>
                        추천 준비 기간
                    </h2>

                    <p>
                        학습 기간 참고
                    </p>

                </div>

            </div>


            <div class="certification-period">

                <span>
                    ⏳
                </span>

                <strong>
                    <?= safeText(
                        $certificate["recommended_period"]
                    ) ?>
                </strong>

            </div>


        </article>


    </section>



    <!-- =====================================
         취업 활용
    ====================================== -->

    <section class="certification-section">


        <div class="certification-section-heading">

            <span>
                CAREER
            </span>

            <h2>
                취득 후 활용
            </h2>

            <p>
                자격증을 어떤 분야에서 활용할 수 있는지 확인하세요.
            </p>

        </div>


        <div class="certification-wide-card">

            <div class="certification-wide-icon">
                💼
            </div>

            <p>

                <?= nl2br(
                    safeText(
                        $certificate["career_usage"]
                    )
                ) ?>

            </p>

        </div>


    </section>



    <!-- =====================================
         공부 방법
    ====================================== -->

    <section class="certification-section">


        <div class="certification-section-heading">

            <span>
                STUDY GUIDE
            </span>

            <h2>
                CertHub 추천 공부 방법
            </h2>

            <p>
                기본기를 익힌 뒤 CBT 문제풀이로 실전 감각을 키워보세요.
            </p>

        </div>


        <div class="certification-study-grid">


            <article>

                <span>
                    STEP 01
                </span>

                <strong>
                    시험 구조 이해
                </strong>

                <p>
                    시험 과목과 출제 범위를 먼저 확인합니다.
                </p>

            </article>


            <article>

                <span>
                    STEP 02
                </span>

                <strong>
                    기본 개념 학습
                </strong>

                <p>
                    과목별 핵심 개념과 기본 이론을 학습합니다.
                </p>

            </article>


            <article>

                <span>
                    STEP 03
                </span>

                <strong>
                    기출 · 문제풀이
                </strong>

                <p>
                    문제를 풀면서 자주 출제되는 유형을 익힙니다.
                </p>

            </article>


            <article>

                <span>
                    STEP 04
                </span>

                <strong>
                    CBT 실전 연습
                </strong>

                <p>
                    CertHub CBT로 시간 관리와 실전 감각을 점검합니다.
                </p>

            </article>


        </div>


        <?php if (
            !empty(
                $certificate["study_tip"]
            )
        ): ?>

            <div class="certification-study-tip">

                <strong>
                    💡 학습 TIP
                </strong>

                <p>

                    <?= nl2br(
                        safeText(
                            $certificate["study_tip"]
                        )
                    ) ?>

                </p>

            </div>

        <?php endif; ?>


    </section>



    <!-- =====================================
         하단 CTA
    ====================================== -->

    <section class="certification-cta">


        <div>

            <span>
                READY TO PRACTICE?
            </span>

            <h2>

                <?= safeText(
                    $certificate["name"]
                ) ?>

                준비를 시작해보세요.

            </h2>

            <p>
                문제풀이와 오답 복습을 통해
                실전 감각을 높여보세요.
            </p>

        </div>


        <div class="certification-cta-actions">


            <a
                href="exam.php?department_id=<?= $firstDepartmentId ?>&certificate_id=<?= $certificateId ?>"
                class="certification-primary-btn"
            >

                🎯 CBT 시작하기

            </a>


            <a
                href="information.php?department_id=<?= $firstDepartmentId ?>"
                class="certification-secondary-btn"
            >

                ← 학과 정보

            </a>


        </div>


    </section>


</main>


<?php include "includes/footer.php"; ?>


</body>

</html>