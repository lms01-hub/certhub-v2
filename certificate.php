<?php

session_start();

require_once "db.php";


/* =========================================
   로그인 확인
========================================= */

if (!isset($_SESSION["user_id"])) {

    header("Location: login.php");
    exit;
}


/* =========================================
   학과 목록
========================================= */

$departmentSql = "
    SELECT
        id,
        name,
        icon
    FROM departments
    ORDER BY id ASC
";

$departmentResult =
    mysqli_query(
        $conn,
        $departmentSql
    );

$departments = [];

if ($departmentResult) {

    while (
        $department =
            mysqli_fetch_assoc(
                $departmentResult
            )
    ) {

        $departments[] =
            $department;
    }
}


/* =========================================
   필터
========================================= */

$selectedDepartmentId =
    isset($_GET["department_id"])
        ? (int)$_GET["department_id"]
        : 0;

$searchKeyword =
    isset($_GET["search"])
        ? trim($_GET["search"])
        : "";


/* =========================================
   전체 자격증 조회

   하나의 자격증은 카드 하나만 출력
   추천 학과는 GROUP_CONCAT 사용
========================================= */

$sql = "
    SELECT
        c.id,
        c.name,
        c.description,
        c.difficulty,

        GROUP_CONCAT(
            DISTINCT d.id
            ORDER BY d.id
            SEPARATOR ','
        ) AS department_ids,

        GROUP_CONCAT(
            DISTINCT d.name
            ORDER BY d.id
            SEPARATOR '||'
        ) AS department_names,

        GROUP_CONCAT(
            DISTINCT d.icon
            ORDER BY d.id
            SEPARATOR '||'
        ) AS department_icons

    FROM certificates c

    LEFT JOIN department_certificates dc
        ON dc.certificate_id = c.id

    LEFT JOIN departments d
        ON d.id = dc.department_id

    WHERE 1 = 1
";


$params = [];
$types = "";


/* 학과 필터 */

if ($selectedDepartmentId > 0) {

    $sql .= "
        AND EXISTS (
            SELECT 1
            FROM department_certificates dc2
            WHERE dc2.certificate_id = c.id
              AND dc2.department_id = ?
        )
    ";

    $types .= "i";
    $params[] =
        $selectedDepartmentId;
}


/* 검색 */

if ($searchKeyword !== "") {

    $sql .= "
        AND (
            c.name LIKE ?
            OR c.description LIKE ?
        )
    ";

    $searchValue =
        "%" . $searchKeyword . "%";

    $types .= "ss";

    $params[] =
        $searchValue;

    $params[] =
        $searchValue;
}


$sql .= "
    GROUP BY
        c.id,
        c.name,
        c.description,
        c.difficulty

    ORDER BY
        FIELD(
            c.difficulty,
            'easy',
            'normal',
            'hard'
        ),
        c.id ASC
";


$stmt =
    $conn->prepare(
        $sql
    );

if (!$stmt) {

    die(
        "자격증 정보를 불러오는 중 오류가 발생했습니다."
    );
}


/* 동적 bind */

if (!empty($params)) {

    $stmt->bind_param(
        $types,
        ...$params
    );
}


$stmt->execute();

$result =
    $stmt->get_result();

$certificates = [];

while (
    $row =
        $result->fetch_assoc()
) {

    $departmentIds =
        !empty($row["department_ids"])
            ? explode(
                ",",
                $row["department_ids"]
            )
            : [];

    $departmentNames =
        !empty($row["department_names"])
            ? explode(
                "||",
                $row["department_names"]
            )
            : [];

    $departmentIcons =
        !empty($row["department_icons"])
            ? explode(
                "||",
                $row["department_icons"]
            )
            : [];


    $row["departments"] = [];


    foreach (
        $departmentIds
        as $index => $departmentId
    ) {

        $row["departments"][] = [

            "id" =>
                (int)$departmentId,

            "name" =>
                $departmentNames[
                    $index
                ] ?? "",

            "icon" =>
                $departmentIcons[
                    $index
                ] ?? "🎓"
        ];
    }


    $certificates[] =
        $row;
}

$stmt->close();


/* =========================================
   난이도 함수
========================================= */

function certificateDifficultyLabel(
    string $difficulty
): string {

    return match ($difficulty) {

        "easy" =>
            "입문",

        "normal" =>
            "보통",

        "hard" =>
            "어려움",

        default =>
            "정보 없음"
    };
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
        자격증 | CertHub
    </title>

    <link
        rel="stylesheet"
        href="css/style.css"
    >

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@400;500;700;800;900&display=swap"
        rel="stylesheet"
    >

</head>


<body class="certificate-list-body">


<?php include "includes/header.php"; ?>


<main class="certificate-list-container">


    <!-- =====================================
         HERO
    ====================================== -->

    <section class="certificate-list-hero">

        <div>

            <span class="certificate-list-eyebrow">
                CERTIFICATE LIBRARY
            </span>

            <h1>
                나에게 맞는 자격증을<br>
                찾아보세요.
            </h1>

            <p>
                학과별 추천 자격증을 비교하고
                시험 정보와 CBT 문제풀이까지
                한 번에 확인할 수 있습니다.
            </p>

        </div>


        <div class="certificate-list-hero-stat">

            <span>
                등록 자격증
            </span>

            <strong>
                <?= count($certificates) ?>
            </strong>

            <small>
                CERTIFICATES
            </small>

        </div>

    </section>



    <!-- =====================================
         검색
    ====================================== -->

    <section class="certificate-search-section">

        <form
            method="get"
            action="certificate.php"
            class="certificate-search-form"
        >

            <?php if (
                $selectedDepartmentId > 0
            ): ?>

                <input
                    type="hidden"
                    name="department_id"
                    value="<?= $selectedDepartmentId ?>"
                >

            <?php endif; ?>


            <span class="certificate-search-icon">
                🔍
            </span>


            <input
                type="text"
                name="search"
                value="<?= htmlspecialchars(
                    $searchKeyword,
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>"
                placeholder="자격증 이름을 검색해보세요."
            >


            <button type="submit">
                검색
            </button>

        </form>

    </section>



    <!-- =====================================
         학과 필터
    ====================================== -->

    <section class="certificate-list-filter">


        <a
            href="certificate.php<?= $searchKeyword !== ""
                ? "?search=" . urlencode($searchKeyword)
                : ""
            ?>"
            class="<?= $selectedDepartmentId === 0
                ? "active"
                : ""
            ?>"
        >

            ✨ 전체

        </a>


        <?php foreach (
            $departments
            as $department
        ): ?>


            <?php

            $filterUrl =
                "certificate.php?department_id="
                . (int)$department["id"];

            if (
                $searchKeyword !== ""
            ) {

                $filterUrl .=
                    "&search="
                    . urlencode(
                        $searchKeyword
                    );
            }

            ?>


            <a
                href="<?= htmlspecialchars(
                    $filterUrl,
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>"
                class="<?= (int)$department["id"]
                    === $selectedDepartmentId
                        ? "active"
                        : ""
                ?>"
            >

                <?= htmlspecialchars(
                    $department["icon"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

                <?= htmlspecialchars(
                    $department["name"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

            </a>


        <?php endforeach; ?>


    </section>



    <!-- =====================================
         HEADER
    ====================================== -->

    <section class="certificate-list-heading">

        <div>

            <span>
                CERTIFICATES
            </span>

            <h2>
                자격증 목록
            </h2>

            <p>

                <?php if (
                    $searchKeyword !== ""
                ): ?>

                    ‘<?= htmlspecialchars(
                        $searchKeyword,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>’

                    검색 결과입니다.

                <?php elseif (
                    $selectedDepartmentId > 0
                ): ?>

                    선택한 학과에서 추천하는
                    자격증입니다.

                <?php else: ?>

                    CertHub에 등록된
                    전체 자격증입니다.

                <?php endif; ?>

            </p>

        </div>


        <strong class="certificate-result-count">

            <?= count($certificates) ?>개

        </strong>

    </section>



    <!-- =====================================
         자격증 카드
    ====================================== -->

    <?php if (
        !empty($certificates)
    ): ?>


        <section class="certificate-list-grid">


            <?php foreach (
                $certificates
                as $certificate
            ): ?>


                <?php

                $firstDepartmentId =
                    !empty(
                        $certificate[
                            "departments"
                        ]
                    )
                        ? (int)$certificate[
                            "departments"
                        ][0]["id"]
                        : 1;

                $difficulty =
                    $certificate[
                        "difficulty"
                    ];

                ?>


                <article class="certificate-library-card">


                    <div class="certificate-library-card-top">


                        <div class="certificate-library-icon">

                            📘

                        </div>


                        <span
                            class="
                                certificate-library-difficulty
                                <?= htmlspecialchars(
                                    $difficulty,
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            "
                        >

                            <?= certificateDifficultyLabel(
                                $difficulty
                            ) ?>

                        </span>


                    </div>



                    <h3>

                        <?= htmlspecialchars(
                            $certificate["name"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>

                    </h3>



                    <p class="certificate-library-description">

                        <?= htmlspecialchars(
                            $certificate["description"]
                            ?: "자격증 정보를 준비하고 있습니다.",
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>

                    </p>



                    <div class="certificate-library-departments">


                        <?php foreach (
                            $certificate[
                                "departments"
                            ]
                            as $department
                        ): ?>


                            <a
                                href="information.php?department_id=<?= (int)$department["id"] ?>"
                            >

                                <?= htmlspecialchars(
                                    $department["icon"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                                <?= htmlspecialchars(
                                    $department["name"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </a>


                        <?php endforeach; ?>


                    </div>



                    <div class="certificate-library-footer">


                        <a
                            href="certification.php?id=<?= (int)$certificate["id"] ?>"
                            class="certificate-library-detail"
                        >

                            상세정보 →

                        </a>


                        <a
                            href="exam.php?department_id=<?= $firstDepartmentId ?>&certificate_id=<?= (int)$certificate["id"] ?>"
                            class="certificate-library-cbt"
                        >

                            🎯 CBT

                        </a>


                    </div>


                </article>


            <?php endforeach; ?>


        </section>


    <?php else: ?>


        <section class="certificate-list-empty">

            <div>
                🔍
            </div>

            <h3>
                조건에 맞는 자격증이 없습니다.
            </h3>

            <p>
                다른 검색어나 학과를 선택해보세요.
            </p>

            <a href="certificate.php">
                전체 자격증 보기
            </a>

        </section>


    <?php endif; ?>


</main>


<?php include "includes/footer.php"; ?>


</body>

</html>