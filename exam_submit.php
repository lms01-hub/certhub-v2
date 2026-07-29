<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

include "db.php";


// 로그인 확인
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}


// 시험 세션 확인
if (
    !isset($_SESSION['exam_ids'])
    || !is_array($_SESSION['exam_ids'])
    || count($_SESSION['exam_ids']) === 0
    || !isset($_SESSION['certificate_id'])
) {
    header("Location: exam.php");
    exit;
}


// 중복 제출 방지
if (
    isset($_SESSION['exam_submitting'])
    && $_SESSION['exam_submitting'] === true
) {
    header("Location: exam_result.php");
    exit;
}

$_SESSION['exam_submitting'] = true;


$user_id = (int)$_SESSION['user_id'];
$certificate_id = (int)$_SESSION['certificate_id'];

$exam_ids = array_map(
    'intval',
    $_SESSION['exam_ids']
);

$exam_answers =
    isset($_SESSION['exam_answers'])
    && is_array($_SESSION['exam_answers'])
        ? $_SESSION['exam_answers']
        : [];


$total = count($exam_ids);

$correct_count = 0;
$wrong_count = 0;
$unanswered_count = 0;


// 현재는 60점 이상 합격
$pass_score = 60;


try {

    mysqli_begin_transaction($conn);


    foreach ($exam_ids as $question_id) {

        /*
         * 문제 정답 조회
         * 선택한 자격증에 속한 문제인지 함께 검사
         */
        $question_sql = "
            SELECT answer
            FROM questions
            WHERE id = ?
            AND certificate_id = ?
            LIMIT 1
        ";

        $question_stmt = mysqli_prepare(
            $conn,
            $question_sql
        );

        if (!$question_stmt) {
            throw new Exception(
                "문제 조회 준비 중 오류가 발생했습니다."
            );
        }

        mysqli_stmt_bind_param(
            $question_stmt,
            "ii",
            $question_id,
            $certificate_id
        );

        if (!mysqli_stmt_execute($question_stmt)) {
            throw new Exception(
                "문제 정답 조회 중 오류가 발생했습니다."
            );
        }

        $question_result =
            mysqli_stmt_get_result($question_stmt);

        $question =
            mysqli_fetch_assoc($question_result);

        mysqli_stmt_close($question_stmt);


        // 시험 도중 삭제되었거나 잘못된 문제
        if (!$question) {
            throw new Exception(
                "유효하지 않은 시험 문제가 포함되어 있습니다."
            );
        }


        $correct_answer = (int)$question['answer'];

        $user_answer =
            isset($exam_answers[$question_id])
                ? (int)$exam_answers[$question_id]
                : 0;


        // 답안 범위 검증
        if (
            $user_answer < 1
            || $user_answer > 4
        ) {
            $user_answer = 0;
        }


        /*
         * 기존 오답 기록 삭제
         *
         * 이번 시험 결과를 기준으로 다시 저장하기 위해
         * 먼저 해당 문제 기록을 정리한다.
         */
        $delete_sql = "
            DELETE FROM wrong_answers
            WHERE user_id = ?
            AND certificate_id = ?
            AND question_id = ?
        ";

        $delete_stmt = mysqli_prepare(
            $conn,
            $delete_sql
        );

        if (!$delete_stmt) {
            throw new Exception(
                "오답 기록 정리 중 오류가 발생했습니다."
            );
        }

        mysqli_stmt_bind_param(
            $delete_stmt,
            "iii",
            $user_id,
            $certificate_id,
            $question_id
        );

        if (!mysqli_stmt_execute($delete_stmt)) {
            throw new Exception(
                "기존 오답 기록 삭제 중 오류가 발생했습니다."
            );
        }

        mysqli_stmt_close($delete_stmt);


        // 정답
        if ($user_answer === $correct_answer) {

            $correct_count++;

            // 기존 오답은 위에서 삭제되었으므로 다시 저장하지 않음
            continue;
        }


        // 오답 또는 미응답
        if ($user_answer === 0) {
            $unanswered_count++;
        } else {
            $wrong_count++;
        }


        /*
         * 틀린 문제와 미응답 문제를 오답노트에 저장
         *
         * 미응답은 my_answer = 0으로 저장
         */
        $wrong_sql = "
            INSERT INTO wrong_answers
            (
                user_id,
                certificate_id,
                question_id,
                my_answer
            )
            VALUES (?, ?, ?, ?)
        ";

        $wrong_stmt = mysqli_prepare(
            $conn,
            $wrong_sql
        );

        if (!$wrong_stmt) {
            throw new Exception(
                "오답 저장 준비 중 오류가 발생했습니다."
            );
        }

        mysqli_stmt_bind_param(
            $wrong_stmt,
            "iiii",
            $user_id,
            $certificate_id,
            $question_id,
            $user_answer
        );

        if (!mysqli_stmt_execute($wrong_stmt)) {
            throw new Exception(
                "오답 저장 중 오류가 발생했습니다."
            );
        }

        mysqli_stmt_close($wrong_stmt);
    }


    // 점수 계산
    $score = (int)round(
        ($correct_count / $total) * 100
    );

    $is_passed = $score >= $pass_score;


    /*
     * 시험 기록 저장
     *
     * 현재 exams 테이블 구조에 맞춰 기존 컬럼만 사용
     */
    $exam_sql = "
        INSERT INTO exams
        (
            user_id,
            certificate_id,
            total_questions,
            correct_count,
            score,
            finished_at
        )
        VALUES (?, ?, ?, ?, ?, NOW())
    ";

    $exam_stmt = mysqli_prepare(
        $conn,
        $exam_sql
    );

    if (!$exam_stmt) {
        throw new Exception(
            "시험 결과 저장 준비 중 오류가 발생했습니다."
        );
    }

    mysqli_stmt_bind_param(
        $exam_stmt,
        "iiiii",
        $user_id,
        $certificate_id,
        $total,
        $correct_count,
        $score
    );

    if (!mysqli_stmt_execute($exam_stmt)) {
        throw new Exception(
            "시험 결과 저장 중 오류가 발생했습니다."
        );
    }

    $exam_id = mysqli_insert_id($conn);

    mysqli_stmt_close($exam_stmt);


    /*
     * 포인트 지급
     * 정답 한 문제당 10포인트
     */
    $exam_mode = $_SESSION['exam_mode'] ?? 'normal';

if ($exam_mode === 'wrong_retry') {
    $earned_point = 0;
} else {
    $earned_point = $correct_count * 10;
}

    $point_sql = "
        UPDATE users
        SET point = point + ?
        WHERE id = ?
    ";

    $point_stmt = mysqli_prepare(
        $conn,
        $point_sql
    );

    if (!$point_stmt) {
        throw new Exception(
            "포인트 지급 준비 중 오류가 발생했습니다."
        );
    }

    mysqli_stmt_bind_param(
        $point_stmt,
        "ii",
        $earned_point,
        $user_id
    );

    if (!mysqli_stmt_execute($point_stmt)) {
        throw new Exception(
            "포인트 지급 중 오류가 발생했습니다."
        );
    }

    mysqli_stmt_close($point_stmt);


    // 현재 보유 포인트 조회
    $user_sql = "
        SELECT point
        FROM users
        WHERE id = ?
        LIMIT 1
    ";

    $user_stmt = mysqli_prepare(
        $conn,
        $user_sql
    );

    if (!$user_stmt) {
        throw new Exception(
            "회원 정보 조회 준비 중 오류가 발생했습니다."
        );
    }

    mysqli_stmt_bind_param(
        $user_stmt,
        "i",
        $user_id
    );

    if (!mysqli_stmt_execute($user_stmt)) {
        throw new Exception(
            "회원 포인트 조회 중 오류가 발생했습니다."
        );
    }

    $user_result =
        mysqli_stmt_get_result($user_stmt);

    $user_info =
        mysqli_fetch_assoc($user_result);

    mysqli_stmt_close($user_stmt);


    if (!$user_info) {
        throw new Exception(
            "회원 정보를 찾을 수 없습니다."
        );
    }

    $current_point =
        (int)$user_info['point'];


    // 모든 DB 처리가 정상 완료되었을 때 반영
    mysqli_commit($conn);


    /*
     * 결과 페이지용 세션
     */
    $_SESSION['result_exam_id'] = $exam_id;

    $_SESSION['result_score'] = $score;
    $_SESSION['result_correct'] = $correct_count;
    $_SESSION['result_wrong'] = $wrong_count;
    $_SESSION['result_unanswered'] = $unanswered_count;
    $_SESSION['result_total'] = $total;

    $_SESSION['result_pass_score'] = $pass_score;
    $_SESSION['result_is_passed'] = $is_passed;

    $_SESSION['result_point'] = $earned_point;
    $_SESSION['result_current_point'] = $current_point;

    $_SESSION['result_certificate_id'] =
        $certificate_id;

    $_SESSION['result_certificate_name'] =
        $_SESSION['certificate_name'] ?? '자격증 시험';

    $_SESSION['result_time_over'] =
        isset($_SESSION['exam_time_over'])
        && $_SESSION['exam_time_over'] === true;


    // 홈 화면 포인트 표시 갱신
    $_SESSION['point'] = $current_point;


    /*
     * 시험 진행 세션 정리
     */
    unset($_SESSION['exam_ids']);
    unset($_SESSION['exam_answers']);
    unset($_SESSION['exam_current']);
    unset($_SESSION['exam_start']);
    unset($_SESSION['exam_total']);
    unset($_SESSION['exam_time_over']);
    unset($_SESSION['exam_submitting']);
    unset($_SESSION['exam_mode']);
    /*
     * 기존 certificate_id는 다른 코드에서 사용할 수 있으므로
     * 유지하되 결과 전용 값도 별도로 저장함
     */


    header("Location: exam_result.php");
    exit;


} catch (Throwable $error) {

    mysqli_rollback($conn);

    unset($_SESSION['exam_submitting']);

    http_response_code(500);

    exit(
        "시험 제출 처리 중 오류가 발생했습니다."
        . "<br><br>"
        . htmlspecialchars(
            $error->getMessage(),
            ENT_QUOTES,
            'UTF-8'
        )
        . "<br><br>"
        . "<a href='exam_play.php'>시험 화면으로 돌아가기</a>"
    );
}