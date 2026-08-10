<?php
session_start();
include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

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
            $_SESSION['role'] = $user['role'];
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
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>CertHub 로그인</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Pretendard:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:'Pretendard',sans-serif;
}

body{

height:100vh;

display:flex;
justify-content:center;
align-items:center;

background:linear-gradient(135deg,#eef4ff,#f9fbff);

}

.container{

width:400px;

background:white;

padding:45px;

border-radius:20px;

box-shadow:0 15px 35px rgba(0,0,0,.08);

}

.logo{

font-size:34px;

font-weight:700;

color:#2563eb;

text-align:center;

}

.subtitle{

margin-top:10px;

text-align:center;

color:#777;

margin-bottom:35px;

}

.input-box{

margin-bottom:18px;

}

.input-box label{

display:block;

margin-bottom:8px;

font-weight:600;

color:#333;

}

.input-box input{

width:100%;

padding:14px;

border:1px solid #ddd;

border-radius:12px;

font-size:15px;

transition:.2s;

}

.input-box input:focus{

outline:none;

border-color:#2563eb;

box-shadow:0 0 0 4px rgba(37,99,235,.15);

}

button{

width:100%;

padding:15px;

border:none;

border-radius:12px;

background:#2563eb;

color:white;

font-size:16px;

font-weight:600;

cursor:pointer;

transition:.2s;

}

button:hover{

background:#1d4ed8;

transform:translateY(-2px);

}

.register{

margin-top:22px;

text-align:center;

}

.register a{

color:#2563eb;

text-decoration:none;

font-weight:600;

}

.footer{

margin-top:30px;

text-align:center;

font-size:13px;

color:#999;

}

</style>

</head>

<body>

<div class="container">

<div class="logo">
📚 CertHub
</div>

<div class="subtitle">
인천전자마이스터고 학생들을 위한<br>
자격증 학습 플랫폼
</div>

<form method="post">

<div class="input-box">

<label>이메일</label>

<input
type="email"
name="email"
placeholder="example@email.com"
required>

</div>

<div class="input-box">

<label>비밀번호</label>

<input
type="password"
name="password"
placeholder="비밀번호 입력"
required>

</div>

<button type="submit">
로그인
</button>

</form>

<div class="register">

계정이 없으신가요?

<a href="register.php">

회원가입

</a>

</div>

<div class="footer">

© 2026 CertHub

</div>

</div>

</body>
</html>