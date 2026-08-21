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
   POST만 허용
========================================= */

if (
    $_SERVER['REQUEST_METHOD']
    !==
    'POST'
) {

    header(
        "Location: wrong_note.php"
    );

    exit;
}


/* =========================================
   CSRF
========================================= */

$csrfToken =
    $_POST['csrf_token']
    ?? '';


if (
    empty($_SESSION['csrf_token'])
    ||
    !hash_equals(
        $_SESSION['csrf_token'],
        $csrfToken
    )
) {

    exit(
        "잘못된 요청입니다."
    );
}


/* =========================================
   값
========================================= */

$userId =
    (int)$_SESSION['user_id'];


$wrongAnswerId =
    isset(
        $_POST['wrong_answer_id']
    )
        ? (int)$_POST[
            'wrong_answer_id'
        ]
        : 0;


$certificateId =
    isset(
        $_POST['certificate_id']
    )
        ? (int)$_POST[
            'certificate_id'
        ]
        : 0;


$returnCertificateId =
    isset(
        $_POST['return_certificate_id']
    )
        ? (int)$_POST[
            'return_certificate_id'
        ]
        : 0;


if (
    $wrongAnswerId <= 0
    ||
    $certificateId <= 0
) {

    header(
        "Location: wrong_note.php"
    );

    exit;
}


/* =========================================
   본인 오답만 삭제
========================================= */

$sql = "
    DELETE FROM wrong_answers

    WHERE id = ?
    AND user_id = ?
    AND certificate_id = ?
";


$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


if (!$stmt) {

    exit(
        "오답 삭제 준비 중 오류가 발생했습니다."
    );
}


mysqli_stmt_bind_param(
    $stmt,
    "iii",
    $wrongAnswerId,
    $userId,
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
        "오답을 삭제하는 중 오류가 발생했습니다."
    );
}


mysqli_stmt_close(
    $stmt
);


/* =========================================
   기존 필터 유지
========================================= */

if (
    $returnCertificateId > 0
) {

    header(
        "Location: wrong_note.php?certificate_id="
        . $returnCertificateId
        . "&deleted=1"
    );

} else {

    header(
        "Location: wrong_note.php?deleted=1"
    );
}


exit;