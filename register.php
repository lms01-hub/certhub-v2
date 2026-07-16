<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $nickname = trim($_POST["nickname"]);
    $password = password_hash($_POST["password"], PASSWORD_DEFAULT);

    $sql = "INSERT INTO users(email, nickname, password)
            VALUES(?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "sss",
        $email,
        $nickname,
        $password
    );

    if(mysqli_stmt_execute($stmt)){
        echo "<script>
            alert('회원가입 완료!');
            location.href='login.php';
        </script>";
    }else{
        echo mysqli_error($conn);
    }
}
?>