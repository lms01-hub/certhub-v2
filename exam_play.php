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


/* =========================================
   시험 세션 확인
========================================= */

if (
    !isset($_SESSION['exam_ids'])
    ||
    !is_array($_SESSION['exam_ids'])
    ||
    count($_SESSION['exam_ids']) === 0
    ||
    !isset($_SESSION['exam_current'])
    ||
    !isset($_SESSION['exam_start'])
    ||
    !isset($_SESSION['certificate_id'])
) {

    header("Location: exam.php");
    exit;
}


/* =========================================
   시험 CSRF 토큰
========================================= */

if (empty($_SESSION['exam_csrf_token'])) {

    $_SESSION['exam_csrf_token'] =
        bin2hex(
            random_bytes(32)
        );
}

$examCsrfToken =
    $_SESSION['exam_csrf_token'];


/* =========================================
   exam_submit.php로 안전하게 POST
========================================= */

function submitExamByPost(
    string $csrfToken
): void {

    $safeToken =
        htmlspecialchars(
            $csrfToken,
            ENT_QUOTES,
            'UTF-8'
        );

    echo <<<HTML
<!DOCTYPE html>
<html lang="ko">

<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
    <title>시험 제출 중 | CertHub</title>
</head>

<body>

<form
    id="secureSubmitForm"
    action="exam_submit.php"
    method="post"
>
    <input
        type="hidden"
        name="csrf_token"
        value="{$safeToken}"
    >
</form>

<script>
document
    .getElementById("secureSubmitForm")
    .submit();
</script>

</body>

</html>
HTML;

    exit;
}


/* =========================================
   시험 기본값
========================================= */

$total =
    count(
        $_SESSION['exam_ids']
    );

$current =
    (int)$_SESSION['exam_current'];


/* =========================================
   현재 문제 번호 보정
========================================= */

if (
    $current < 0
    ||
    $current >= $total
) {

    $_SESSION['exam_current'] = 0;

    $current = 0;
}


/* =========================================
   답안 배열
========================================= */

if (
    !isset($_SESSION['exam_answers'])
    ||
    !is_array($_SESSION['exam_answers'])
) {

    $_SESSION['exam_answers'] = [];
}


/* =========================================
   시험 제한시간
========================================= */

$limit =
    isset(
        $_SESSION['exam_time_limit']
    )
        ? (int)$_SESSION['exam_time_limit']
        : 30 * 60;

$elapsed =
    time()
    -
    (int)$_SESSION['exam_start'];


$remaining =
    $limit - $elapsed;


/* =========================================
   서버 기준 시간 종료
========================================= */

if ($remaining <= 0) {

    $_SESSION['exam_time_over'] =
        true;

    submitExamByPost(
        $examCsrfToken
    );
}


/* =========================================
   POST 처리
========================================= */

if (
    $_SERVER['REQUEST_METHOD']
    ===
    'POST'
) {


    /* =====================================
       CSRF 검사
    ====================================== */

    $requestCsrfToken =
        $_POST['csrf_token']
        ?? '';


    if (
        !$requestCsrfToken
        ||
        !hash_equals(
            $_SESSION['exam_csrf_token'],
            $requestCsrfToken
        )
    ) {

        http_response_code(403);

        exit(
            "잘못된 요청입니다."
        );
    }


    /* =====================================
       현재 문제 확인
    ====================================== */

    $current =
        (int)$_SESSION[
            'exam_current'
        ];


    if (
        $current < 0
        ||
        $current >= $total
    ) {

        $_SESSION[
            'exam_current'
        ] = 0;

        $current = 0;
    }


    $currentQuestionId =
        (int)$_SESSION[
            'exam_ids'
        ][$current];


    /* =====================================
       현재 답안 저장
    ====================================== */

    if (
        isset(
            $_POST['answer']
        )
    ) {

        $answer =
            (int)$_POST[
                'answer'
            ];


        if (
            $answer >= 1
            &&
            $answer <= 4
        ) {

            $_SESSION[
                'exam_answers'
            ][
                $currentQuestionId
            ] = $answer;
        }
    }


    $action =
        $_POST['action']
        ?? '';


    /* =====================================
       이전 문제
    ====================================== */

    if ($action === 'prev') {

        if (
            $_SESSION[
                'exam_current'
            ] > 0
        ) {

            $_SESSION[
                'exam_current'
            ]--;
        }


        header(
            "Location: exam_play.php"
        );

        exit;
    }


    /* =====================================
       다음 문제
    ====================================== */

    if ($action === 'next') {

        if (
            $_SESSION[
                'exam_current'
            ] < $total - 1
        ) {

            $_SESSION[
                'exam_current'
            ]++;
        }


        header(
            "Location: exam_play.php"
        );

        exit;
    }


    /* =====================================
       번호 이동
    ====================================== */

    if ($action === 'move') {

        $moveTo =
            isset(
                $_POST['move_to']
            )
                ? (int)$_POST[
                    'move_to'
                ]
                : -1;


        if (
            $moveTo >= 0
            &&
            $moveTo < $total
        ) {

            $_SESSION[
                'exam_current'
            ] = $moveTo;
        }


        header(
            "Location: exam_play.php"
        );

        exit;
    }


    /* =====================================
       최종 제출
    ====================================== */

    if (
        $action ===
        'final_submit'
    ) {

        submitExamByPost(
            $examCsrfToken
        );
    }


    /* =====================================
       시간 종료 제출
    ====================================== */

    if (
        $action ===
        'timeout_submit'
    ) {

        $_SESSION[
            'exam_time_over'
        ] = true;


        submitExamByPost(
            $examCsrfToken
        );
    }


    header(
        "Location: exam_play.php"
    );

    exit;
}


/* =========================================
   현재 문제
========================================= */

$current =
    (int)$_SESSION[
        'exam_current'
    ];


$questionId =
    (int)$_SESSION[
        'exam_ids'
    ][$current];


$certificateId =
    (int)$_SESSION[
        'certificate_id'
    ];


/* =========================================
   현재 문제 조회
========================================= */

$sql = "
    SELECT
        q.id,
        q.question,
        q.question_image,
        q.choice1,
        q.choice2,
        q.choice3,
        q.choice4,
        q.certificate_id,

        c.name
            AS certificate_name

    FROM questions q

    INNER JOIN certificates c
        ON q.certificate_id
        = c.id

    WHERE q.id = ?
    AND q.certificate_id = ?

    LIMIT 1
";


$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


if (!$stmt) {

    exit(
        "시험 문제를 불러오는 중 오류가 발생했습니다."
    );
}


mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $questionId,
    $certificateId
);


if (
    !mysqli_stmt_execute(
        $stmt
    )
) {

    mysqli_stmt_close(
        $stmt
    );

    exit(
        "시험 문제를 불러오는 중 오류가 발생했습니다."
    );
}


$result =
    mysqli_stmt_get_result(
        $stmt
    );


$question =
    mysqli_fetch_assoc(
        $result
    );


mysqli_stmt_close(
    $stmt
);
$questionImages = [];

if ($question) {

    $imageSql = "
        SELECT
            image_path
        FROM question_images
        WHERE question_id = ?
        ORDER BY sort_order ASC
    ";

    $imageStmt =
        mysqli_prepare(
            $conn,
            $imageSql
        );

    if (!$imageStmt) {

        exit(
            "문제 이미지를 불러오는 중 오류가 발생했습니다."
        );
    }

    mysqli_stmt_bind_param(
        $imageStmt,
        "i",
        $questionId
    );

    if (
        !mysqli_stmt_execute(
            $imageStmt
        )
    ) {

        mysqli_stmt_close(
            $imageStmt
        );

        exit(
            "문제 이미지를 불러오는 중 오류가 발생했습니다."
        );
    }

    $imageResult =
        mysqli_stmt_get_result(
            $imageStmt
        );

    while (
        $imageRow =
            mysqli_fetch_assoc(
                $imageResult
            )
    ) {

        $questionImages[] =
            $imageRow[
                'image_path'
            ];
    }

    mysqli_stmt_close(
        $imageStmt
    );
}

/* =========================================
   문제가 없는 경우
========================================= */

if (!$question) {

    unset(
        $_SESSION[
            'exam_ids'
        ]
    );

    unset(
        $_SESSION[
            'exam_current'
        ]
    );

    unset(
        $_SESSION[
            'exam_answers'
        ]
    );

    unset(
        $_SESSION[
            'exam_start'
        ]
    );

    unset(
        $_SESSION[
            'certificate_id'
        ]
    );

    unset(
        $_SESSION[
            'exam_csrf_token'
        ]
    );


    exit(
        "
        시험 문제를 불러올 수 없습니다.
        <br><br>
        <a href='exam.php'>
            시험 목록으로 돌아가기
        </a>
        "
    );
}


/* =========================================
   현재 선택 답
========================================= */

$selected =
    $_SESSION[
        'exam_answers'
    ][$questionId]
    ?? 0;


/* =========================================
   풀이한 문제 수
========================================= */

$solvedCount = 0;


foreach (
    $_SESSION['exam_ids']
    as $examQuestionId
) {

    if (
        isset(
            $_SESSION[
                'exam_answers'
            ][
                (int)$examQuestionId
            ]
        )
    ) {

        $solvedCount++;
    }
}


/* =========================================
   남은 시간 재계산
========================================= */

$elapsed =
    time()
    -
    (int)$_SESSION[
        'exam_start'
    ];


$remaining =
    max(
        0,
        $limit - $elapsed
    );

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
        CBT 시험 | CertHub
    </title>


    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <link
        rel="stylesheet"
        href="css/exam_play.css"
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


<body>


<?php
include "includes/header.php";
?>


<div class="cbt-container">


    <div class="cbt-main">


        <!-- =================================
             Header
        ================================== -->

        <div class="cbt-header">


            <div>

                <span class="cbt-badge">

                    <?= htmlspecialchars(
                        $question[
                            'certificate_name'
                        ],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </span>


                <h1>
                    CBT 시험
                </h1>

            </div>


            <div
                class="timer"
                id="timer"
            >

                ⏱ 계산 중...

            </div>


        </div>



        <!-- =================================
             Progress
        ================================== -->

        <div class="progress-box">


            <div class="progress-info">

                <span>

                    문제
                    <?= $current + 1 ?>
                    /
                    <?= $total ?>

                </span>


                <span>

                    풀이
                    <?= $solvedCount ?>
                    /
                    <?= $total ?>

                </span>

            </div>


            <div class="progress">

                <div
                    class="progress-bar"
                    style="width:
                    <?= (
                        ($current + 1)
                        /
                        $total
                    ) * 100 ?>%;"
                ></div>

            </div>


        </div>



        <!-- =================================
             Exam Form
        ================================== -->

        <form
            method="post"
            id="examForm"
            action="exam_play.php"
        >


            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $examCsrfToken,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >


            <input
                type="hidden"
                name="action"
                id="actionInput"
                value=""
            >


            <input
                type="hidden"
                name="move_to"
                id="moveToInput"
                value=""
            >



            <!-- Question -->

            <div class="question-box">


                <span class="question-number">

                    Question
                    <?= $current + 1 ?>

                </span>


                <?php
$isPastExam =
    isset($_SESSION['exam_mode'])
    &&
    $_SESSION['exam_mode'] === 'past';
?>


<?php if (!$isPastExam): ?>

    <h2>

        <?= nl2br(
            htmlspecialchars(
                $question['question'],
                ENT_QUOTES,
                'UTF-8'
            )
        ) ?>

    </h2>

<?php else: ?>

    <h2 class="past-exam-title">

        <?= (int)$_SESSION['exam_source_year'] ?>년

        <?= (int)$_SESSION['exam_source_round'] ?>회

        기출문제 ·

        <?= $current + 1 ?>번

    </h2>

<?php endif; ?>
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

<?php elseif (!empty($question['question_image'])): ?>

    <div class="question-image-wrap">

        <img
            src="<?= htmlspecialchars(
                $question['question_image'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
            alt="문제 참고 이미지"
            class="question-image"
            loading="lazy"
        >

    </div>

<?php endif; ?>

            </div>



            <!-- Choices -->

            <div class="choices">


                <label class="choice">

                    <input
                        type="radio"
                        name="answer"
                        value="1"
                        <?= (int)$selected === 1
                            ? 'checked'
                            : ''
                        ?>
                    >

                    <span>

                        <strong>
                            ①
                        </strong>

                        <?= htmlspecialchars(
                            $question[
                                'choice1'
                            ],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </span>

                </label>



                <label class="choice">

                    <input
                        type="radio"
                        name="answer"
                        value="2"
                        <?= (int)$selected === 2
                            ? 'checked'
                            : ''
                        ?>
                    >

                    <span>

                        <strong>
                            ②
                        </strong>

                        <?= htmlspecialchars(
                            $question[
                                'choice2'
                            ],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </span>

                </label>



                <label class="choice">

                    <input
                        type="radio"
                        name="answer"
                        value="3"
                        <?= (int)$selected === 3
                            ? 'checked'
                            : ''
                        ?>
                    >

                    <span>

                        <strong>
                            ③
                        </strong>

                        <?= htmlspecialchars(
                            $question[
                                'choice3'
                            ],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </span>

                </label>



                <label class="choice">

                    <input
                        type="radio"
                        name="answer"
                        value="4"
                        <?= (int)$selected === 4
                            ? 'checked'
                            : ''
                        ?>
                    >

                    <span>

                        <strong>
                            ④
                        </strong>

                        <?= htmlspecialchars(
                            $question[
                                'choice4'
                            ],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </span>

                </label>


            </div>



            <!-- Buttons -->

            <div class="cbt-buttons">


                <?php if (
                    $current > 0
                ): ?>

                    <button
                        type="submit"
                        class="prev"
                        onclick="setAction('prev')"
                    >

                        ← 이전

                    </button>

                <?php endif; ?>



                <?php if (
                    $current
                    <
                    $total - 1
                ): ?>

                    <button
                        type="submit"
                        class="next"
                        onclick="setAction('next')"
                    >

                        다음 문제 →

                    </button>


                <?php else: ?>


                    <button
                        type="button"
                        class="next submit-btn"
                        onclick="submitExam()"
                    >

                        시험 제출

                    </button>


                <?php endif; ?>


            </div>


        </form>


    </div>



    <!-- =================================
         Question Navigation
    ================================== -->

    <aside class="question-nav">


        <h3>
            문제 번호
        </h3>


        <div class="question-summary">

            <span>

                완료
                <?= $solvedCount ?>

            </span>

            <span>

                미완료
                <?= $total - $solvedCount ?>

            </span>

        </div>



        <div class="number-grid">


            <?php for (
                $i = 0;
                $i < $total;
                $i++
            ): ?>


                <?php

                $class =
                    "number";


                if (
                    $i === $current
                ) {

                    $class .=
                        " active";
                }


                $navQuestionId =
                    (int)$_SESSION[
                        'exam_ids'
                    ][$i];


                if (
                    isset(
                        $_SESSION[
                            'exam_answers'
                        ][
                            $navQuestionId
                        ]
                    )
                ) {

                    $class .=
                        " solved";

                } else {

                    $class .=
                        " unsolved";
                }

                ?>


                <button
                    type="button"
                    class="<?= $class ?>"
                    onclick="moveQuestion(
                        <?= $i ?>
                    )"
                    aria-label="<?= $i + 1 ?>번 문제로 이동"
                >

                    <?= $i + 1 ?>

                </button>


            <?php endfor; ?>


        </div>



        <div class="nav-guide">


            <p>

                <span
                    class="guide-dot active-dot"
                ></span>

                현재 문제

            </p>


            <p>

                <span
                    class="guide-dot solved-dot"
                ></span>

                풀이 완료

            </p>


            <p>

                <span
                    class="guide-dot unsolved-dot"
                ></span>

                미풀이

            </p>


        </div>



        <button
            type="button"
            class="side-submit-btn"
            onclick="submitExam()"
        >

            시험 제출

        </button>


    </aside>


</div>


<?php
include "includes/footer.php";
?>


<script>

const examForm =
    document.getElementById(
        "examForm"
    );

const actionInput =
    document.getElementById(
        "actionInput"
    );

const moveToInput =
    document.getElementById(
        "moveToInput"
    );

const timer =
    document.getElementById(
        "timer"
    );


let examTime =
    <?= (int)$remaining ?>;

let timerInterval = null;

let examSubmitted = false;


/* =========================================
   Action 설정
========================================= */

function setAction(
    action
) {

    actionInput.value =
        action;
}


/* =========================================
   문제 번호 이동
========================================= */

function moveQuestion(
    questionIndex
) {

    if (examSubmitted) {
        return;
    }


    actionInput.value =
        "move";


    moveToInput.value =
        questionIndex;


    examSubmitted =
        true;


    examForm.submit();
}


/* =========================================
   시험 제출
========================================= */

function submitExam() {

    if (examSubmitted) {
        return;
    }


    const confirmed =
        confirm(
            "시험을 제출하시겠습니까?\n제출 후에는 답안을 수정할 수 없습니다."
        );


    if (!confirmed) {
        return;
    }


    /*
     * 현재 보고 있는 문제의 답을
     * 먼저 exam_play.php에 저장한 후
     * 서버에서 exam_submit.php로 POST한다.
     */

    examSubmitted =
        true;


    actionInput.value =
        "final_submit";


    examForm.submit();
}


/* =========================================
   시간초과
========================================= */

function submitByTimeout() {

    if (examSubmitted) {
        return;
    }


    examSubmitted =
        true;


    actionInput.value =
        "timeout_submit";


    examForm.submit();
}


/* =========================================
   Timer
========================================= */

function updateTimer() {

    if (examTime <= 0) {


        timer.textContent =
            "⏱ 00:00";


        timer.classList.add(
            "time-over"
        );


        clearInterval(
            timerInterval
        );


        alert(
            "시험 시간이 종료되었습니다.\n현재 답안까지 저장한 후 자동 제출합니다."
        );


        submitByTimeout();

        return;
    }


    const minutes =
        Math.floor(
            examTime / 60
        );


    const seconds =
        examTime % 60;


    const minuteText =
        String(
            minutes
        ).padStart(
            2,
            "0"
        );


    const secondText =
        String(
            seconds
        ).padStart(
            2,
            "0"
        );


    timer.textContent =
        "⏱ "
        +
        minuteText
        +
        ":"
        +
        secondText;


    if (
        examTime <= 300
    ) {

        timer.classList.add(
            "warning"
        );
    }


    examTime--;
}


updateTimer();


timerInterval =
    setInterval(
        updateTimer,
        1000
    );


/* =========================================
   페이지 이탈 경고
========================================= */

window.addEventListener(
    "beforeunload",
    function (event) {

        if (examSubmitted) {
            return;
        }


        event.preventDefault();

        event.returnValue =
            "";
    }
);


/* =========================================
   정상 Form 제출
========================================= */

examForm.addEventListener(
    "submit",
    function () {

        examSubmitted =
            true;
    }
);

</script>


</body>

</html>