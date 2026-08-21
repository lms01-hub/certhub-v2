<?php

session_start();

require_once "../db.php";


/* =========================================
   로그인 / 관리자 확인
========================================= */

if (!isset($_SESSION['user_id'])) {

    header("Location: ../login.php");
    exit;
}


if (
    !isset($_SESSION['role'])
    ||
    $_SESSION['role'] !== 'admin'
) {

    http_response_code(403);
    exit("관리자만 접근 가능합니다.");
}


/* =========================================
   문제 ID 확인
========================================= */

$id =
    isset($_GET['id'])
        ? (int)$_GET['id']
        : 0;


if ($id <= 0) {

    header("Location: questions.php");
    exit;
}


/* =========================================
   기존 문제 조회
========================================= */

$sql = "
    SELECT
        id,
        department_id,
        certificate_id,
        difficulty,
        question,
        choice1,
        choice2,
        choice3,
        choice4,
        answer,
        explanation

    FROM questions

    WHERE id = ?

    LIMIT 1
";


$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


if (!$stmt) {

    exit(
        "문제 조회 준비 중 오류가 발생했습니다."
    );
}


mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id
);


mysqli_stmt_execute(
    $stmt
);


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


if (!$question) {

    exit(
        "문제를 찾을 수 없습니다."
    );
}


/* =========================================
   학과 목록
========================================= */

$departmentResult =
    mysqli_query(
        $conn,
        "
        SELECT
            id,
            name

        FROM departments

        ORDER BY id ASC
        "
    );


if (!$departmentResult) {

    exit(
        "학과 목록을 불러오지 못했습니다."
    );
}


$departments = [];


while (
    $department =
        mysqli_fetch_assoc(
            $departmentResult
        )
) {

    $departments[] =
        $department;
}


/* =========================================
   학과별 추천 자격증 목록

   JS에서 사용
========================================= */

$mappingSql = "
    SELECT
        dc.department_id,

        c.id AS certificate_id,
        c.name AS certificate_name

    FROM department_certificates dc

    INNER JOIN certificates c
        ON c.id = dc.certificate_id

    ORDER BY
        dc.department_id ASC,
        c.id ASC
";


$mappingResult =
    mysqli_query(
        $conn,
        $mappingSql
    );


if (!$mappingResult) {

    exit(
        "자격증 목록을 불러오지 못했습니다."
    );
}


$departmentCertificates = [];


while (
    $row =
        mysqli_fetch_assoc(
            $mappingResult
        )
) {

    $departmentId =
        (int)$row[
            'department_id'
        ];


    if (
        !isset(
            $departmentCertificates[
                $departmentId
            ]
        )
    ) {

        $departmentCertificates[
            $departmentId
        ] = [];
    }


    $departmentCertificates[
        $departmentId
    ][] = [

        'id' =>
            (int)$row[
                'certificate_id'
            ],

        'name' =>
            $row[
                'certificate_name'
            ]

    ];
}


/* =========================================
   CSRF
========================================= */

if (
    empty(
        $_SESSION[
            'admin_csrf_token'
        ]
    )
) {

    $_SESSION[
        'admin_csrf_token'
    ] =
        bin2hex(
            random_bytes(32)
        );
}


$adminCsrfToken =
    $_SESSION[
        'admin_csrf_token'
    ];


/* =========================================
   수정 처리
========================================= */

$errorMessage = "";


if (
    $_SERVER[
        'REQUEST_METHOD'
    ] === 'POST'
) {


    /* CSRF 확인 */

    $csrfToken =
        $_POST[
            'csrf_token'
        ] ?? '';


    if (
        !hash_equals(
            $_SESSION[
                'admin_csrf_token'
            ],
            $csrfToken
        )
    ) {

        exit(
            "잘못된 요청입니다."
        );
    }



    /* 입력값 */

    $department =
        (int)(
            $_POST[
                'department_id'
            ] ?? 0
        );


    $certificate =
        (int)(
            $_POST[
                'certificate_id'
            ] ?? 0
        );


    $difficulty =
        trim(
            $_POST[
                'difficulty'
            ] ?? ''
        );


    $text =
        trim(
            $_POST[
                'question'
            ] ?? ''
        );


    $choice1 =
        trim(
            $_POST[
                'choice1'
            ] ?? ''
        );


    $choice2 =
        trim(
            $_POST[
                'choice2'
            ] ?? ''
        );


    $choice3 =
        trim(
            $_POST[
                'choice3'
            ] ?? ''
        );


    $choice4 =
        trim(
            $_POST[
                'choice4'
            ] ?? ''
        );


    $answer =
        (int)(
            $_POST[
                'answer'
            ] ?? 0
        );


    $explanation =
        trim(
            $_POST[
                'explanation'
            ] ?? ''
        );


    $allowedDifficulties = [

        'easy',
        'normal',
        'hard'

    ];


    /* =====================================
       기본 입력 검증
    ====================================== */

    if (
        $department <= 0
        ||
        $certificate <= 0
        ||
        !in_array(
            $difficulty,
            $allowedDifficulties,
            true
        )
        ||
        $text === ''
        ||
        $choice1 === ''
        ||
        $choice2 === ''
        ||
        $choice3 === ''
        ||
        $choice4 === ''
        ||
        $answer < 1
        ||
        $answer > 4
    ) {

        $errorMessage =
            "입력값을 확인해주세요.";

    } else {


        /* =================================
           학과 ↔ 자격증 매핑 검증
        ================================== */

        $checkSql = "
            SELECT 1

            FROM department_certificates

            WHERE department_id = ?
            AND certificate_id = ?

            LIMIT 1
        ";


        $checkStmt =
            mysqli_prepare(
                $conn,
                $checkSql
            );


        if (!$checkStmt) {

            exit(
                "자격증 검증 준비 중 오류가 발생했습니다."
            );
        }


        mysqli_stmt_bind_param(
            $checkStmt,
            "ii",
            $department,
            $certificate
        );


        mysqli_stmt_execute(
            $checkStmt
        );


        $checkResult =
            mysqli_stmt_get_result(
                $checkStmt
            );


        $validMapping =
            mysqli_fetch_assoc(
                $checkResult
            );


        mysqli_stmt_close(
            $checkStmt
        );


        if (!$validMapping) {

            $errorMessage =
                "선택한 학과와 자격증 조합이 올바르지 않습니다.";

        } else {


            /* =================================
               문제 수정
            ================================== */

            $updateSql = "
                UPDATE questions

                SET
                    department_id = ?,
                    certificate_id = ?,
                    difficulty = ?,
                    question = ?,
                    choice1 = ?,
                    choice2 = ?,
                    choice3 = ?,
                    choice4 = ?,
                    answer = ?,
                    explanation = ?

                WHERE id = ?
            ";


            $updateStmt =
                mysqli_prepare(
                    $conn,
                    $updateSql
                );


            if (!$updateStmt) {

                exit(
                    "문제 수정 준비 중 오류가 발생했습니다."
                );
            }


            mysqli_stmt_bind_param(
                $updateStmt,
                "iissssssisi",
                $department,
                $certificate,
                $difficulty,
                $text,
                $choice1,
                $choice2,
                $choice3,
                $choice4,
                $answer,
                $explanation,
                $id
            );


            if (
                !mysqli_stmt_execute(
                    $updateStmt
                )
            ) {

                mysqli_stmt_close(
                    $updateStmt
                );

                exit(
                    "문제를 수정하는 중 오류가 발생했습니다."
                );
            }


            mysqli_stmt_close(
                $updateStmt
            );


            header(
                "Location: questions.php?updated=1"
            );

            exit;
        }
    }


    /*
     * 검증 실패 시 사용자가 입력했던 값을
     * 폼에 그대로 유지
     */

    $question[
        'department_id'
    ] = $department;


    $question[
        'certificate_id'
    ] = $certificate;


    $question[
        'difficulty'
    ] = $difficulty;


    $question[
        'question'
    ] = $text;


    $question[
        'choice1'
    ] = $choice1;


    $question[
        'choice2'
    ] = $choice2;


    $question[
        'choice3'
    ] = $choice3;


    $question[
        'choice4'
    ] = $choice4;


    $question[
        'answer'
    ] = $answer;


    $question[
        'explanation'
    ] = $explanation;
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
        문제 수정 | CertHub
    </title>


    <link
        rel="stylesheet"
        href="../css/style.css"
    >

    <link
        rel="stylesheet"
        href="../css/admin.css"
    >

</head>


<body>


<div class="admin-container">


    <div class="admin-page-heading">

        <div>

            <span class="admin-eyebrow">
                QUESTION EDIT
            </span>

            <h1>
                ✏ 문제 수정
            </h1>

            <p>
                문제 내용과 학과,
                자격증 정보를 수정할 수 있습니다.
            </p>

        </div>


        <a
            href="questions.php"
            class="reset-btn"
        >
            ← 문제 목록
        </a>

    </div>



    <?php if (
        $errorMessage !== ''
    ): ?>

        <div
            style="
                margin-bottom:20px;
                padding:14px 16px;
                border:1px solid #fecaca;
                border-radius:10px;
                color:#b91c1c;
                background:#fef2f2;
                font-weight:700;
            "
        >

            <?= htmlspecialchars(
                $errorMessage,
                ENT_QUOTES,
                'UTF-8'
            ) ?>

        </div>

    <?php endif; ?>



    <form
        method="post"
        class="admin-question-form"
    >


        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(
                $adminCsrfToken,
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
        >



        <!-- =================================
             학과
        ================================== -->

        <label for="departmentSelect">
            학과
        </label>


        <select
            name="department_id"
            id="departmentSelect"
            required
        >


            <?php foreach (
                $departments
                as $department
            ): ?>


                <option
                    value="<?= (int)$department['id'] ?>"
                    <?= (int)$question[
                        'department_id'
                    ] ===
                    (int)$department['id']
                        ? 'selected'
                        : ''
                    ?>
                >

                    <?= htmlspecialchars(
                        $department['name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </option>


            <?php endforeach; ?>


        </select>



        <!-- =================================
             자격증
        ================================== -->

        <label for="certificateSelect">
            자격증
        </label>


        <select
            name="certificate_id"
            id="certificateSelect"
            required
        >
        </select>



        <!-- =================================
             난이도
        ================================== -->

        <label for="difficulty">
            난이도
        </label>


        <select
            name="difficulty"
            id="difficulty"
            required
        >


            <option
                value="easy"
                <?= $question[
                    'difficulty'
                ] === 'easy'
                    ? 'selected'
                    : ''
                ?>
            >
                하
            </option>


            <option
                value="normal"
                <?= $question[
                    'difficulty'
                ] === 'normal'
                    ? 'selected'
                    : ''
                ?>
            >
                중
            </option>


            <option
                value="hard"
                <?= $question[
                    'difficulty'
                ] === 'hard'
                    ? 'selected'
                    : ''
                ?>
            >
                상
            </option>


        </select>



        <!-- =================================
             문제
        ================================== -->

        <label for="question">
            문제
        </label>


        <textarea
            name="question"
            id="question"
            rows="6"
            required
        ><?= htmlspecialchars(
            $question['question'],
            ENT_QUOTES,
            'UTF-8'
        ) ?></textarea>



        <!-- =================================
             선택지
        ================================== -->

        <label for="choice1">
            ① 선택지
        </label>


        <input
            type="text"
            name="choice1"
            id="choice1"
            value="<?= htmlspecialchars(
                $question['choice1'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
            required
        >


        <label for="choice2">
            ② 선택지
        </label>


        <input
            type="text"
            name="choice2"
            id="choice2"
            value="<?= htmlspecialchars(
                $question['choice2'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
            required
        >


        <label for="choice3">
            ③ 선택지
        </label>


        <input
            type="text"
            name="choice3"
            id="choice3"
            value="<?= htmlspecialchars(
                $question['choice3'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
            required
        >


        <label for="choice4">
            ④ 선택지
        </label>


        <input
            type="text"
            name="choice4"
            id="choice4"
            value="<?= htmlspecialchars(
                $question['choice4'],
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
            required
        >



        <!-- =================================
             정답
        ================================== -->

        <label for="answer">
            정답
        </label>


        <select
            name="answer"
            id="answer"
            required
        >


            <?php for (
                $i = 1;
                $i <= 4;
                $i++
            ): ?>


                <option
                    value="<?= $i ?>"
                    <?= (int)$question[
                        'answer'
                    ] === $i
                        ? 'selected'
                        : ''
                    ?>
                >

                    <?= $i ?>번

                </option>


            <?php endfor; ?>


        </select>



        <!-- =================================
             해설
        ================================== -->

        <label for="explanation">
            해설
        </label>


        <textarea
            name="explanation"
            id="explanation"
            rows="6"
            placeholder="문제에 대한 해설을 입력하세요."
        ><?= htmlspecialchars(
            $question['explanation'] ?? '',
            ENT_QUOTES,
            'UTF-8'
        ) ?></textarea>



        <!-- =================================
             버튼
        ================================== -->

        <div
            style="
                display:flex;
                gap:10px;
                margin-top:24px;
            "
        >

            <button
                type="submit"
                class="add-btn"
            >
                수정 완료
            </button>


            <a
                href="questions.php"
                class="reset-btn"
            >
                취소
            </a>

        </div>


    </form>


</div>



<script>

/*
 * =========================================
 * 학과별 자격증
 * =========================================
 */

const departmentCertificates =
    <?= json_encode(
        $departmentCertificates,
        JSON_UNESCAPED_UNICODE
        |
        JSON_UNESCAPED_SLASHES
    ) ?>;


const departmentSelect =
    document.getElementById(
        "departmentSelect"
    );


const certificateSelect =
    document.getElementById(
        "certificateSelect"
    );


const currentCertificateId =
    <?= (int)$question[
        'certificate_id'
    ] ?>;


/*
 * 자격증 목록 갱신
 */

function updateCertificates(
    selectedCertificateId = null
) {

    const departmentId =
        departmentSelect.value;


    certificateSelect.innerHTML =
        "";


    const certificates =
        departmentCertificates[
            departmentId
        ]
        || [];


    if (
        certificates.length === 0
    ) {

        const option =
            document.createElement(
                "option"
            );


        option.value = "";

        option.textContent =
            "등록된 추천 자격증이 없습니다.";


        certificateSelect.appendChild(
            option
        );


        certificateSelect.disabled =
            true;


        return;
    }


    certificateSelect.disabled =
        false;


    certificates.forEach(
        function (certificate) {

            const option =
                document.createElement(
                    "option"
                );


            option.value =
                certificate.id;


            option.textContent =
                certificate.name;


            if (
                selectedCertificateId
                !== null
                &&
                Number(
                    certificate.id
                )
                ===
                Number(
                    selectedCertificateId
                )
            ) {

                option.selected =
                    true;
            }


            certificateSelect.appendChild(
                option
            );

        }
    );

}


/*
 * 학과 변경
 */

departmentSelect.addEventListener(
    "change",
    function () {

        updateCertificates();

    }
);


/*
 * 최초 실행 시
 * 기존 자격증 선택
 */

updateCertificates(
    currentCertificateId
);

</script>


</body>

</html>