<?php

$dbHost = getenv('DB_HOST') ?: 'localhost';
$dbName = getenv('DB_NAME') ?: 'certhub';
$dbUser = getenv('DB_USER');
$dbPass = getenv('DB_PASS');

if ($dbUser === false || $dbUser === '' || $dbPass === false) {
    error_log('Database environment variables are not configured.');
    http_response_code(500);
    exit('데이터베이스 설정이 완료되지 않았습니다.');
}

$conn = mysqli_connect(
    $dbHost,
    $dbUser,
    $dbPass,
    $dbName
);

if (!$conn) {
    error_log(
        'Database connection failed: '
        . mysqli_connect_error()
    );

    http_response_code(500);
    exit('데이터베이스 연결에 실패했습니다.');
}

mysqli_set_charset($conn, 'utf8mb4');
