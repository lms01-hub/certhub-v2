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
   POST 요청만 허용
========================================= */

if (
    $_SERVER['REQUEST_METHOD']
    !==
    'POST'
) {

    header("Location: exam.php");
    exit;
}


/* =========================================
   CSRF 검사
========================================= */

$requestCsrfToken =
    $_POST['csrf_token']
    ?? '';


if (
    empty(
        $_SESSION[
            'exam_csrf_token'
        ]
    )
    ||
    !$requestCsrfToken
    ||
    !hash_equals(
        $_SESSION[
            'exam_csrf_token'
        ],
        $requestCsrfToken
    )
) {

    http_response_code(403);

    exit(
        "잘못된 시험 제출 요청입니다."
    );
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
    !isset($_SESSION['certificate_id'])
) {

    header("Location: exam.php");
    exit;
}


/* =========================================
   중복 제출 방지
========================================= */

if (
    isset(
        $_SESSION[
            'exam_submitting'
        ]
    )
    &&
    $_SESSION[
        'exam_submitting'
    ] === true
) {

    header(
        "Location: exam_result.php"
    );

    exit;
}


$_SESSION[
    'exam_submitting'
] = true;


/* =========================================
   시험 데이터
========================================= */

$userId =
    (int)$_SESSION[
        'user_id'
    ];


$certificateId =
    (int)$_SESSION[
        'certificate_id'
    ];


$examIds =
    array_map(
        'intval',
        $_SESSION[
            'exam_ids'
        ]
    );


$examAnswers =
    isset(
        $_SESSION[
            'exam_answers'
        ]
    )
    &&
    is_array(
        $_SESSION[
            'exam_answers'
        ]
    )
        ? $_SESSION[
            'exam_answers'
        ]
        : [];


$total =
    count(
        $examIds
    );


$correctCount = 0;

$wrongCount = 0;

$unansweredCount = 0;


/* =========================================
   합격 기준
========================================= */

$passScore = 60;


try {


    /* =====================================
       Transaction 시작
    ====================================== */

    mysqli_begin_transaction(
        $conn
    );


    /* =====================================
       문제별 채점
    ====================================== */

    foreach (
        $examIds
        as $questionId
    ) {


        /* =================================
           문제 정답 조회
        ================================== */

        $questionSql = "
            SELECT
                answer

            FROM questions

            WHERE id = ?
            AND certificate_id = ?

            LIMIT 1
        ";


        $questionStmt =
            mysqli_prepare(
                $conn,
                $questionSql
            );


        if (!$questionStmt) {

            throw new Exception(
                "문제 조회 준비 실패"
            );
        }


        mysqli_stmt_bind_param(
            $questionStmt,
            "ii",
            $questionId,
            $certificateId
        );


        if (
            !mysqli_stmt_execute(
                $questionStmt
            )
        ) {

            mysqli_stmt_close(
                $questionStmt
            );

            throw new Exception(
                "문제 조회 실패"
            );
        }


        $questionResult =
            mysqli_stmt_get_result(
                $questionStmt
            );


        $question =
            mysqli_fetch_assoc(
                $questionResult
            );


        mysqli_stmt_close(
            $questionStmt
        );


        if (!$question) {

            throw new Exception(
                "유효하지 않은 시험 문제"
            );
        }


        $correctAnswer =
            (int)$question[
                'answer'
            ];


        $userAnswer =
            isset(
                $examAnswers[
                    $questionId
                ]
            )
                ? (int)$examAnswers[
                    $questionId
                ]
                : 0;


        /* =================================
           답안 범위 검증
        ================================== */

        if (
            $userAnswer < 1
            ||
            $userAnswer > 4
        ) {

            $userAnswer = 0;
        }


        /* =================================
           기존 오답 삭제
        ================================== */

        $deleteSql = "
            DELETE FROM wrong_answers

            WHERE user_id = ?
            AND certificate_id = ?
            AND question_id = ?
        ";


        $deleteStmt =
            mysqli_prepare(
                $conn,
                $deleteSql
            );


        if (!$deleteStmt) {

            throw new Exception(
                "오답 정리 준비 실패"
            );
        }


        mysqli_stmt_bind_param(
            $deleteStmt,
            "iii",
            $userId,
            $certificateId,
            $questionId
        );


        if (
            !mysqli_stmt_execute(
                $deleteStmt
            )
        ) {

            mysqli_stmt_close(
                $deleteStmt
            );

            throw new Exception(
                "오답 정리 실패"
            );
        }


        mysqli_stmt_close(
            $deleteStmt
        );


        /* =================================
           정답
        ================================== */

        if (
            $userAnswer
            ===
            $correctAnswer
        ) {

            $correctCount++;

            continue;
        }


        /* =================================
           오답 / 미응답
        ================================== */

        if ($userAnswer === 0) {

            $unansweredCount++;

        } else {

            $wrongCount++;
        }


        /* =================================
           오답 저장
        ================================== */

        $wrongSql = "
            INSERT INTO wrong_answers
            (
                user_id,
                certificate_id,
                question_id,
                my_answer
            )

            VALUES
            (
                ?, ?, ?, ?
            )
        ";


        $wrongStmt =
            mysqli_prepare(
                $conn,
                $wrongSql
            );


        if (!$wrongStmt) {

            throw new Exception(
                "오답 저장 준비 실패"
            );
        }


        mysqli_stmt_bind_param(
            $wrongStmt,
            "iiii",
            $userId,
            $certificateId,
            $questionId,
            $userAnswer
        );


        if (
            !mysqli_stmt_execute(
                $wrongStmt
            )
        ) {

            mysqli_stmt_close(
                $wrongStmt
            );

            throw new Exception(
                "오답 저장 실패"
            );
        }


        mysqli_stmt_close(
            $wrongStmt
        );
    }


    /* =====================================
       점수
    ====================================== */

    $score =
        (int)round(
            (
                $correctCount
                /
                $total
            )
            *
            100
        );


    $isPassed =
        $score >= $passScore;


    /* =====================================
       시험 기록 저장
    ====================================== */

    $examSql = "
        INSERT INTO exams
        (
            user_id,
            certificate_id,
            total_questions,
            correct_count,
            score,
            finished_at
        )

        VALUES
        (
            ?, ?, ?, ?, ?, NOW()
        )
    ";


    $examStmt =
        mysqli_prepare(
            $conn,
            $examSql
        );


    if (!$examStmt) {

        throw new Exception(
            "시험 결과 저장 준비 실패"
        );
    }


    mysqli_stmt_bind_param(
        $examStmt,
        "iiiii",
        $userId,
        $certificateId,
        $total,
        $correctCount,
        $score
    );


    if (
        !mysqli_stmt_execute(
            $examStmt
        )
    ) {

        mysqli_stmt_close(
            $examStmt
        );

        throw new Exception(
            "시험 결과 저장 실패"
        );
    }


    $examId =
        mysqli_insert_id(
            $conn
        );


    mysqli_stmt_close(
        $examStmt
    );


    /* =====================================
       시험 모드
    ====================================== */

    $examMode =
        $_SESSION[
            'exam_mode'
        ]
        ?? 'normal';


    /* =====================================
       연속 학습
    ====================================== */

    if (
        $examMode
        !==
        'wrong_retry'
    ) {


        $streakSql = "
            SELECT
                streak,
                last_study_date

            FROM users

            WHERE id = ?

            LIMIT 1
        ";


        $streakStmt =
            mysqli_prepare(
                $conn,
                $streakSql
            );


        if (!$streakStmt) {

            throw new Exception(
                "연속 학습 조회 준비 실패"
            );
        }


        mysqli_stmt_bind_param(
            $streakStmt,
            "i",
            $userId
        );


        if (
            !mysqli_stmt_execute(
                $streakStmt
            )
        ) {

            mysqli_stmt_close(
                $streakStmt
            );

            throw new Exception(
                "연속 학습 조회 실패"
            );
        }


        $streakResult =
            mysqli_stmt_get_result(
                $streakStmt
            );


        $streakInfo =
            mysqli_fetch_assoc(
                $streakResult
            );


        mysqli_stmt_close(
            $streakStmt
        );


        if (!$streakInfo) {

            throw new Exception(
                "회원 연속 학습 정보 없음"
            );
        }


        $currentStreak =
            (int)$streakInfo[
                'streak'
            ];


        $lastStudyDate =
            $streakInfo[
                'last_study_date'
            ];


        $today =
            date(
                'Y-m-d'
            );


        $yesterday =
            date(
                'Y-m-d',
                strtotime(
                    '-1 day'
                )
            );


        /* =================================
           오늘 첫 학습
        ================================== */

        if (
            $lastStudyDate
            !==
            $today
        ) {


            if (
                $lastStudyDate
                ===
                $yesterday
            ) {

                $newStreak =
                    $currentStreak
                    + 1;

            } else {

                $newStreak = 1;
            }


            $updateStreakSql = "
                UPDATE users

                SET
                    streak = ?,
                    last_study_date = ?

                WHERE id = ?
            ";


            $updateStreakStmt =
                mysqli_prepare(
                    $conn,
                    $updateStreakSql
                );


            if (!$updateStreakStmt) {

                throw new Exception(
                    "연속 학습 저장 준비 실패"
                );
            }


            mysqli_stmt_bind_param(
                $updateStreakStmt,
                "isi",
                $newStreak,
                $today,
                $userId
            );


            if (
                !mysqli_stmt_execute(
                    $updateStreakStmt
                )
            ) {

                mysqli_stmt_close(
                    $updateStreakStmt
                );

                throw new Exception(
                    "연속 학습 저장 실패"
                );
            }


            mysqli_stmt_close(
                $updateStreakStmt
            );

        } else {

            $newStreak =
                $currentStreak;
        }

    } else {

        $newStreak = null;
    }


    /* =====================================
       포인트 / 레벨
    ====================================== */

    $pointsPerLevel =
        100;


    if (
        $examMode
        ===
        'wrong_retry'
    ) {

        $earnedPoint = 0;

    } else {

        $earnedPoint =
            $correctCount
            * 10;
    }


    /* =====================================
       사용자 포인트 조회
    ====================================== */

    $userSql = "
        SELECT
            point,
            level

        FROM users

        WHERE id = ?

        LIMIT 1
    ";


    $userStmt =
        mysqli_prepare(
            $conn,
            $userSql
        );


    if (!$userStmt) {

        throw new Exception(
            "회원 정보 조회 준비 실패"
        );
    }


    mysqli_stmt_bind_param(
        $userStmt,
        "i",
        $userId
    );


    if (
        !mysqli_stmt_execute(
            $userStmt
        )
    ) {

        mysqli_stmt_close(
            $userStmt
        );

        throw new Exception(
            "회원 정보 조회 실패"
        );
    }


    $userResult =
        mysqli_stmt_get_result(
            $userStmt
        );


    $userInfo =
        mysqli_fetch_assoc(
            $userResult
        );


    mysqli_stmt_close(
        $userStmt
    );


    if (!$userInfo) {

        throw new Exception(
            "회원 정보 없음"
        );
    }


    $previousPoint =
        (int)$userInfo[
            'point'
        ];


    $previousLevel =
        intdiv(
            $previousPoint,
            $pointsPerLevel
        )
        + 1;


    $currentPoint =
        $previousPoint
        +
        $earnedPoint;


    $currentLevel =
        intdiv(
            $currentPoint,
            $pointsPerLevel
        )
        + 1;


    $isLevelUp =
        $currentLevel
        >
        $previousLevel;


    /* =====================================
       포인트 / 레벨 저장
    ====================================== */

    $pointSql = "
        UPDATE users

        SET
            point = ?,
            level = ?

        WHERE id = ?
    ";


    $pointStmt =
        mysqli_prepare(
            $conn,
            $pointSql
        );


    if (!$pointStmt) {

        throw new Exception(
            "포인트 저장 준비 실패"
        );
    }


    mysqli_stmt_bind_param(
        $pointStmt,
        "iii",
        $currentPoint,
        $currentLevel,
        $userId
    );


    if (
        !mysqli_stmt_execute(
            $pointStmt
        )
    ) {

        mysqli_stmt_close(
            $pointStmt
        );

        throw new Exception(
            "포인트 저장 실패"
        );
    }


    mysqli_stmt_close(
        $pointStmt
    );


    /* =====================================
       Commit
    ====================================== */

    mysqli_commit(
        $conn
    );


    /* =====================================
       결과 페이지 Session
    ====================================== */

    $_SESSION[
        'result_exam_id'
    ] = $examId;


    $_SESSION[
        'result_score'
    ] = $score;


    $_SESSION[
        'result_correct'
    ] = $correctCount;


    $_SESSION[
        'result_wrong'
    ] = $wrongCount;


    $_SESSION[
        'result_unanswered'
    ] = $unansweredCount;


    $_SESSION[
        'result_total'
    ] = $total;


    $_SESSION[
        'result_pass_score'
    ] = $passScore;


    $_SESSION[
        'result_is_passed'
    ] = $isPassed;


    $_SESSION[
        'result_point'
    ] = $earnedPoint;


    $_SESSION[
        'result_current_point'
    ] = $currentPoint;


    $_SESSION[
        'result_previous_level'
    ] = $previousLevel;


    $_SESSION[
        'result_current_level'
    ] = $currentLevel;


    $_SESSION[
        'result_level_up'
    ] = $isLevelUp;


    $_SESSION[
        'result_certificate_id'
    ] = $certificateId;


    $_SESSION[
        'result_certificate_name'
    ] =
        $_SESSION[
            'certificate_name'
        ]
        ??
        '자격증 시험';


    $_SESSION[
        'result_time_over'
    ] =
        isset(
            $_SESSION[
                'exam_time_over'
            ]
        )
        &&
        $_SESSION[
            'exam_time_over'
        ] === true;


    /* =====================================
       홈 표시 Session
    ====================================== */

    $_SESSION[
        'point'
    ] = $currentPoint;


    $_SESSION[
        'level'
    ] = $currentLevel;


    /* =====================================
       시험 진행 Session 정리
    ====================================== */

    unset(
        $_SESSION[
            'exam_ids'
        ]
    );

    unset(
        $_SESSION[
            'exam_answers'
        ]
    );

    unset(
        $_SESSION[
            'exam_current'
        ]
    );

    unset(
        $_SESSION[
            'exam_start'
        ]
    );

    unset(
        $_SESSION[
            'exam_total'
        ]
    );

    unset(
        $_SESSION[
            'exam_time_over'
        ]
    );

    unset(
        $_SESSION[
            'exam_submitting'
        ]
    );

    unset(
        $_SESSION[
            'exam_mode'
        ]
    );

    unset(
        $_SESSION[
            'exam_csrf_token'
        ]
    );


    /* =====================================
       결과 이동
    ====================================== */

    header(
        "Location: exam_result.php"
    );

    exit;


} catch (Throwable $error) {


    /* =====================================
       Rollback
    ====================================== */

    mysqli_rollback(
        $conn
    );


    unset(
        $_SESSION[
            'exam_submitting'
        ]
    );


    /*
     * 실제 오류는 서버 로그에만 기록
     */

    error_log(
        "Exam submit error: "
        .
        $error->getMessage()
    );


    http_response_code(
        500
    );


    exit(
        "시험 제출 처리 중 오류가 발생했습니다."
        .
        "<br><br>"
        .
        "<a href='exam_play.php'>"
        .
        "시험 화면으로 돌아가기"
        .
        "</a>"
    );
}