<?php

session_start();

require_once "db.php";


/* =========================================
   로그인 확인
========================================= */

if (!isset($_SESSION['user_id'])) {

    header("Location: login.php");
    exit;
}


$userId =
    (int)$_SESSION['user_id'];


/* =========================================
   CSRF Token
========================================= */

if (
    empty($_SESSION['csrf_token'])
) {

    $_SESSION['csrf_token'] =
        bin2hex(
            random_bytes(32)
        );
}


$csrfToken =
    $_SESSION['csrf_token'];


/* =========================================
   선택 자격증
   0 = 전체
========================================= */

$certificateId =
    isset($_GET['certificate_id'])
        ? (int)$_GET['certificate_id']
        : 0;


if ($certificateId < 0) {

    $certificateId = 0;
}


/* =========================================
   사용자의 오답 자격증 목록
========================================= */

$filterSql = "
    SELECT
        c.id,
        c.name,
        COUNT(wa.id) AS wrong_count

    FROM wrong_answers wa

    INNER JOIN certificates c
        ON c.id = wa.certificate_id

    WHERE wa.user_id = ?

    GROUP BY
        c.id,
        c.name

    ORDER BY
        c.name ASC
";


$filterStmt =
    mysqli_prepare(
        $conn,
        $filterSql
    );


$wrongCertificates = [];


if ($filterStmt) {

    mysqli_stmt_bind_param(
        $filterStmt,
        "i",
        $userId
    );

    mysqli_stmt_execute(
        $filterStmt
    );

    $filterResult =
        mysqli_stmt_get_result(
            $filterStmt
        );


    while (
        $certificate =
            mysqli_fetch_assoc(
                $filterResult
            )
    ) {

        $wrongCertificates[] =
            $certificate;
    }


    mysqli_stmt_close(
        $filterStmt
    );
}


/* =========================================
   선택한 자격증명
========================================= */

$selectedCertificateName =
    "전체 자격증";


if ($certificateId > 0) {

    foreach (
        $wrongCertificates
        as $certificate
    ) {

        if (
            (int)$certificate['id']
            ===
            $certificateId
        ) {

            $selectedCertificateName =
                $certificate['name'];

            break;
        }
    }
}


/* =========================================
   오답 목록 조회
========================================= */

$sql = "
    SELECT
        wa.id AS wrong_answer_id,
        wa.certificate_id,
        wa.my_answer,
        wa.created_at AS wrong_created_at,

        c.name AS certificate_name,

        q.id AS question_id,
q.question,
q.question_image,
q.choice1,
q.choice2,
q.choice3,
q.choice4,
q.answer,
q.explanation,

q.source_type,
q.source_year,
q.source_round,
q.source_number,

        q.source_type,
        q.source_year,
        q.source_round,
        q.source_number

    FROM wrong_answers wa

    INNER JOIN questions q
        ON q.id = wa.question_id

    INNER JOIN certificates c
        ON c.id = wa.certificate_id

    WHERE wa.user_id = ?
";


if ($certificateId > 0) {

    $sql .= "
        AND wa.certificate_id = ?
    ";
}


$sql .= "
    ORDER BY
        wa.created_at DESC,
        wa.id DESC
";


$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


if (!$stmt) {

    exit(
        "오답노트 조회 준비 중 오류가 발생했습니다."
    );
}


if ($certificateId > 0) {

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $userId,
        $certificateId
    );

} else {

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $userId
    );
}


if (
    !mysqli_stmt_execute(
        $stmt
    )
) {

    exit(
        "오답노트를 불러오는 중 오류가 발생했습니다."
    );
}


$result =
    mysqli_stmt_get_result(
        $stmt
    );


$count =
    mysqli_num_rows(
        $result
    );


/* =========================================
   오답 문제 다중 이미지
========================================= */

$questionImagesByQuestionId = [];

$imageSql = "
    SELECT
        qi.question_id,
        qi.image_path
    FROM question_images qi
    INNER JOIN wrong_answers wa
        ON wa.question_id = qi.question_id
    WHERE wa.user_id = ?
";

if ($certificateId > 0) {
    $imageSql .= "
        AND wa.certificate_id = ?
    ";
}

$imageSql .= "
    ORDER BY
        qi.question_id ASC,
        qi.sort_order ASC
";

$imageStmt = mysqli_prepare($conn, $imageSql);

if ($imageStmt) {

    if ($certificateId > 0) {
        mysqli_stmt_bind_param(
            $imageStmt,
            "ii",
            $userId,
            $certificateId
        );
    } else {
        mysqli_stmt_bind_param(
            $imageStmt,
            "i",
            $userId
        );
    }

    if (mysqli_stmt_execute($imageStmt)) {
        $imageResult = mysqli_stmt_get_result($imageStmt);

        while ($imageRow = mysqli_fetch_assoc($imageResult)) {
            $questionImagesByQuestionId[
                (int)$imageRow['question_id']
            ][] = $imageRow['image_path'];
        }
    }

    mysqli_stmt_close($imageStmt);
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
        오답노트 | CertHub
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <link
        rel="stylesheet"
        href="css/wrong_note.css"
    >

</head>


<body class="wrong-note-body">


<?php
include "includes/header.php";
?>


<main class="wrong-container">


    <!-- =====================================
         삭제 알림
    ====================================== -->

    <?php if (
        isset($_GET['deleted'])
    ): ?>

        <div class="alert-success">

            <span>
                ✓
            </span>

            오답이 정상적으로 삭제되었습니다.

        </div>

    <?php endif; ?>



    <!-- =====================================
         Hero
    ====================================== -->

    <section class="wrong-header">


        <div class="wrong-header-text">

            <span class="wrong-label">
                REVIEW NOTE
            </span>

            <h1>
                📒 나의 오답노트
            </h1>

            <p>
                틀린 문제와 미응답 문제를 다시 확인하고
                취약한 내용을 집중적으로 복습해보세요.
            </p>

        </div>


        <div class="wrong-count">

            <span>
                현재 표시
            </span>

            <strong>
                <?= number_format($count) ?>
            </strong>

            <small>
                문제
            </small>

        </div>


    </section>



    <!-- =====================================
         Filter Area
    ====================================== -->

    <section class="wrong-toolbar">


        <div class="wrong-toolbar-title">

            <span>
                CERTIFICATE FILTER
            </span>

            <strong>
                <?= htmlspecialchars(
                    $selectedCertificateName,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </strong>

        </div>


        <div class="wrong-filter-list">


            <a
                href="wrong_note.php"
                class="<?= $certificateId === 0
                    ? 'active'
                    : ''
                ?>"
            >
                ✨ 전체

                <span>
                    <?php

                    $totalWrongCount = 0;

                    foreach (
                        $wrongCertificates
                        as $certificate
                    ) {

                        $totalWrongCount +=
                            (int)$certificate[
                                'wrong_count'
                            ];
                    }

                    ?>

                    <?= number_format(
                        $totalWrongCount
                    ) ?>

                </span>

            </a>


            <?php foreach (
                $wrongCertificates
                as $certificate
            ): ?>

                <a
                    href="wrong_note.php?certificate_id=<?= (int)$certificate['id'] ?>"
                    class="<?= (int)$certificate['id']
                        === $certificateId
                            ? 'active'
                            : ''
                    ?>"
                >

                    <?= htmlspecialchars(
                        $certificate['name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                    <span>
                        <?= number_format(
                            (int)$certificate[
                                'wrong_count'
                            ]
                        ) ?>
                    </span>

                </a>

            <?php endforeach; ?>


        </div>


    </section>



    <!-- =====================================
         Top Actions
    ====================================== -->

    <div class="wrong-actions">


        <a
            href="exam.php"
            class="wrong-action-primary"
        >
            🎯 CBT 시험 보기
        </a>


        <a
            href="mypage.php"
            class="wrong-action-secondary"
        >
            ← 마이페이지
        </a>


    </div>



    <!-- =====================================
         Wrong List
    ====================================== -->

    <section class="wrong-list">


        <?php if (
            $count === 0
        ): ?>


            <div class="empty-box">


                <div class="empty-icon">
                    🎉
                </div>


                <h2>

                    <?php if (
                        $certificateId > 0
                    ): ?>

                        이 자격증에는 저장된 오답이 없습니다.

                    <?php else: ?>

                        아직 저장된 오답이 없습니다.

                    <?php endif; ?>

                </h2>


                <p>
                    CBT에서 틀린 문제는 자동으로
                    오답노트에 저장됩니다.
                </p>


                <a
                    href="exam.php"
                    class="empty-button"
                >
                    🎯 CBT 풀러 가기
                </a>


            </div>


        <?php else: ?>


            <?php

            $questionNumber = 1;

            while (
                $row =
                    mysqli_fetch_assoc(
                        $result
                    )
            ):

                $myAnswer =
                    (int)$row['my_answer'];

                $correctAnswer =
                    (int)$row['answer'];


                $choices = [

                    1 =>
                        $row['choice1'],

                    2 =>
                        $row['choice2'],

                    3 =>
                        $row['choice3'],

                    4 =>
                        $row['choice4']

                ];


                $explanation =
                    trim(
                        (string)(
                            $row['explanation']
                            ?? ''
                        )
                    );
$isPdfQuestion =
    isset($row['source_type'])
    &&
    $row['source_type'] === 'pdf';


if (
    $isPdfQuestion
    &&
    !empty($row['source_number'])
) {

    /*
     * PDF 기출문제는 DB id가 아니라
     * 실제 기출 문제번호를 표시
     */
    $questionNumber =
        (int)$row['source_number'];
}


if ($isPdfQuestion) {

    $displayQuestionTitle =
        sprintf(
            '%d년 %d회 %s 기출문제',
            (int)$row['source_year'],
            (int)$row['source_round'],
            $row['certificate_name']
        );

} else {

    $displayQuestionTitle =
        $row['question'];
}
            ?>


                <article class="wrong-card">


                    <!-- Card Header -->

                    <div class="wrong-card-top">


                        <div class="wrong-card-number-area">

                            <span class="question-number">
                                문제
                                <?= $questionNumber ?>
                            </span>


                            <span class="wrong-certificate-name">

                                <?= htmlspecialchars(
                                    $row[
                                        'certificate_name'
                                    ],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </span>

                        </div>


                        <span class="wrong-status">
                            오답
                        </span>


                    </div>



                    <!-- Question -->

                    <h2 class="question-title">

    <?= nl2br(
        htmlspecialchars(
            $displayQuestionTitle,
            ENT_QUOTES,
            'UTF-8'
        )
    ) ?>

</h2>


                    <?php
                    $questionImages =
                        $questionImagesByQuestionId[
                            (int)$row['question_id']
                        ] ?? [];
                    ?>

                    <?php if (!empty($questionImages)): ?>

                        <div class="question-image-wrap">

                            <?php foreach ($questionImages as $imagePath): ?>

                                <img
                                    src="<?= htmlspecialchars(
                                        $imagePath,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                    alt="문제 참고 이미지"
                                    class="question-image"
                                    loading="lazy"
                                >

                            <?php endforeach; ?>

                        </div>

                    <?php elseif (!empty($row['question_image'])): ?>

                        <div class="question-image-wrap">
                            <img
                                src="<?= htmlspecialchars(
                                    $row['question_image'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                                alt="문제 참고 이미지"
                                class="question-image"
                                loading="lazy"
                            >
                        </div>

                    <?php endif; ?>



                    <!-- Summary -->

                    <div class="answer-summary">


                        <div
                            class="
                                answer-summary-box
                                my-answer
                            "
                        >

                            <span>
                                내 답
                            </span>


                            <strong>

                                <?php if (
                                    $myAnswer === 0
                                ): ?>

                                    미응답

                                <?php else: ?>

                                    <?= $myAnswer ?>번

                                <?php endif; ?>

                            </strong>

                        </div>



                        <div
                            class="
                                answer-summary-box
                                correct-answer
                            "
                        >

                            <span>
                                정답
                            </span>

                            <strong>
                                <?= $correctAnswer ?>번
                            </strong>

                        </div>


                    </div>



                    <!-- Choices -->

                    <div class="choices">


                        <?php foreach (
                            $choices
                            as $number => $choice
                        ): ?>


                            <?php

                            $choiceClasses = [
                                'choice-item'
                            ];


                            if (
                                $number
                                ===
                                $correctAnswer
                            ) {

                                $choiceClasses[] =
                                    'is-correct';
                            }


                            if (
                                $number
                                ===
                                $myAnswer
                                &&
                                $myAnswer
                                !==
                                $correctAnswer
                            ) {

                                $choiceClasses[] =
                                    'is-wrong';
                            }

                            ?>


                            <div
                                class="<?= implode(
                                    ' ',
                                    $choiceClasses
                                ) ?>"
                            >


                                <div class="choice-number">

                                    <?= $number ?>

                                </div>


                                <div class="choice-text">

                                    <?= htmlspecialchars(
                                        $choice,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </div>


                                <?php if (
                                    $number
                                    ===
                                    $correctAnswer
                                ): ?>

                                    <span
                                        class="
                                            choice-status
                                            correct
                                        "
                                    >
                                        정답
                                    </span>


                                <?php elseif (
                                    $number
                                    ===
                                    $myAnswer
                                ): ?>

                                    <span
                                        class="
                                            choice-status
                                            wrong
                                        "
                                    >
                                        내 선택
                                    </span>

                                <?php endif; ?>


                            </div>


                        <?php endforeach; ?>


                    </div>



                    <!-- Explanation -->

                    <div class="explanation">


                        <div class="explanation-title">
                            💡 문제 해설
                        </div>


                        <p>

                            <?php if (
                                $explanation !== ''
                            ): ?>

                                <?= nl2br(
                                    htmlspecialchars(
                                        $explanation,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    )
                                ) ?>

                            <?php else: ?>

                                등록된 해설이 없습니다.

                            <?php endif; ?>

                        </p>


                    </div>



                    <!-- Card Actions -->

                    <div class="wrong-card-actions">


                        <a
                            href="wrong_retry.php?question_id=<?= (int)$row['question_id'] ?>&certificate_id=<?= (int)$row['certificate_id'] ?>"
                            class="wrong-retry-button"
                        >
                            ↻ 다시 풀기
                        </a>


                        <form
                            action="wrong_delete.php"
                            method="post"
                            class="wrong-delete-form"
                        >


                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars(
                                    $csrfToken,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                            >


                            <input
                                type="hidden"
                                name="wrong_answer_id"
                                value="<?= (int)$row['wrong_answer_id'] ?>"
                            >


                            <input
                                type="hidden"
                                name="certificate_id"
                                value="<?= (int)$row['certificate_id'] ?>"
                            >


                            <input
                                type="hidden"
                                name="return_certificate_id"
                                value="<?= $certificateId ?>"
                            >


                            <button
                                type="submit"
                                class="wrong-delete-button"
                            >
                                🗑 삭제
                            </button>


                        </form>


                    </div>



                    <!-- Date -->

                    <?php if (
                        !empty(
                            $row[
                                'wrong_created_at'
                            ]
                        )
                    ): ?>

                        <div class="wrong-date">

                            저장일

                            <?= date(
                                'Y.m.d H:i',
                                strtotime(
                                    $row[
                                        'wrong_created_at'
                                    ]
                                )
                            ) ?>

                        </div>

                    <?php endif; ?>


                </article>


            <?php

                $questionNumber++;

            endwhile;

            ?>


        <?php endif; ?>


    </section>


</main>


<?php
include "includes/footer.php";
?>


<script src="js/main.js"></script>


<script>

document.addEventListener(
    "DOMContentLoaded",
    function () {

        const deleteForms =
            document.querySelectorAll(
                ".wrong-delete-form"
            );


        deleteForms.forEach(
            function (form) {

                form.addEventListener(
                    "submit",
                    function (event) {

                        const confirmed =
                            confirm(
                                "이 문제를 오답노트에서 삭제하시겠습니까?"
                            );


                        if (!confirmed) {

                            event.preventDefault();
                        }

                    }
                );

            }
        );

    }
);

</script>


</body>

</html>

<?php

mysqli_stmt_close(
    $stmt
);

?>
