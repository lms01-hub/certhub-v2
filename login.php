<?php

session_start();
include "db.php";

if($_SERVER["REQUEST_METHOD"]=="POST"){

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $sql = "SELECT * FROM users WHERE email=?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if(mysqli_num_rows($result)==1){

        $user = mysqli_fetch_assoc($result);

        if(password_verify($password, $user['password'])){

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nickname'] = $user['nickname'];
            $_SESSION['point'] = $user['point'];

            header("Location: home.php");
            exit;

        }else{

            echo "<script>alert('비밀번호가 틀렸습니다.');</script>";

        }

    }else{

        echo "<script>alert('존재하지 않는 이메일입니다.');</script>";

    }
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<title>로그인</title>
<link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="container">

<h1>로그인</h1>

<form method="post">

<p>

이메일<br>

<input type="email" name="email" required>

</p>

<p>

비밀번호<br>

<input type="password" name="password" required>

</p>

<button type="submit">

로그인

</button>

</form>

<p>

<a href="register.php">회원가입</a>

</p>

</div>

</body>
</html>