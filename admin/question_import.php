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
   CSRF
========================================= */

if (
    empty($_SESSION['admin_csrf_token'])
) {

    $_SESSION['admin_csrf_token'] =
        bin2hex(
            random_bytes(32)
        );
}


$adminCsrfToken =
    $_SESSION['admin_csrf_token'];


/* =========================================
   자격증 목록
========================================= */

$certificates = [];
$certificateNames = [];

$certificateResult =
    mysqli_query(
        $conn,
        "
        SELECT DISTINCT
            c.id,
            c.name

        FROM certificates c

        INNER JOIN department_certificates dc
            ON dc.certificate_id = c.id

        ORDER BY c.name ASC
        "
    );


if (!$certificateResult) {

    exit(
        "자격증 목록을 불러오지 못했습니다."
    );
}


while (
    $row =
        mysqli_fetch_assoc(
            $certificateResult
        )
) {

    $certificates[] =
        $row;

    $certificateNames[
        (int)$row['id']
    ] = $row['name'];
}


/* =========================================
   기본값
========================================= */

$errorMessage = '';
$successMessage = '';

$importResult = null;

$selectedCertificate = 1;

$sourceYear =
    (int)date('Y');

$sourceRound = 1;

$difficulty = 'normal';


/* =========================================
   POST
========================================= */

if (
    $_SERVER['REQUEST_METHOD']
    === 'POST'
) {

    /* -------------------------------------
       CSRF
    ------------------------------------- */

    $csrfToken =
        $_POST['csrf_token']
        ?? '';

    if (
        !hash_equals(
            $adminCsrfToken,
            $csrfToken
        )
    ) {

        http_response_code(403);

        exit(
            "잘못된 요청입니다."
        );
    }


    /* -------------------------------------
       입력값
    ------------------------------------- */

    $selectedCertificate =
        (int)(
            $_POST['certificate_id']
            ?? 0
        );

    $sourceYear =
        (int)(
            $_POST['source_year']
            ?? 0
        );

    $sourceRound =
        (int)(
            $_POST['source_round']
            ?? 0
        );

    $difficulty =
        $_POST['difficulty']
        ?? 'normal';


    if (
        !in_array(
            $difficulty,
            [
                'easy',
                'normal',
                'hard'
            ],
            true
        )
    ) {

        $difficulty =
            'normal';
    }


    /* -------------------------------------
       입력값 검증
    ------------------------------------- */

    if ($selectedCertificate <= 0) {

        $errorMessage =
            "자격증을 선택해주세요.";

    } elseif (
        $sourceYear < 2000
        ||
        $sourceYear > 2100
    ) {

        $errorMessage =
            "올바른 출제연도를 입력해주세요.";

    } elseif (
        $sourceRound < 1
        ||
        $sourceRound > 20
    ) {

        $errorMessage =
            "올바른 회차를 입력해주세요.";

    } elseif (
        !isset($_FILES['pdf_file'])
        ||
        $_FILES['pdf_file']['error']
        !== UPLOAD_ERR_OK
    ) {

        $errorMessage =
            "PDF 파일을 선택해주세요.";
    }


    /* =====================================
       PDF 검증
    ===================================== */

    if ($errorMessage === '') {

        $uploadedFile =
            $_FILES['pdf_file'];

        $originalName =
            $uploadedFile['name'];

        $extension =
            strtolower(
                pathinfo(
                    $originalName,
                    PATHINFO_EXTENSION
                )
            );


        if ($extension !== 'pdf') {

            $errorMessage =
                "PDF 파일만 업로드할 수 있습니다.";
        }


        /*
         * 20MB 제한
         */
        if (
            $errorMessage === ''
            &&
            (int)$uploadedFile['size']
            > 20 * 1024 * 1024
        ) {

            $errorMessage =
                "PDF 파일은 20MB 이하만 업로드할 수 있습니다.";
        }


        /*
         * MIME 검사
         */
        if ($errorMessage === '') {

            $finfo =
                finfo_open(
                    FILEINFO_MIME_TYPE
                );

            $mimeType =
                $finfo
                    ? finfo_file(
                        $finfo,
                        $uploadedFile['tmp_name']
                    )
                    : '';

            if ($finfo) {

                finfo_close(
                    $finfo
                );
            }


            if (
                $mimeType
                !== 'application/pdf'
            ) {

                $errorMessage =
                    "올바른 PDF 파일이 아닙니다.";
            }
        }
    }


    /* =====================================
       자격증 존재 + 대표 학과 확인
    ===================================== */

    $departmentId = 0;

    if ($errorMessage === '') {

        $mappingSql = "
            SELECT
                dc.department_id

            FROM department_certificates dc

            WHERE dc.certificate_id = ?

            ORDER BY dc.department_id ASC

            LIMIT 1
        ";


        $mappingStmt =
            mysqli_prepare(
                $conn,
                $mappingSql
            );


        if (!$mappingStmt) {

            $errorMessage =
                "자격증 정보를 확인하지 못했습니다.";

        } else {

            mysqli_stmt_bind_param(
                $mappingStmt,
                "i",
                $selectedCertificate
            );


            mysqli_stmt_execute(
                $mappingStmt
            );


            $mappingResult =
                mysqli_stmt_get_result(
                    $mappingStmt
                );


            $mappingRow =
                mysqli_fetch_assoc(
                    $mappingResult
                );


            mysqli_stmt_close(
                $mappingStmt
            );


            if (!$mappingRow) {

                $errorMessage =
                    "학과와 연결되지 않은 자격증입니다.";

            } else {

                $departmentId =
                    (int)$mappingRow[
                        'department_id'
                    ];
            }
        }
    }


    /* =====================================
       PDF 저장
    ===================================== */

    if ($errorMessage === '') {

        $importDirectory =
            dirname(__DIR__)
            . '/storage/pdf_imports';


        if (!is_dir($importDirectory)) {

            mkdir(
                $importDirectory,
                0775,
                true
            );
        }


        $safeFileName =
            sprintf(
                'cert_%d_%d_%d_%s.pdf',
                $selectedCertificate,
                $sourceYear,
                $sourceRound,
                bin2hex(
                    random_bytes(5)
                )
            );


        $pdfPath =
            $importDirectory
            . '/'
            . $safeFileName;


        if (
            !move_uploaded_file(
                $uploadedFile['tmp_name'],
                $pdfPath
            )
        ) {

            $errorMessage =
                "PDF 파일 저장에 실패했습니다.";
        }
    }


    /* =====================================
       기존 Parser v3 실행
    ===================================== */

    if ($errorMessage === '') {

        $parserPath =
            dirname(__DIR__)
            . '/includes/pdf_question_parser.php';


        if (!is_file($parserPath)) {

            $errorMessage =
                "PDF 파서를 찾을 수 없습니다.";

        } else {

            $command =
                'php '
                . escapeshellarg(
                    $parserPath
                )
                . ' '
                . escapeshellarg(
                    $pdfPath
                )
                . ' 2>&1';


            $parserOutput = [];

            $parserExitCode = 0;


            exec(
                $command,
                $parserOutput,
                $parserExitCode
            );


            if ($parserExitCode !== 0) {

                $errorMessage =
                    "PDF 분석에 실패했습니다.\n"
                    . implode(
                        "\n",
                        $parserOutput
                    );
            }
        }
    }


    /* =====================================
       Parser 이미지 결과 수집
    ===================================== */

    $questionImageGroups = [];

    if ($errorMessage === '') {

        $cropDirectory =
            dirname(__DIR__)
            . '/storage/pdf_test/auto_crops';


        if (!is_dir($cropDirectory)) {

            $errorMessage =
                "문제 이미지 생성 결과를 찾을 수 없습니다.";

        } else {

            $cropFiles =
                glob(
                    $cropDirectory
                    . '/q*.png'
                );


            if (!$cropFiles) {

                $errorMessage =
                    "생성된 문제 이미지가 없습니다.";

            } else {

                foreach (
                    $cropFiles
                    as $cropFile
                ) {

                    $baseName =
                        basename(
                            $cropFile
                        );


                    /*
                     * q01.png
                     * q16_1.png
                     * q16_2.png
                     */
                    if (
                        !preg_match(
                            '/^q(\d{2})(?:_(\d+))?\.png$/',
                            $baseName,
                            $matches
                        )
                    ) {

                        continue;
                    }


                    $questionNumber =
                        (int)$matches[1];


                    $part =
                        isset($matches[2])
                            ? (int)$matches[2]
                            : 1;


                    if (
                        !isset(
                            $questionImageGroups[
                                $questionNumber
                            ]
                        )
                    ) {

                        $questionImageGroups[
                            $questionNumber
                        ] = [];
                    }


                    $questionImageGroups[
                        $questionNumber
                    ][$part] =
                        $cropFile;
                }


                ksort(
                    $questionImageGroups
                );


                foreach (
                    $questionImageGroups
                    as &$group
                ) {

                    ksort(
                        $group
                    );
                }

                unset(
                    $group
                );
            }
        }
    }


    /* =====================================
       PDF 보기(choice) 결과 읽기
    ===================================== */

    $questionChoices = [];

    if ($errorMessage === '') {

        $choicesJsonPath =
            dirname(__DIR__)
            . '/storage/pdf_test/auto_crops/choices.json';


        if (!is_file($choicesJsonPath)) {

            $errorMessage =
                "보기 추출 결과(choices.json)를 찾을 수 없습니다.";

        } else {

            $choicesJson =
                file_get_contents(
                    $choicesJsonPath
                );


            if ($choicesJson === false) {

                $errorMessage =
                    "보기 추출 결과를 읽지 못했습니다.";

            } else {

                $decodedChoices =
                    json_decode(
                        $choicesJson,
                        true
                    );


                if (!is_array($decodedChoices)) {

                    $errorMessage =
                        "보기 추출 결과 형식이 올바르지 않습니다.";

                } else {

                    foreach (
                        $decodedChoices
                        as $number => $choices
                    ) {

                        $questionNumber =
                            (int)$number;


                        if (
                            !is_array($choices)
                        ) {
                            continue;
                        }


                        /*
                         * 그림형 문제처럼 텍스트 보기가
                         * 정상적으로 4개 추출되지 않은 경우는
                         * 아래 DB 등록 단계에서 ①~④ fallback 사용.
                         */
                        if (
                            !isset(
                                $choices[1],
                                $choices[2],
                                $choices[3],
                                $choices[4]
                            )
                        ) {

                            continue;
                        }


                        $questionChoices[
                            $questionNumber
                        ] = [

                            1 =>
                                trim(
                                    (string)$choices[1]
                                ),

                            2 =>
                                trim(
                                    (string)$choices[2]
                                ),

                            3 =>
                                trim(
                                    (string)$choices[3]
                                ),

                            4 =>
                                trim(
                                    (string)$choices[4]
                                ),
                        ];
                    }


                    ksort(
                        $questionChoices
                    );
                }
            }
        }
    }


    /* =====================================
       PDF 정답 추출
    ===================================== */

    $answers = [];

    if ($errorMessage === '') {

        $pdftotext =
            trim(
                (string)shell_exec(
                    'command -v pdftotext'
                )
            );


        if ($pdftotext === '') {

            $errorMessage =
                "pdftotext를 찾을 수 없습니다.";

        } else {

            $tempTextFile =
                tempnam(
                    sys_get_temp_dir(),
                    'certhub_answer_'
                );


            if ($tempTextFile === false) {

                $errorMessage =
                    "임시 파일 생성 실패";

            } else {

                $answerCommand =
                    escapeshellcmd(
                        $pdftotext
                    )
                    . ' -layout '
                    . escapeshellarg(
                        $pdfPath
                    )
                    . ' '
                    . escapeshellarg(
                        $tempTextFile
                    )
                    . ' 2>&1';


                exec(
                    $answerCommand,
                    $answerOutput,
                    $answerExitCode
                );


                if (
                    $answerExitCode !== 0
                    ||
                    !is_file(
                        $tempTextFile
                    )
                ) {

                    $errorMessage =
                        "정답 추출에 실패했습니다.";

                } else {

                    $plainText =
                        file_get_contents(
                            $tempTextFile
                        );


                    if ($plainText === false) {

                        $errorMessage =
                            "PDF 텍스트를 읽지 못했습니다.";

                    } else {

                        $answerPosition =
                            mb_strrpos(
                                $plainText,
                                '정답',
                                0,
                                'UTF-8'
                            );


                        if (
                            $answerPosition
                            !== false
                        ) {

                            $answerText =
                                mb_substr(
                                    $plainText,
                                    $answerPosition,
                                    null,
                                    'UTF-8'
                                );

                        } else {

                            $answerText =
                                $plainText;
                        }


                        preg_match_all(
                            '/(?<!\d)(\d{1,3})\s*\.\s*([①②③④])/u',
                            $answerText,
                            $answerMatches,
                            PREG_SET_ORDER
                        );


                        $answerMap = [
                            '①' => 1,
                            '②' => 2,
                            '③' => 3,
                            '④' => 4
                        ];


                        foreach (
                            $answerMatches
                            as $answerMatch
                        ) {

                            $number =
                                (int)$answerMatch[1];


                            $answers[$number] =
                                $answerMap[
                                    $answerMatch[2]
                                ];
                        }


                        ksort(
                            $answers
                        );
                    }
                }


                @unlink(
                    $tempTextFile
                );
            }
        }
    }


    /* =====================================
       분석 결과 검증
    ===================================== */

    if ($errorMessage === '') {

        if (
            count($questionImageGroups)
            === 0
        ) {

            $errorMessage =
                "문제를 찾지 못했습니다.";

        } elseif (
            count($answers)
            === 0
        ) {

            $errorMessage =
                "정답을 찾지 못했습니다.";

        } else {

            foreach (
                $questionImageGroups
                as $number => $images
            ) {

                if (
                    !isset(
                        $answers[$number]
                    )
                ) {

                    $errorMessage =
                        "{$number}번 문제의 정답을 찾지 못했습니다.";

                    break;
                }
            }
        }
    }


    /* =====================================
       최종 업로드 이미지 폴더
    ===================================== */

    if ($errorMessage === '') {

        $relativeImageDirectory =
            sprintf(
                'uploads/questions/cert_%d/%d_%d',
                $selectedCertificate,
                $sourceYear,
                $sourceRound
            );


        $absoluteImageDirectory =
            dirname(__DIR__)
            . '/'
            . $relativeImageDirectory;


        if (!is_dir($absoluteImageDirectory)) {

            if (
                !mkdir(
                    $absoluteImageDirectory,
                    0775,
                    true
                )
                &&
                !is_dir(
                    $absoluteImageDirectory
                )
            ) {

                $errorMessage =
                    "문제 이미지 저장 폴더 생성에 실패했습니다.";
            }
        }
    }


    /* =====================================
       DB 등록
    ===================================== */

    if ($errorMessage === '') {

        $insertedCount = 0;
        $skippedCount = 0;
        $imageCount = 0;
        $failedCount = 0;


        mysqli_begin_transaction(
            $conn
        );


        try {

            $duplicateSql = "
                SELECT
                    id

                FROM questions

                WHERE certificate_id = ?
                AND source_type = 'pdf'
                AND source_year = ?
                AND source_round = ?
                AND source_number = ?

                LIMIT 1
            ";


            $duplicateStmt =
                mysqli_prepare(
                    $conn,
                    $duplicateSql
                );


            if (!$duplicateStmt) {

                throw new Exception(
                    "중복 검사 준비 실패"
                );
            }


            $questionSql = "
                INSERT INTO questions
                (
                    department_id,
                    certificate_id,
                    question,
                    choice1,
                    choice2,
                    choice3,
                    choice4,
                    answer,
                    explanation,
                    source_type,
                    source_year,
                    source_round,
                    source_number,
                    difficulty
                )

                VALUES
                (
                    ?, ?,
                    ?,
                    ?, ?, ?, ?,
                    ?,
                    NULL,
                    'pdf',
                    ?, ?, ?,
                    ?
                )
            ";


            $questionStmt =
                mysqli_prepare(
                    $conn,
                    $questionSql
                );


            if (!$questionStmt) {

                throw new Exception(
                    "문제 등록 준비 실패"
                );
            }


            $imageSql = "
                INSERT INTO question_images
                (
                    question_id,
                    image_path,
                    sort_order
                )

                VALUES
                (
                    ?, ?, ?
                )
            ";


            $imageStmt =
                mysqli_prepare(
                    $conn,
                    $imageSql
                );


            if (!$imageStmt) {

                throw new Exception(
                    "문제 이미지 등록 준비 실패"
                );
            }


        


            foreach (
                $questionImageGroups
                as $number => $images
            ) {

                mysqli_stmt_bind_param(
                    $duplicateStmt,
                    "iiii",
                    $selectedCertificate,
                    $sourceYear,
                    $sourceRound,
                    $number
                );


                mysqli_stmt_execute(
                    $duplicateStmt
                );


                $duplicateResult =
                    mysqli_stmt_get_result(
                        $duplicateStmt
                    );


                if (
                    mysqli_fetch_assoc(
                        $duplicateResult
                    )
                ) {
                    $skippedCount++;
                    continue;
                }


                $questionText =
                    sprintf(
                        '%d년 %d회 %s %d번',
                        $sourceYear,
                        $sourceRound,
                        $certificateNames[$selectedCertificate],
                        $number
                    );


                /*
                 * 일반 텍스트 보기 추출 성공:
                 * 실제 선택지 문장을 DB에 저장.
                 *
                 * 그림형/회로형 문제처럼 텍스트 보기 추출 실패:
                 * ①~④만 저장하고 학생은 원본 문제 이미지를 보고 선택.
                 */
                if (
                    isset(
                        $questionChoices[$number][1],
                        $questionChoices[$number][2],
                        $questionChoices[$number][3],
                        $questionChoices[$number][4]
                    )
                ) {

                    $choice1 =
                        $questionChoices[$number][1];

                    $choice2 =
                        $questionChoices[$number][2];

                    $choice3 =
                        $questionChoices[$number][3];

                    $choice4 =
                        $questionChoices[$number][4];

                } else {

                    $choice1 = '①';
                    $choice2 = '②';
                    $choice3 = '③';
                    $choice4 = '④';
                }

                $answer =
                    (int)$answers[$number];


                mysqli_stmt_bind_param(
                    $questionStmt,
                    "iisssssiiiis",
                    $departmentId,
                    $selectedCertificate,
                    $questionText,
                    $choice1,
                    $choice2,
                    $choice3,
                    $choice4,
                    $answer,
                    $sourceYear,
                    $sourceRound,
                    $number,
                    $difficulty
                );


                if (
                    !mysqli_stmt_execute(
                        $questionStmt
                    )
                ) {

                    $failedCount++;

                    throw new Exception(
                        "{$number}번 문제 등록 실패"
                    );
                }


                $questionId =
                    mysqli_insert_id(
                        $conn
                    );


                $insertedCount++;


                foreach (
                    $images
                    as $sortOrder => $sourceImage
                ) {

                    $extension =
                        pathinfo(
                            $sourceImage,
                            PATHINFO_EXTENSION
                        );


                    $targetFileName =
                        count($images) > 1
                            ? sprintf(
                                'q%02d_%d.%s',
                                $number,
                                $sortOrder,
                                $extension
                            )
                            : sprintf(
                                'q%02d.%s',
                                $number,
                                $extension
                            );


                    $targetAbsolutePath =
                        $absoluteImageDirectory
                        . '/'
                        . $targetFileName;


                    $targetRelativePath =
                        $relativeImageDirectory
                        . '/'
                        . $targetFileName;


                    if (
                        !copy(
                            $sourceImage,
                            $targetAbsolutePath
                        )
                    ) {

                        throw new Exception(
                            "{$number}번 이미지 복사 실패"
                        );
                    }


                    $sortOrderInt =
                        (int)$sortOrder;


                    mysqli_stmt_bind_param(
                        $imageStmt,
                        "isi",
                        $questionId,
                        $targetRelativePath,
                        $sortOrderInt
                    );


                    if (
                        !mysqli_stmt_execute(
                            $imageStmt
                        )
                    ) {

                        throw new Exception(
                            "{$number}번 이미지 DB 등록 실패"
                        );
                    }


                    $imageCount++;
                }
            }


            mysqli_stmt_close(
                $duplicateStmt
            );

            mysqli_stmt_close(
                $questionStmt
            );

            mysqli_stmt_close(
                $imageStmt
            );


            mysqli_commit(
                $conn
            );


            $importResult = [

                'questions_found' =>
                    count(
                        $questionImageGroups
                    ),

                'answers_found' =>
                    count(
                        $answers
                    ),

                'choices_found' =>
                    count(
                        $questionChoices
                    ),

                'inserted' =>
                    $insertedCount,

                'skipped' =>
                    $skippedCount,

                'images' =>
                    $imageCount,

                'failed' =>
                    $failedCount
            ];


            $successMessage =
                "PDF 문제 자동등록이 완료되었습니다.";


        } catch (Throwable $e) {

            mysqli_rollback(
                $conn
            );


            $errorMessage =
                "PDF 문제 등록 중 오류가 발생했습니다: "
                . $e->getMessage();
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
        PDF 문제 일괄 등록 | CertHub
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

<div
    style="
        max-width: 900px;
        margin: 50px auto;
        padding: 0 20px;
    "
>

    <div
        style="
            margin-bottom: 30px;
        "
    >

        <a
            href="questions.php"
        >
            ← 문제 관리
        </a>

        <h1>
            PDF 문제 일괄 등록
        </h1>

        <p>
            기출문제 PDF를 업로드하면 문제 이미지,
            정답, 페이지 연결 문제를 자동 처리하여
            CBT 문제로 등록합니다.
        </p>

    </div>


    <?php if ($errorMessage !== ''): ?>

        <div
            style="
                padding: 16px;
                margin-bottom: 20px;
                border-radius: 12px;
                background: #fee2e2;
            "
        >
            <?= nl2br(
                htmlspecialchars(
                    $errorMessage,
                    ENT_QUOTES,
                    'UTF-8'
                )
            ) ?>
        </div>

    <?php endif; ?>


    <?php if ($successMessage !== ''): ?>

        <div
            style="
                padding: 16px;
                margin-bottom: 20px;
                border-radius: 12px;
                background: #dcfce7;
            "
        >
            <?= htmlspecialchars(
                $successMessage,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </div>

    <?php endif; ?>


    <?php if ($importResult): ?>

        <div
            style="
                display: grid;
                grid-template-columns:
                    repeat(auto-fit, minmax(140px, 1fr));
                gap: 12px;
                margin-bottom: 30px;
            "
        >

            <div>
                <strong>
                    <?= $importResult['questions_found'] ?>
                </strong>
                <br>
                문제 발견
            </div>

            <div>
                <strong>
                    <?= $importResult['answers_found'] ?>
                </strong>
                <br>
                정답 발견
            </div>

            <div>
                <strong>
                    <?= $importResult['choices_found'] ?>
                </strong>
                <br>
                보기 추출
            </div>

            <div>
                <strong>
                    <?= $importResult['inserted'] ?>
                </strong>
                <br>
                신규 등록
            </div>

            <div>
                <strong>
                    <?= $importResult['images'] ?>
                </strong>
                <br>
                이미지
            </div>

            <div>
                <strong>
                    <?= $importResult['skipped'] ?>
                </strong>
                <br>
                중복 건너뜀
            </div>

        </div>

    <?php endif; ?>


    <form
        method="post"
        enctype="multipart/form-data"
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


        <div
            style="
                display: grid;
                gap: 20px;
            "
        >

            <label>

                자격증

                <select
                    name="certificate_id"
                    required
                >

                    <?php foreach ($certificates as $certificate): ?>

                        <option
                            value="<?= (int)$certificate['id'] ?>"
                            <?= (int)$certificate['id']
                                === $selectedCertificate
                                ? 'selected'
                                : ''
                            ?>
                        >

                            <?= htmlspecialchars(
                                $certificate['name'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </label>


            <label>

                출제연도

                <input
                    type="number"
                    name="source_year"
                    min="2000"
                    max="2100"
                    value="<?= $sourceYear ?>"
                    required
                >

            </label>


            <label>

                회차

                <input
                    type="number"
                    name="source_round"
                    min="1"
                    max="20"
                    value="<?= $sourceRound ?>"
                    required
                >

            </label>


            <label>

                난이도

                <select
                    name="difficulty"
                >

                    <option
                        value="easy"
                        <?= $difficulty === 'easy'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        쉬움
                    </option>

                    <option
                        value="normal"
                        <?= $difficulty === 'normal'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        보통
                    </option>

                    <option
                        value="hard"
                        <?= $difficulty === 'hard'
                            ? 'selected'
                            : ''
                        ?>
                    >
                        어려움
                    </option>

                </select>

            </label>


            <label>

                문제 PDF

                <input
                    type="file"
                    name="pdf_file"
                    accept="application/pdf,.pdf"
                    required
                >

            </label>


            <button
                type="submit"
            >
                PDF 분석 및 자동등록
            </button>

        </div>

    </form>

</div>

</body>

</html>
