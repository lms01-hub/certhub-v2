<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $nickname = trim($_POST["nickname"]);
    $password = password_hash($_POST["password"], PASSWORD_DEFAULT);

    $sql = "INSERT INTO users(email, nickname, password) VALUES (?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sss", $email, $nickname, $password);

    if(mysqli_stmt_execute($stmt)){
        echo "<script>
            alert('회원가입이 완료되었습니다!');
            location.href='login.php';
        </script>";
        exit;
    }else{
        $error = "이미 존재하는 이메일입니다.";
    }
}
?>

<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>회원가입 | CertHub</title>

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:'Pretendard',sans-serif;
}

body{

background:#f5f7fb;
display:flex;
justify-content:center;
align-items:center;
height:100vh;

}

.container{

width:400px;
background:white;
padding:40px;
border-radius:15px;
box-shadow:0 10px 30px rgba(0,0,0,.1);

}

h1{

text-align:center;
margin-bottom:10px;

}

p{

text-align:center;
color:#666;
margin-bottom:30px;

}

input{

width:100%;
padding:13px;
margin-bottom:15px;
border:1px solid #ddd;
border-radius:8px;
font-size:15px;

}

button{

width:100%;
padding:13px;
background:#2563eb;
color:white;
border:none;
border-radius:8px;
font-size:16px;
cursor:pointer;
transition:.2s;

}

button:hover{

background:#1d4ed8;

}

.login{

text-align:center;
margin-top:20px;

}

a{

text-decoration:none;
color:#2563eb;

}

.error{

color:red;
text-align:center;
margin-bottom:15px;

}

</style>

</head>

<body>

<div class="container">

<h1>CertHub</h1>
<p>회원가입</p>

<?php
if(isset($error)){
    echo "<div class='error'>$error</div>";
}
?>

<form method="POST">

<input
type="email"
name="email"
placeholder="이메일"
required>

<input
type="text"
name="nickname"
placeholder="닉네임"
required>

<input
type="password"
name="password"
placeholder="비밀번호"
required>

<button type="submit">회원가입</button>

</form>

<div class="login">
이미 계정이 있으신가요?
<a href="login.php">로그인</a>
</div>

</div>

</body>
</html>