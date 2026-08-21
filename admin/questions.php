<?php

session_start();

require_once "../db.php";


/* =========================================
   로그인 / 관리자 확인
========================================= */

if (!isset($_SESSION['user_id'])) {

    header("Location: ../login.php");
    exit;
}


if (
    !isset($_SESSION['role'])
    ||
    $_SESSION['role'] !== 'admin'
) {

    http_response_code(403);
    exit("관리자만 접근 가능합니다.");
}


/* =========================================
   CSRF
========================================= */

if (
    empty($_SESSION['admin_csrf_token'])
) {

    $_SESSION['admin_csrf_token'] =
        bin2hex(
            random_bytes(32)
        );
}


$adminCsrfToken =
    $_SESSION['admin_csrf_token'];


/* =========================================
   학과 목록
========================================= */

$departments = [];

$departmentResult =
    mysqli_query(
        $conn,
        "
        SELECT
            id,
            name,
            icon

        FROM departments

        ORDER BY id ASC
        "
    );


if (!$departmentResult) {

    exit(
        "학과 정보를 불러오지 못했습니다."
    );
}


while (
    $row =
        mysqli_fetch_assoc(
            $departmentResult
        )
) {

    $departments[] = $row;
}


/* =========================================
   자격증 목록 + 학과 연결
========================================= */

$certificateSql = "
    SELECT
        c.id,
        c.name,
        dc.department_id

    FROM department_certificates dc

    INNER JOIN certificates c
        ON c.id = dc.certificate_id

    ORDER BY
        dc.department_id ASC,
        c.id ASC
";


$certificateResult =
    mysqli_query(
        $conn,
        $certificateSql
    );


if (!$certificateResult) {

    exit(
        "자격증 정보를 불러오지 못했습니다."
    );
}


$certificates = [];

$departmentCertificates = [];


while (
    $row =
        mysqli_fetch_assoc(
            $certificateResult
        )
) {

    $certificateId =
        (int)$row['id'];

    $departmentId =
        (int)$row['department_id'];


    /*
     * 전체 자격증 목록에서는
     * 중복 제거
     */
    if (
        !isset(
            $certificates[
                $certificateId
            ]
        )
    ) {

        $certificates[
            $certificateId
        ] = [

            'id' =>
                $certificateId,

            'name' =>
                $row['name']
        ];
    }


    $departmentCertificates[
        $departmentId
    ][] = [

        'id' =>
            $certificateId,

        'name' =>
            $row['name']
    ];
}


/* =========================================
   필터값
========================================= */

$search =
    trim(
        $_GET['search']
        ?? ''
    );


$departmentFilter =
    isset($_GET['department_id'])
        ? (int)$_GET['department_id']
        : 0;


$certificateFilter =
    isset($_GET['certificate_id'])
        ? (int)$_GET['certificate_id']
        : 0;


$difficultyFilter =
    $_GET['difficulty']
    ?? '';


$allowedDifficulties = [

    '',
    'easy',
    'normal',
    'hard'

];


if (
    !in_array(
        $difficultyFilter,
        $allowedDifficulties,
        true
    )
) {

    $difficultyFilter = '';
}


/* =========================================
   관리자 통계
========================================= */

$statsSql = "
    SELECT
        COUNT(*) AS total_count,

        SUM(
            CASE
                WHEN department_id = 1
                THEN 1
                ELSE 0
            END
        ) AS department_1,

        SUM(
            CASE
                WHEN department_id = 2
                THEN 1
                ELSE 0
            END
        ) AS department_2,

        SUM(
            CASE
                WHEN department_id = 3
                THEN 1
                ELSE 0
            END
        ) AS department_3,

        SUM(
            CASE
                WHEN department_id = 4
                THEN 1
                ELSE 0
            END
        ) AS department_4

    FROM questions
";


$statsResult =
    mysqli_query(
        $conn,
        $statsSql
    );


if (!$statsResult) {

    exit(
        "문제 통계를 불러오지 못했습니다."
    );
}


$stats =
    mysqli_fetch_assoc(
        $statsResult
    );


$totalQuestionCount =
    (int)(
        $stats['total_count']
        ?? 0
    );


/* =========================================
   문제 목록
========================================= */

$sql = "
    SELECT
        q.id,
        q.department_id,
        q.certificate_id,
        q.question,
        q.choice1,
        q.choice2,
        q.choice3,
        q.choice4,
        q.answer,
        q.difficulty,
        q.explanation,

        c.name AS certificate_name,

        d.name AS department_name,
        d.icon AS department_icon

    FROM questions q

    INNER JOIN certificates c
        ON c.id = q.certificate_id

    INNER JOIN departments d
        ON d.id = q.department_id

    WHERE 1 = 1
";


$params = [];
$types = "";


/* 문제 검색 */

if ($search !== '') {

    $sql .= "
        AND (
            q.question LIKE ?
            OR q.choice1 LIKE ?
            OR q.choice2 LIKE ?
            OR q.choice3 LIKE ?
            OR q.choice4 LIKE ?
        )
    ";


    $searchValue =
        "%" . $search . "%";


    for (
        $i = 0;
        $i < 5;
        $i++
    ) {

        $params[] =
            $searchValue;

        $types .= "s";
    }
}


/* 학과 */

if ($departmentFilter > 0) {

    $sql .= "
        AND q.department_id = ?
    ";

    $params[] =
        $departmentFilter;

    $types .= "i";
}


/* 자격증 */

if ($certificateFilter > 0) {

    $sql .= "
        AND q.certificate_id = ?
    ";

    $params[] =
        $certificateFilter;

    $types .= "i";
}


/* 난이도 */

if ($difficultyFilter !== '') {

    $sql .= "
        AND q.difficulty = ?
    ";

    $params[] =
        $difficultyFilter;

    $types .= "s";
}


$sql .= "
    ORDER BY
        q.id DESC
";


$stmt =
    mysqli_prepare(
        $conn,
        $sql
    );


if (!$stmt) {

    exit(
        "문제 목록 준비 중 오류가 발생했습니다."
    );
}


if (!empty($params)) {

    mysqli_stmt_bind_param(
        $stmt,
        $types,
        ...$params
    );
}


if (
    !mysqli_stmt_execute(
        $stmt
    )
) {

    exit(
        "문제 목록을 불러오지 못했습니다."
    );
}


$result =
    mysqli_stmt_get_result(
        $stmt
    );


$resultCount =
    mysqli_num_rows(
        $result
    );


$difficultyNames = [

    'easy' =>
        '하',

    'normal' =>
        '중',

    'hard' =>
        '상'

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

    <title>
        문제 관리 | CertHub
    </title>


    <link
        rel="stylesheet"
        href="../css/style.css"
    >

    <link
        rel="stylesheet"
        href="../css/admin.css"
    >

</head>


<body class="admin-body">


<main class="admin-container">


    <!-- =====================================
         Header
    ====================================== -->

    <section class="admin-page-heading">


        <div>

            <span class="admin-eyebrow">
                QUESTION MANAGEMENT
            </span>

            <h1>
                📚 문제 관리
            </h1>

            <p>
                CertHub CBT에 사용되는 문제를
                추가하고 수정할 수 있습니다.
            </p>

        </div>


        <div class="admin-heading-actions">

            <a
                href="../home.php"
                class="admin-home-btn"
            >
                ← 홈
            </a>

            <a
                href="question_add.php"
                class="admin-add-question-btn"
            >
                ＋ 문제 추가
            </a>

        </div>


    </section>



    <!-- =====================================
         Alerts
    ====================================== -->

    <?php if (
        isset($_GET['added'])
    ): ?>

        <div class="admin-success-alert">
            ✓ 문제가 등록되었습니다.
        </div>

    <?php endif; ?>


    <?php if (
        isset($_GET['updated'])
    ): ?>

        <div class="admin-success-alert">
            ✓ 문제가 수정되었습니다.
        </div>

    <?php endif; ?>


    <?php if (
        isset($_GET['deleted'])
    ): ?>

        <div class="admin-success-alert">
            ✓ 문제가 삭제되었습니다.
        </div>

    <?php endif; ?>



    <!-- =====================================
         Statistics
    ====================================== -->

    <section class="admin-question-stats">


        <article class="admin-stat-card main">

            <span>
                전체 문제
            </span>

            <strong>
                <?= number_format(
                    $totalQuestionCount
                ) ?>
            </strong>

            <small>
                QUESTIONS
            </small>

        </article>


        <?php foreach (
            $departments
            as $department
        ): ?>


            <?php

            $departmentId =
                (int)$department['id'];

            $statKey =
                'department_'
                . $departmentId;

            $departmentCount =
                (int)(
                    $stats[
                        $statKey
                    ]
                    ?? 0
                );

            ?>


            <article class="admin-stat-card">


                <span>

                    <?= htmlspecialchars(
                        $department['icon'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                    <?= htmlspecialchars(
                        $department['name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </span>


                <strong>
                    <?= number_format(
                        $departmentCount
                    ) ?>
                </strong>


                <small>
                    문제
                </small>


            </article>


        <?php endforeach; ?>


    </section>



    <!-- =====================================
         Filter
    ====================================== -->

    <section class="admin-filter-section">


        <div class="admin-filter-heading">

            <div>

                <span>
                    FILTER & SEARCH
                </span>

                <strong>
                    문제 검색
                </strong>

            </div>


            <span class="admin-result-count">

                검색 결과
                <?= number_format(
                    $resultCount
                ) ?>개

            </span>

        </div>



        <form
            method="get"
            action="questions.php"
            class="admin-question-filter"
        >


            <div class="admin-search-field">

                <span>
                    🔍
                </span>


                <input
                    type="text"
                    name="search"
                    placeholder="문제 또는 선택지를 검색하세요."
                    value="<?= htmlspecialchars(
                        $search,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >

            </div>



            <select
                name="department_id"
                id="adminDepartmentFilter"
            >

                <option value="0">
                    전체 학과
                </option>


                <?php foreach (
                    $departments
                    as $department
                ): ?>

                    <option
                        value="<?= (int)$department['id'] ?>"
                        <?= $departmentFilter
                            ===
                            (int)$department['id']
                                ? 'selected'
                                : ''
                        ?>
                    >

                        <?= htmlspecialchars(
                            $department['name'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </option>

                <?php endforeach; ?>

            </select>



            <select
                name="certificate_id"
                id="adminCertificateFilter"
            >
            </select>



            <select
                name="difficulty"
            >

                <option value="">
                    전체 난이도
                </option>

                <option
                    value="easy"
                    <?= $difficultyFilter === 'easy'
                        ? 'selected'
                        : ''
                    ?>
                >
                    하
                </option>

                <option
                    value="normal"
                    <?= $difficultyFilter === 'normal'
                        ? 'selected'
                        : ''
                    ?>
                >
                    중
                </option>

                <option
                    value="hard"
                    <?= $difficultyFilter === 'hard'
                        ? 'selected'
                        : ''
                    ?>
                >
                    상
                </option>

            </select>



            <button
                type="submit"
                class="admin-filter-submit"
            >
                검색
            </button>


            <a
                href="questions.php"
                class="admin-filter-reset"
            >
                초기화
            </a>


        </form>


    </section>



    <!-- =====================================
         Table
    ====================================== -->

    <section class="admin-table-card">


        <div class="admin-table-header">

            <div>

                <span>
                    QUESTION LIST
                </span>

                <h2>
                    등록된 문제
                </h2>

            </div>


            <a
                href="question_add.php"
                class="admin-mini-add"
            >
                ＋ 새 문제
            </a>

        </div>



        <div class="admin-table-scroll">


            <table class="admin-question-table">


                <thead>

                    <tr>

                        <th>
                            ID
                        </th>

                        <th>
                            학과
                        </th>

                        <th>
                            자격증
                        </th>

                        <th>
                            난이도
                        </th>

                        <th>
                            문제
                        </th>

                        <th>
                            정답
                        </th>

                        <th>
                            관리
                        </th>

                    </tr>

                </thead>



                <tbody>


                <?php if (
                    $resultCount > 0
                ): ?>


                    <?php while (
                        $row =
                            mysqli_fetch_assoc(
                                $result
                            )
                    ): ?>


                        <tr>


                            <td class="admin-question-id">

                                #<?= (int)$row['id'] ?>

                            </td>



                            <td>

                                <span class="admin-department-badge">

                                    <?= htmlspecialchars(
                                        $row['department_icon'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                    <?= htmlspecialchars(
                                        $row['department_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </span>

                            </td>



                            <td>

                                <strong class="admin-certificate-name">

                                    <?= htmlspecialchars(
                                        $row['certificate_name'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>

                                </strong>

                            </td>



                            <td>

                                <span
                                    class="
                                        admin-difficulty
                                        <?= htmlspecialchars(
                                            $row['difficulty'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    "
                                >

                                    <?= $difficultyNames[
                                        $row['difficulty']
                                    ] ?? '미정' ?>

                                </span>

                            </td>



                            <td>

                                <div class="admin-question-preview">


                                    <strong>

                                        <?= nl2br(
                                            htmlspecialchars(
                                                $row['question'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            )
                                        ) ?>

                                    </strong>


                                    <div class="admin-choice-preview">

                                        <span>
                                            ①
                                            <?= htmlspecialchars(
                                                $row['choice1'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </span>

                                        <span>
                                            ②
                                            <?= htmlspecialchars(
                                                $row['choice2'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </span>

                                        <span>
                                            ③
                                            <?= htmlspecialchars(
                                                $row['choice3'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </span>

                                        <span>
                                            ④
                                            <?= htmlspecialchars(
                                                $row['choice4'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </span>

                                    </div>


                                </div>

                            </td>



                            <td>

                                <span class="admin-answer-badge">

                                    <?= (int)$row['answer'] ?>번

                                </span>

                            </td>



                            <td>

                                <div class="admin-row-actions">


                                    <a
                                        href="question_edit.php?id=<?= (int)$row['id'] ?>"
                                        class="admin-edit-btn"
                                    >
                                        수정
                                    </a>



                                    <form
                                        action="question_delete.php"
                                        method="post"
                                        class="admin-delete-form"
                                        onsubmit="return confirm('정말 이 문제를 삭제하시겠습니까?');"
                                    >


                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars(
                                                $adminCsrfToken,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>"
                                        >


                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$row['id'] ?>"
                                        >


                                        <button
                                            type="submit"
                                            class="admin-delete-btn"
                                        >
                                            삭제
                                        </button>


                                    </form>


                                </div>

                            </td>


                        </tr>


                    <?php endwhile; ?>


                <?php else: ?>


                    <tr>

                        <td
                            colspan="7"
                            class="admin-table-empty"
                        >

                            <div>
                                🔍
                            </div>

                            <strong>
                                조건에 맞는 문제가 없습니다.
                            </strong>

                            <span>
                                다른 검색어나 필터를 선택해보세요.
                            </span>

                            <a href="questions.php">
                                전체 문제 보기
                            </a>

                        </td>

                    </tr>


                <?php endif; ?>


                </tbody>


            </table>


        </div>


    </section>


</main>



<script>

/* =========================================
   학과별 자격증 Filter
========================================= */

const allCertificates =
    <?= json_encode(
        array_values(
            $certificates
        ),
        JSON_UNESCAPED_UNICODE
        |
        JSON_UNESCAPED_SLASHES
    ) ?>;


const departmentCertificates =
    <?= json_encode(
        $departmentCertificates,
        JSON_UNESCAPED_UNICODE
        |
        JSON_UNESCAPED_SLASHES
    ) ?>;


const departmentFilter =
    document.getElementById(
        "adminDepartmentFilter"
    );


const certificateFilter =
    document.getElementById(
        "adminCertificateFilter"
    );


const currentCertificateId =
    <?= $certificateFilter ?>;


/* 자격증 Select 생성 */

function updateCertificateFilter(
    selectedId = 0
) {

    certificateFilter.innerHTML =
        "";


    const allOption =
        document.createElement(
            "option"
        );


    allOption.value = 0;

    allOption.textContent =
        "전체 자격증";


    certificateFilter.appendChild(
        allOption
    );


    const departmentId =
        Number(
            departmentFilter.value
        );


    const list =
        departmentId > 0
            ? (
                departmentCertificates[
                    departmentId
                ]
                || []
            )
            : allCertificates;


    list.forEach(
        function (
            certificate
        ) {

            const option =
                document.createElement(
                    "option"
                );


            option.value =
                certificate.id;


            option.textContent =
                certificate.name;


            if (
                Number(
                    certificate.id
                )
                ===
                Number(
                    selectedId
                )
            ) {

                option.selected =
                    true;
            }


            certificateFilter.appendChild(
                option
            );

        }
    );

}


departmentFilter.addEventListener(
    "change",
    function () {

        updateCertificateFilter(0);

    }
);


updateCertificateFilter(
    currentCertificateId
);

</script>


</body>

</html>

<?php

mysqli_stmt_close(
    $stmt
);

?>