<?php

require_once "db.php";


/* =========================================
   기본값
========================================= */

$email = "";
$nickname = "";
$error = "";


/* =========================================
   회원가입 처리
========================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email =
        trim(
            $_POST["email"] ?? ""
        );

    $nickname =
        trim(
            $_POST["nickname"] ?? ""
        );

    $password =
        $_POST["password"] ?? "";


    /* =====================================
       입력값 검증
    ====================================== */

    if (
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        $error =
            "올바른 이메일 형식을 입력해주세요.";

    } elseif (
        mb_strlen(
            $nickname,
            "UTF-8"
        ) < 2
        ||
        mb_strlen(
            $nickname,
            "UTF-8"
        ) > 20
    ) {

        $error =
            "닉네임은 2자 이상 20자 이하로 입력해주세요.";

    } elseif (
        strlen(
            $password
        ) < 8
    ) {

        $error =
            "비밀번호는 8자 이상 입력해주세요.";

    } else {


        /* =================================
           이메일 / 닉네임 중복 확인
        ================================== */

        $checkSql = "
            SELECT
                email,
                nickname

            FROM users

            WHERE email = ?
            OR nickname = ?

            LIMIT 1
        ";


        $checkStmt =
            mysqli_prepare(
                $conn,
                $checkSql
            );


        if (!$checkStmt) {

            exit(
                "회원정보 확인 중 오류가 발생했습니다."
            );
        }


        mysqli_stmt_bind_param(
            $checkStmt,
            "ss",
            $email,
            $nickname
        );


        if (
            !mysqli_stmt_execute(
                $checkStmt
            )
        ) {

            mysqli_stmt_close(
                $checkStmt
            );

            exit(
                "회원정보 확인 중 오류가 발생했습니다."
            );
        }


        $checkResult =
            mysqli_stmt_get_result(
                $checkStmt
            );


        $existingUser =
            mysqli_fetch_assoc(
                $checkResult
            );


        mysqli_stmt_close(
            $checkStmt
        );


        if ($existingUser) {

            if (
                $existingUser["email"]
                ===
                $email
            ) {

                $error =
                    "이미 사용 중인 이메일입니다.";

            } elseif (
                $existingUser["nickname"]
                ===
                $nickname
            ) {

                $error =
                    "이미 사용 중인 닉네임입니다.";
            }

        } else {


            /* =================================
               비밀번호 암호화
            ================================== */

            $passwordHash =
                password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );


            if ($passwordHash === false) {

                exit(
                    "비밀번호 처리 중 오류가 발생했습니다."
                );
            }


            /* =================================
               회원가입
            ================================== */

            $sql = "
                INSERT INTO users
                (
                    email,
                    nickname,
                    password
                )

                VALUES
                (
                    ?,
                    ?,
                    ?
                )
            ";


            $stmt =
                mysqli_prepare(
                    $conn,
                    $sql
                );


            if (!$stmt) {

                exit(
                    "회원가입 준비 중 오류가 발생했습니다."
                );
            }


            mysqli_stmt_bind_param(
                $stmt,
                "sss",
                $email,
                $nickname,
                $passwordHash
            );


            if (
                mysqli_stmt_execute(
                    $stmt
                )
            ) {

                mysqli_stmt_close(
                    $stmt
                );


                echo "
                    <script>
                        alert('회원가입이 완료되었습니다!');
                        location.href='login.php';
                    </script>
                ";

                exit;

            } else {

                /*
                 * DB 오류 내용을 사용자에게
                 * 직접 노출하지 않음
                 */

                error_log(
                    "Register error: "
                    . mysqli_stmt_error(
                        $stmt
                    )
                );


                mysqli_stmt_close(
                    $stmt
                );


                $error =
                    "회원가입 중 오류가 발생했습니다. 다시 시도해주세요.";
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
    회원가입 | CertHub
</title>


<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;

    font-family:
        'Pretendard',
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

    padding: 42px;

    border: 1px solid #e7ebf2;
    border-radius: 20px;

    background: #ffffff;

    box-shadow:
        0 15px 35px
        rgba(0, 0, 0, 0.08);

}


.logo {

    text-align: center;

    color: #2563eb;

    font-size: 34px;
    font-weight: 700;

}


.subtitle {

    margin-top: 10px;
    margin-bottom: 32px;

    text-align: center;

    color: #777;

    font-size: 14px;
    line-height: 1.7;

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

    margin-bottom: 17px;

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


.input-hint {

    display: block;

    margin-top: 6px;

    color: #999;

    font-size: 12px;
    line-height: 1.5;

}


button {

    width: 100%;

    padding: 15px;

    margin-top: 4px;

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


.login {

    margin-top: 22px;

    color: #666;

    font-size: 14px;

    text-align: center;

}


.login a {

    margin-left: 4px;

    color: #2563eb;

    font-weight: 600;

    text-decoration: none;

}


.login a:hover {

    text-decoration: underline;

}


.footer {

    margin-top: 28px;

    color: #aaa;

    font-size: 12px;

    text-align: center;

}


@media (max-width: 480px) {

    .container {

        padding:
            34px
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



    <?php if (
        $error !== ""
    ): ?>

        <div class="error">

            <?= htmlspecialchars(
                $error,
                ENT_QUOTES,
                "UTF-8"
            ) ?>

        </div>

    <?php endif; ?>



    <form
        method="POST"
        autocomplete="off"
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

            <label for="nickname">
                닉네임
            </label>

            <input
                type="text"
                id="nickname"
                name="nickname"
                placeholder="닉네임 입력"
                value="<?= htmlspecialchars(
                    $nickname,
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>"
                minlength="2"
                maxlength="20"
                autocomplete="nickname"
                required
            >

            <span class="input-hint">
                2자 이상 20자 이하
            </span>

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
                minlength="8"
                autocomplete="new-password"
                required
            >

            <span class="input-hint">
                8자 이상 입력해주세요.
            </span>

        </div>



        <button type="submit">
            회원가입
        </button>


    </form>



    <div class="login">

        이미 계정이 있으신가요?

        <a href="login.php">
            로그인
        </a>

    </div>


    <div class="footer">

        © 2026 CertHub

    </div>


</div>


</body>

</html>