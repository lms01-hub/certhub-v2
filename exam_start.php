<?php

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

session_start();

include "db.php";


// 로그인 확인
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}


// POST 요청 확인
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: exam.php");
    exit;
}


// 자격증 ID 확인
if (
    !isset($_POST['certificate_id'])
    || !filter_var($_POST['certificate_id'], FILTER_VALIDATE_INT)
) {
    header("Location: exam.php");
    exit;
}


$certificate_id = (int)$_POST['certificate_id'];


// 자격증 존재 여부 확인
$certificate_sql = "
    SELECT id, name
    FROM certificates
    WHERE id = ?
";

$certificate_stmt = mysqli_prepare($conn, $certificate_sql);

mysqli_stmt_bind_param(
    $certificate_stmt,
    "i",
    $certificate_id
);

mysqli_stmt_execute($certificate_stmt);

$certificate_result = mysqli_stmt_get_result($certificate_stmt);

$certificate = mysqli_fetch_assoc($certificate_result);


if (!$certificate) {
    die("존재하지 않는 자격증입니다.");
}


// 기존 시험 세션 초기화
unset($_SESSION['exam_questions']);
unset($_SESSION['exam_index']);
unset($_SESSION['exam_ids']);
unset($_SESSION['exam_current']);
unset($_SESSION['exam_answers']);
unset($_SESSION['exam_start']);
unset($_SESSION['exam_end']);
unset($_SESSION['exam_result']);
unset($_SESSION['exam_mode']);
unset($_SESSION['exam_source_year']);
unset($_SESSION['exam_source_round']);
unset($_SESSION['exam_time_limit']);

// 선택한 자격증의 문제를 무작위로 조회
/* =========================================
   시험 모드
========================================= */

$exam_mode =
    $_POST['exam_mode']
    ?? 'normal';


if (
    !in_array(
        $exam_mode,
        ['normal', 'past'],
        true
    )
) {
    $exam_mode = 'normal';
}


$source_year = null;
$source_round = null;


/* =========================================
   문제 조회
========================================= */

if ($exam_mode === 'past') {

    $source_year =
        filter_input(
            INPUT_POST,
            'source_year',
            FILTER_VALIDATE_INT
        );

    $source_round =
        filter_input(
            INPUT_POST,
            'source_round',
            FILTER_VALIDATE_INT
        );


    if (
        !$source_year
        ||
        !$source_round
    ) {
        die("기출시험 연도/회차 정보가 올바르지 않습니다.");
    }


    /*
     * 기출 CBT
     * - 해당 회차 전체 문제
     * - 문제번호 순서대로
     */
    $question_sql = "
        SELECT id, source_number
        FROM questions
        WHERE certificate_id = ?
        AND source_type = 'pdf'
        AND source_year = ?
        AND source_round = ?
        ORDER BY source_number ASC
    ";


    $question_stmt =
        mysqli_prepare(
            $conn,
            $question_sql
        );


    mysqli_stmt_bind_param(
        $question_stmt,
        "iii",
        $certificate_id,
        $source_year,
        $source_round
    );


} else {

    /*
     * 일반 CBT
     * - 기존 방식 유지
     * - 랜덤 20문제
     */
    $question_sql = "
        SELECT id
        FROM questions
        WHERE certificate_id = ?
        ORDER BY RAND()
        LIMIT 20
    ";


    $question_stmt =
        mysqli_prepare(
            $conn,
            $question_sql
        );


    mysqli_stmt_bind_param(
        $question_stmt,
        "i",
        $certificate_id
    );
}

mysqli_stmt_execute($question_stmt);

$question_result = mysqli_stmt_get_result($question_stmt);


$exam_ids = [];
$source_numbers = [];


while ($row = mysqli_fetch_assoc($question_result)) {
    $exam_ids[] = (int)$row['id'];

    if ($exam_mode === 'past') {
        $source_numbers[] = (int)$row['source_number'];
    }
}


if (
    $exam_mode === 'past'
    && (
        count($exam_ids) !== 60
        || $source_numbers !== range(1, 60)
    )
) {
    die("완전한 60문제 기출 데이터가 아닙니다.");
}


// 등록된 문제 확인
if (count($exam_ids) === 0) {
    die("
        등록된 문제가 없습니다.
        <br><br>
        <a href='exam.php'>시험 목록으로 돌아가기</a>
    ");
}


// 시험 세션 생성
$_SESSION['exam_ids'] = $exam_ids;
$_SESSION['exam_current'] = 0;
$_SESSION['exam_answers'] = [];

$_SESSION['certificate_id'] = $certificate_id;
$_SESSION['certificate_name'] = $certificate['name'];

$_SESSION['exam_total'] = count($exam_ids);
$_SESSION['exam_start'] = time();
$_SESSION['exam_mode'] =
    $exam_mode;


$_SESSION['exam_source_year'] =
    $source_year;


$_SESSION['exam_source_round'] =
    $source_round;


/*
 * 일반 CBT: 30분
 * 기출 CBT: 60분
 */
$_SESSION['exam_time_limit'] =
    $exam_mode === 'past'
        ? 60 * 60
        : 30 * 60;

// 시험 문제 페이지로 이동
header("Location: exam_play.php");
exit;
