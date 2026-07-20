<?php

$conn = mysqli_connect(
    "localhost",
    "certhub",
    "1234",
    "certhub"
);

if (!$conn) {
    die("DB 연결 실패: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");