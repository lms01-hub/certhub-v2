<?php

session_start();

include "../db.php";


// 로그인 확인
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}


// 관리자 권한 확인
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit("관리자만 접근 가능합니다.");
}


// 검색값
$search = trim($_GET['search'] ?? '');
$certificate_filter = $_GET['certificate_id'] ?? '';


// 자격증 목록 조회
$certificates = mysqli_query(
    $conn,
    "SELECT id, name FROM certificates ORDER BY id"
);

if (!$certificates) {
    exit("자격증 목록 조회 중 오류가 발생했습니다.");
}


// 문제 목록 SQL
$sql = "
    SELECT
        q.id,
        q.question,
        q.choice1,
        q.choice2,
        q.choice3,
        q.choice4,
        q.answer,
        q.difficulty,

        c.id AS certificate_id,
        c.name AS certificate_name,

        d.name AS department_name

    FROM questions q

    JOIN certificates c
        ON q.certificate_id = c.id

    JOIN departments d
        ON q.department_id = d.id

    WHERE 1=1
";

$params = [];
$types = "";


// 문제 검색
if ($search !== '') {
    $sql .= " AND q.question LIKE ?";

    $params[] = "%" . $search . "%";
    $types .= "s";
}


// 자격증 필터
if (
    $certificate_filter !== ''
    && filter_var($certificate_filter, FILTER_VALIDATE_INT) !== false
) {
    $sql .= " AND c.id = ?";

    $params[] = (int)$certificate_filter;
    $types .= "i";
}


// 최신 문제부터 정렬
$sql .= " ORDER BY q.id DESC";


// Prepared Statement
$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    exit("문제 목록 쿼리 준비 중 오류가 발생했습니다.");
}


// 검색 조건 연결
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}


// 실행
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    exit("문제 목록 조회 중 오류가 발생했습니다.");
}


// 난이도 한글 변환
$difficulty_names = [
    "easy" => "하",
    "normal" => "중",
    "hard" => "상"
];

?>

<!DOCTYPE html>
<html lang="ko">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>문제 관리 | CertHub</title>

    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css">

</head>

<body>

<div class="admin-container">

    <h1>
        📚 문제 관리
    </h1>


    <form method="get" class="filter-box">

        <input
            type="text"
            name="search"
            placeholder="문제 검색"
            value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
        >


        <select name="certificate_id">

            <option value="">
                전체 자격증
            </option>

            <?php while ($certificate = mysqli_fetch_assoc($certificates)): ?>

                <option
                    value="<?= (int)$certificate['id'] ?>"
                    <?= (string)$certificate_filter === (string)$certificate['id']
                        ? 'selected'
                        : '' ?>
                >
                    <?= htmlspecialchars(
                        $certificate['name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </option>

            <?php endwhile; ?>

        </select>


        <button type="submit">
            검색
        </button>

        <a href="questions.php" class="reset-btn">
            초기화
        </a>

    </form>


    <a href="question_add.php" class="add-btn">
        ➕ 문제 추가
    </a>


    <br><br>


    <table>

        <thead>

        <tr>

            <th>ID</th>

            <th>학과</th>

            <th>자격증</th>

            <th>난이도</th>

            <th>문제</th>

            <th>정답</th>

            <th>관리</th>

        </tr>

        </thead>


        <tbody>

        <?php if (mysqli_num_rows($result) > 0): ?>

            <?php while ($row = mysqli_fetch_assoc($result)): ?>

                <tr>

                    <td>
                        <?= (int)$row['id'] ?>
                    </td>


                    <td>
                        <?= htmlspecialchars(
                            $row['department_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </td>


                    <td>
                        <?= htmlspecialchars(
                            $row['certificate_name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </td>


                    <td>

                        <span
                            class="difficulty <?= htmlspecialchars(
                                $row['difficulty'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >
                            <?= $difficulty_names[$row['difficulty']] ?? '미정' ?>
                        </span>

                    </td>


                    <td>

                        <div class="question-content">

                            <strong>
                                <?= htmlspecialchars(
                                    $row['question'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </strong>

                            <br><br>

                            ① <?= htmlspecialchars(
                                $row['choice1'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                            <br>

                            ② <?= htmlspecialchars(
                                $row['choice2'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                            <br>

                            ③ <?= htmlspecialchars(
                                $row['choice3'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                            <br>

                            ④ <?= htmlspecialchars(
                                $row['choice4'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </div>

                    </td>


                    <td>

                        <strong>
                            <?= (int)$row['answer'] ?>번
                        </strong>

                    </td>


                    <td>

                        <a
                            href="question_edit.php?id=<?= (int)$row['id'] ?>"
                            class="edit-btn"
                        >
                            수정
                        </a>

                        <br><br>

                        <a
                            href="question_delete.php?id=<?= (int)$row['id'] ?>"
                            class="delete-btn"
                            onclick="return confirm('정말 이 문제를 삭제하시겠습니까?');"
                        >
                            삭제
                        </a>

                    </td>

                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>

                <td
                    colspan="7"
                    style="text-align:center; padding:40px;"
                >
                    검색 조건에 맞는 문제가 없습니다.
                </td>

            </tr>

        <?php endif; ?>

        </tbody>

    </table>

</div>

</body>

</html>