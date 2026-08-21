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
   학과별 자격증 목록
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
        (int)$row['department_id'];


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
            (int)$row['certificate_id'],

        'name' =>
            $row['certificate_name']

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
   기본값
========================================= */

$department = 0;
$certificate = 0;

$difficulty = 'normal';

$question = '';

$choice1 = '';
$choice2 = '';
$choice3 = '';
$choice4 = '';

$answer = 1;

$explanation = '';

$errorMessage = '';


/* =========================================
   문제 등록 처리
========================================= */

if (
    $_SERVER[
        'REQUEST_METHOD'
    ] === 'POST'
) {


    /* CSRF */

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


    $question =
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
       입력값 검증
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
        $question === ''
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
                "선택한 학과에서 추천하지 않는 자격증입니다.";

        } else {


            /* =================================
               INSERT
            ================================== */

            $sql = "
                INSERT INTO questions
                (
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
                )

                VALUES
                (
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?
                )
            ";


            $stmt =
                mysqli_prepare(
                    $conn,
                    $sql
                );


            if (!$stmt) {

                exit(
                    "문제 등록 준비 중 오류가 발생했습니다."
                );
            }


            mysqli_stmt_bind_param(
                $stmt,
                "iissssssis",
                $department,
                $certificate,
                $difficulty,
                $question,
                $choice1,
                $choice2,
                $choice3,
                $choice4,
                $answer,
                $explanation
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
                    "문제를 등록하는 중 오류가 발생했습니다."
                );
            }


            mysqli_stmt_close(
                $stmt
            );


            header(
                "Location: questions.php?added=1"
            );

            exit;
        }
    }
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
        문제 추가 | CertHub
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
                QUESTION CREATE
            </span>

            <h1>
                ➕ 문제 추가
            </h1>

            <p>
                학과와 자격증을 선택하고
                새로운 CBT 문제를 등록합니다.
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



        <!-- 학과 -->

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
                as $index => $dept
            ): ?>


                <option
                    value="<?= (int)$dept['id'] ?>"
                    <?= (
                        $department > 0
                            ? $department === (int)$dept['id']
                            : $index === 0
                    )
                        ? 'selected'
                        : ''
                    ?>
                >

                    <?= htmlspecialchars(
                        $dept['name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </option>


            <?php endforeach; ?>


        </select>



        <!-- 자격증 -->

        <label for="certificateSelect">
            자격증
        </label>


        <select
            name="certificate_id"
            id="certificateSelect"
            required
        >
        </select>



        <!-- 난이도 -->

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
                <?= $difficulty === 'easy'
                    ? 'selected'
                    : ''
                ?>
            >
                하
            </option>

            <option
                value="normal"
                <?= $difficulty === 'normal'
                    ? 'selected'
                    : ''
                ?>
            >
                중
            </option>

            <option
                value="hard"
                <?= $difficulty === 'hard'
                    ? 'selected'
                    : ''
                ?>
            >
                상
            </option>

        </select>



        <!-- 문제 -->

        <label for="question">
            문제
        </label>


        <textarea
            name="question"
            id="question"
            rows="6"
            required
        ><?= htmlspecialchars(
            $question,
            ENT_QUOTES,
            'UTF-8'
        ) ?></textarea>



        <!-- 선택지 -->

        <label for="choice1">
            ① 선택지
        </label>

        <input
            type="text"
            name="choice1"
            id="choice1"
            value="<?= htmlspecialchars(
                $choice1,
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
                $choice2,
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
                $choice3,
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
                $choice4,
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
            required
        >



        <!-- 정답 -->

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
                    <?= $answer === $i
                        ? 'selected'
                        : ''
                    ?>
                >
                    <?= $i ?>번
                </option>

            <?php endfor; ?>

        </select>



        <!-- 해설 -->

        <label for="explanation">
            해설
        </label>


        <textarea
            name="explanation"
            id="explanation"
            rows="6"
            placeholder="정답에 대한 해설을 입력하세요."
        ><?= htmlspecialchars(
            $explanation,
            ENT_QUOTES,
            'UTF-8'
        ) ?></textarea>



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
                문제 등록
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
    <?= (int)$certificate ?>;


/*
 * 학과에 맞는 자격증 목록 생성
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
 * 처음 페이지 로드
 */

updateCertificates(
    currentCertificateId
);

</script>


</body>

</html>