<?php

session_start();

include "db.php";


// 로그인 확인
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}


// 자격증 번호 확인
if (
    !isset($_GET['certificate_id'])
    || !is_numeric($_GET['certificate_id'])
) {
    header("Location: exam.php");
    exit;
}


$user_id = (int)$_SESSION['user_id'];
$certificate_id = (int)$_GET['certificate_id'];


if ($certificate_id <= 0) {
    header("Location: exam.php");
    exit;
}


/*
 * 오답 목록 조회
 */
$sql = "
    SELECT
        wa.id AS wrong_answer_id,
        wa.my_answer,
        wa.created_at AS wrong_created_at,

        q.id AS question_id,
        q.question,
        q.choice1,
        q.choice2,
        q.choice3,
        q.choice4,
        q.answer,
        q.explanation

    FROM wrong_answers AS wa

    INNER JOIN questions AS q
        ON wa.question_id = q.id

    WHERE wa.user_id = ?
    AND wa.certificate_id = ?

    ORDER BY wa.created_at DESC
";


$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    exit("오답노트 조회 준비 중 오류가 발생했습니다.");
}


mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $user_id,
    $certificate_id
);


if (!mysqli_stmt_execute($stmt)) {
    exit("오답노트를 불러오는 중 오류가 발생했습니다.");
}


$result = mysqli_stmt_get_result($stmt);

$count = mysqli_num_rows($result);

?>

<!DOCTYPE html>
<html lang="ko">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>오답노트 | CertHub</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/wrong_note.css">

</head>

<body>


<?php include "includes/header.php"; ?>


<main class="wrong-container">
<?php if (isset($_GET['deleted'])): ?>

    <div class="alert-success">
        오답이 정상적으로 삭제되었습니다.
    </div>

<?php endif; ?>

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
                취약한 내용을 복습해보세요.
            </p>

        </div>


        <div class="wrong-count">

            <span>
                저장된 오답
            </span>

            <strong>
                <?= number_format($count) ?>
            </strong>

            <small>
                문제
            </small>

        </div>

    </section>


    <div class="wrong-actions">

        <a
            href="exam.php"
            class="wrong-action-primary"
        >
            다시 시험 보기
        </a>

        <a
            href="home.php"
            class="wrong-action-secondary"
        >
            홈으로
        </a>

    </div>


    <section class="wrong-list">


        <?php if ($count === 0): ?>

            <div class="empty-box">

                <div class="empty-icon">
                    🎉
                </div>

                <h2>
                    아직 저장된 오답이 없습니다.
                </h2>

                <p>
                    시험에 응시한 뒤 틀린 문제를 이곳에서
                    다시 확인할 수 있습니다.
                </p>

                <a
                    href="exam.php"
                    class="empty-button"
                >
                    시험 보러 가기
                </a>

            </div>


        <?php else: ?>


            <?php
            $question_number = 1;

            while ($row = mysqli_fetch_assoc($result)):

                $my_answer = (int)$row['my_answer'];
                $correct_answer = (int)$row['answer'];

                $choices = [
                    1 => $row['choice1'],
                    2 => $row['choice2'],
                    3 => $row['choice3'],
                    4 => $row['choice4']
                ];

                $explanation = trim(
                    (string)($row['explanation'] ?? '')
                );
            ?>


                <article class="wrong-card">


                    <div class="wrong-card-top">

                        <div class="question-number">
                            문제 <?= $question_number ?>
                        </div>

                        <div class="wrong-status">
                            오답
                        </div>

                    </div>


                    <h2 class="question-title">

                        <?= nl2br(
                            htmlspecialchars(
                                $row['question'],
                                ENT_QUOTES,
                                'UTF-8'
                            )
                        ) ?>

                    </h2>


                    <div class="answer-summary">


                        <div class="answer-summary-box my-answer">

                            <span>
                                내 답
                            </span>

                            <strong>

                                <?php if ($my_answer === 0): ?>

                                    미응답

                                <?php else: ?>

                                    <?= $my_answer ?>번

                                <?php endif; ?>

                            </strong>

                        </div>


                        <div class="answer-summary-box correct-answer">

                            <span>
                                정답
                            </span>

                            <strong>
                                <?= $correct_answer ?>번
                            </strong>

                        </div>


                    </div>


                    <div class="choices">


                        <?php foreach ($choices as $number => $choice): ?>

                            <?php

                            $choice_classes = ['choice-item'];

                            if ($number === $correct_answer) {
                                $choice_classes[] = 'is-correct';
                            }

                            if (
                                $number === $my_answer
                                && $my_answer !== $correct_answer
                            ) {
                                $choice_classes[] = 'is-wrong';
                            }

                            ?>


                            <div class="<?= implode(' ', $choice_classes) ?>">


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


                                <?php if ($number === $correct_answer): ?>

                                    <span class="choice-status correct">
                                        정답
                                    </span>

                                <?php elseif (
                                    $number === $my_answer
                                ): ?>

                                    <span class="choice-status wrong">
                                        내 선택
                                    </span>

                                <?php endif; ?>


                            </div>

                        <?php endforeach; ?>


                    </div>


                    <div class="explanation">

                        <div class="explanation-title">
                            💡 문제 해설
                        </div>

                        <p>

                            <?php if ($explanation !== ''): ?>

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

        <div class="wrong-card-actions">

    <a
        href="wrong_retry.php?question_id=<?= (int)$row['question_id'] ?>&certificate_id=<?= $certificate_id ?>"
        class="wrong-retry-button"
    >
        다시 풀기
    </a>

    <form
        action="wrong_delete.php"
        method="post"
        class="wrong-delete-form"
    >

        <input
            type="hidden"
            name="wrong_answer_id"
            value="<?= (int)$row['wrong_answer_id'] ?>"
        >

        <input
            type="hidden"
            name="certificate_id"
            value="<?= $certificate_id ?>"
        >

        <button
            type="submit"
            class="wrong-delete-button"
        >
            오답 삭제
        </button>

    </form>

</div>            

        <input
            type="hidden"
            name="wrong_answer_id"
            value="<?= (int)$row['wrong_answer_id'] ?>"
        >

        <input
            type="hidden"
            name="certificate_id"
            value="<?= $certificate_id ?>"
        >

        <button
            type="submit"
            class="wrong-delete-button"
        >
            오답 삭제
        </button>

    </form>

</div>                
                    <?php if (!empty($row['wrong_created_at'])): ?>

                        <div class="wrong-date">

                            오답 저장일:

                            <?= date(
                                'Y.m.d H:i',
                                strtotime($row['wrong_created_at'])
                            ) ?>

                        </div>

                    <?php endif; ?>


                </article>


            <?php
                $question_number++;
            endwhile;
            ?>


        <?php endif; ?>


    </section>


</main>


<?php include "includes/footer.php"; ?>

<script>

const deleteForms =
    document.querySelectorAll('.wrong-delete-form');

deleteForms.forEach(function (form) {

    form.addEventListener('submit', function (event) {

        const confirmed = confirm(
            '이 문제를 오답노트에서 삭제하시겠습니까?'
        );

        if (!confirmed) {
            event.preventDefault();
        }

    });

});

</script>
</body>

</html>

<?php

mysqli_stmt_close($stmt);

?>