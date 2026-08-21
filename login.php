<?php

session_start();

require_once "db.php";


/* =========================================
   이미 로그인한 경우
========================================= */

if (isset($_SESSION["user_id"])) {

    header("Location: home.php");
    exit;
}


/* =========================================
   기본값
========================================= */

$email = "";
$error = "";


/* =========================================
   CSRF Token
========================================= */

if (empty($_SESSION["login_csrf_token"])) {

    $_SESSION["login_csrf_token"] =
        bin2hex(
            random_bytes(32)
        );
}

$csrfToken =
    $_SESSION["login_csrf_token"];


/* =========================================
   로그인 처리
========================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {


    /* =====================================
       CSRF 검사
    ====================================== */

    $requestCsrfToken =
        $_POST["csrf_token"] ?? "";


    if (
        !$requestCsrfToken
        ||
        !hash_equals(
            $_SESSION["login_csrf_token"],
            $requestCsrfToken
        )
    ) {

        $error =
            "잘못된 요청입니다. 페이지를 새로고침한 뒤 다시 시도해주세요.";

    } else {


        /* =================================
           입력값
        ================================== */

        $email =
            trim(
                $_POST["email"] ?? ""
            );

        $password =
            $_POST["password"] ?? "";


        /* =================================
           기본 검증
        ================================== */

        if (
            !filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            )
        ) {

            $error =
                "올바른 이메일을 입력해주세요.";

        } elseif ($password === "") {

            $error =
                "비밀번호를 입력해주세요.";

        } else {


            /* =================================
               사용자 조회
            ================================== */

            $sql = "
                SELECT
                    id,
                    email,
                    nickname,
                    password,
                    role,
                    point

                FROM users

                WHERE email = ?

                LIMIT 1
            ";


            $stmt =
                mysqli_prepare(
                    $conn,
                    $sql
                );


            if (!$stmt) {

                exit(
                    "로그인 처리 중 오류가 발생했습니다."
                );
            }


            mysqli_stmt_bind_param(
                $stmt,
                "s",
                $email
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
                    "로그인 처리 중 오류가 발생했습니다."
                );
            }


            $result =
                mysqli_stmt_get_result(
                    $stmt
                );


            $user =
                mysqli_fetch_assoc(
                    $result
                );


            mysqli_stmt_close(
                $stmt
            );


            /* =================================
               로그인 성공
            ================================== */

            if (
                $user
                &&
                password_verify(
                    $password,
                    $user["password"]
                )
            ) {


                /*
                 * 세션 고정 공격 방지
                 */
                session_regenerate_id(true);


                $_SESSION["user_id"] =
                    (int)$user["id"];

                $_SESSION["nickname"] =
                    $user["nickname"];

                $_SESSION["role"] =
                    $user["role"];

                $_SESSION["point"] =
                    (int)$user["point"];


                /*
                 * 로그인용 CSRF 토큰 제거
                 */
                unset(
                    $_SESSION[
                        "login_csrf_token"
                    ]
                );


                header(
                    "Location: home.php"
                );

                exit;

            } else {


                /*
                 * 이메일 존재 여부와
                 * 비밀번호 오류를 구분하지 않음
                 */

                $error =
                    "이메일 또는 비밀번호가 올바르지 않습니다.";
            }
        }
    }
}

?>

<!DOCTYPE html>

<html lang="ko">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
    CertHub 로그인
</title>


<style>

* {
    margin: 0;
    padding: 0;

    box-sizing: border-box;

    font-family:
        "Pretendard",
        "Noto Sans KR",
        Arial,
        sans-serif;
}


body {

    min-height: 100vh;

    display: flex;
    justify-content: center;
    align-items: center;

    padding: 30px 18px;

    background:
        linear-gradient(
            135deg,
            #eef4ff,
            #f9fbff
        );

}


.container {

    width: 100%;
    max-width: 420px;

    padding: 45px;

    border: 1px solid #e7ebf2;
    border-radius: 20px;

    background: #ffffff;

    box-shadow:
        0 15px 35px
        rgba(0, 0, 0, 0.08);

}


.logo {

    color: #2563eb;

    font-size: 34px;
    font-weight: 700;

    text-align: center;

}


.subtitle {

    margin-top: 10px;
    margin-bottom: 32px;

    color: #777;

    font-size: 14px;
    line-height: 1.7;

    text-align: center;

}


.error {

    margin-bottom: 18px;

    padding: 12px 14px;

    border: 1px solid #fecaca;
    border-radius: 10px;

    color: #b91c1c;
    background: #fef2f2;

    font-size: 13px;
    font-weight: 600;

    text-align: center;

}


.input-box {

    margin-bottom: 18px;

}


.input-box label {

    display: block;

    margin-bottom: 8px;

    color: #333;

    font-size: 14px;
    font-weight: 600;

}


.input-box input {

    width: 100%;

    padding: 14px;

    border: 1px solid #ddd;
    border-radius: 12px;

    outline: none;

    color: #222;
    background: #ffffff;

    font-size: 15px;

    transition: 0.2s;

}


.input-box input:focus {

    border-color: #2563eb;

    box-shadow:
        0 0 0 4px
        rgba(37, 99, 235, 0.12);

}


button {

    width: 100%;

    padding: 15px;

    border: none;
    border-radius: 12px;

    color: #ffffff;
    background: #2563eb;

    font-size: 16px;
    font-weight: 600;

    cursor: pointer;

    transition: 0.2s;

}


button:hover {

    background: #1d4ed8;

    transform: translateY(-1px);

}


.register {

    margin-top: 22px;

    color: #666;

    font-size: 14px;

    text-align: center;

}


.register a {

    margin-left: 4px;

    color: #2563eb;

    font-weight: 600;

    text-decoration: none;

}


.register a:hover {

    text-decoration: underline;

}


.footer {

    margin-top: 30px;

    color: #999;

    font-size: 13px;

    text-align: center;

}


@media (max-width: 480px) {

    .container {

        padding:
            35px
            24px;
    }


    .logo {

        font-size: 30px;
    }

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



    <?php if ($error !== ""): ?>

        <div class="error">

            <?= htmlspecialchars(
                $error,
                ENT_QUOTES,
                "UTF-8"
            ) ?>

        </div>

    <?php endif; ?>



    <form
        method="post"
        action="login.php"
    >


        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(
                $csrfToken,
                ENT_QUOTES,
                "UTF-8"
            ) ?>"
        >



        <div class="input-box">

            <label for="email">
                이메일
            </label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="example@email.com"
                value="<?= htmlspecialchars(
                    $email,
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>"
                maxlength="100"
                autocomplete="email"
                required
            >

        </div>



        <div class="input-box">

            <label for="password">
                비밀번호
            </label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="비밀번호 입력"
                autocomplete="current-password"
                required
            >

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