<?php

session_start();

include "db.php";


if(!isset($_SESSION['user_id'])){

    header("Location: login.php");
    exit;

}


// 자격증 목록 가져오기

$sql = "
    SELECT
        d.id AS department_id,
        d.name AS department_name,
        d.icon AS department_icon,

        c.id AS certificate_id,
        c.name AS certificate_name,
        c.description,
        c.difficulty

    FROM department_certificates dc

    JOIN departments d
        ON dc.department_id = d.id

    JOIN certificates c
        ON dc.certificate_id = c.id

    ORDER BY
        d.id ASC,
        c.id ASC
";
$selectedCertificateId =
    isset($_GET['certificate_id'])
        ? (int)$_GET['certificate_id']
        : 0;

$result = mysqli_query($conn, $sql);

$departmentGroups = [];

if ($result) {

    while ($row = mysqli_fetch_assoc($result)) {

        $departmentId =
            (int)$row['department_id'];

        if (!isset($departmentGroups[$departmentId])) {

            $departmentGroups[$departmentId] = [
                'icon' => $row['department_icon'],
                'name' => $row['department_name'],
                'certificates' => []
            ];
        }

        $departmentGroups[$departmentId]['certificates'][] = [

            'id' =>
                (int)$row['certificate_id'],

            'name' =>
                $row['certificate_name'],

            'description' =>
                $row['description'],

            'difficulty' =>
                $row['difficulty']
        ];
    }
}


// 등록된 PDF 기출 회차
$pastExamRounds = [];

$pastExamResult = mysqli_query(
    $conn,
    "
    SELECT DISTINCT
        certificate_id,
        source_year,
        source_round
    FROM questions
    WHERE source_type = 'pdf'
    ORDER BY
        certificate_id ASC,
        source_year DESC,
        source_round DESC
    "
);

if ($pastExamResult) {

    while ($pastExamRow = mysqli_fetch_assoc($pastExamResult)) {

        $pastExamRounds[
            (int)$pastExamRow['certificate_id']
        ][] = [
            'source_year' => (int)$pastExamRow['source_year'],
            'source_round' => (int)$pastExamRow['source_round']
        ];
    }
}


/*
 * =========================================
 * 선택 학과
 *
 * 기본값 = 정보통신과(id 1)
 * =========================================
 */

$selectedDepartmentId =
    isset($_GET['department_id'])
        ? (int)$_GET['department_id']
        : 1;


/*
 * 없는 학과 번호가 들어오면
 * 정보통신과로 복구
 */
if (!isset(
    $departmentGroups[
        $selectedDepartmentId
    ]
)) {

    $selectedDepartmentId = 1;
}


/*
 * 정보통신과 데이터도 없는 경우
 * 첫 번째 학과 선택
 */
if (
    !isset(
        $departmentGroups[
            $selectedDepartmentId
        ]
    )
    && !empty($departmentGroups)
) {

    $selectedDepartmentId =
        (int)array_key_first(
            $departmentGroups
        );
}


?>


<!DOCTYPE html>

<html lang="ko">

<head>

<meta charset="UTF-8">

<title>CBT 시험 | CertHub</title>

<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/exam.css">

<link rel="preconnect" href="https://fonts.googleapis.com">

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@400;500;700;800&display=swap" rel="stylesheet">


</head>


<body>


<?php include "includes/header.php"; ?>



<div class="exam-container">



   <!-- Hero -->

<section class="exam-hero">

    <div class="exam-badge-main">
        🚀 CERT HUB CBT CENTER
    </div>

    <h1>
        실전처럼 풀고,<br>
        자격증에 도전하세요.
    </h1>

    <p>
        실제 시험 환경과 비슷한 CBT 시스템으로<br>
        나의 실력을 확인하고 성장하세요.
    </p>

</section>


<?php if (
    isset($_SESSION['role'])
    && $_SESSION['role'] === 'admin'
): ?>

    <a
    href="admin/questions.php"
    class="admin-manage-btn"
>
    ⚙ 관리자 문제 관리
</a>

<?php endif; ?>


<section class="exam-section">

    <div class="section-header">

        <h2>
            🎯 시험 선택
        </h2>

        <p>
            학과를 선택하면 추천 자격증을 확인할 수 있습니다.
        </p>

    </div>


    <!-- ==============================
         학과 선택
    =============================== -->

    <div class="department-cbt-selector">

        <?php foreach ($departmentGroups as $departmentId => $department): ?>

            <button
                type="button"
                class="department-cbt-card <?= (int)$departmentId === $selectedDepartmentId
                    ? 'active'
                    : ''
                ?>"
                data-department="<?= (int)$departmentId ?>"
            >

                <span class="department-cbt-icon">

                    <?= htmlspecialchars(
                        $department['icon'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </span>


                <strong>

                    <?= htmlspecialchars(
                        $department['name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </strong>


                <small>
                    추천 자격증
                    <?= count($department['certificates']) ?>개
                </small>

            </button>

        <?php endforeach; ?>

    </div>



    <!-- ==============================
         학과별 자격증
    =============================== -->

    <?php foreach ($departmentGroups as $departmentId => $department): ?>

        <div
            class="department-exam-panel <?= (int)$departmentId === $selectedDepartmentId
                ? 'active'
                : ''
            ?>"
            data-panel="<?= (int)$departmentId ?>"
        >

            <div class="selected-department-heading">

                <div>

                    <span class="selected-department-icon">

                        <?= htmlspecialchars(
                            $department['icon'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                    </span>


                    <div>

                        <span class="selected-department-label">
                            RECOMMENDED CERTIFICATES
                        </span>

                        <h2>

                            <?= htmlspecialchars(
                                $department['name'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                            추천 자격증

                        </h2>

                    </div>

                </div>


                <span class="selected-department-count">

                    <?= count(
                        $department['certificates']
                    ) ?>개

                </span>

            </div>



            <div class="exam-grid">

                <?php foreach (
                    $department['certificates']
                    as $cert
                ): ?>


                    <div
                        class="exam-card <?= $cert['id'] === $selectedCertificateId
                            && (int)$departmentId === $selectedDepartmentId
                                ? 'selected-exam-card'
                                : ''
                        ?>"
                        id="certificate-<?= (int)$departmentId ?>-<?= (int)$cert['id'] ?>"
                    >

                        <div class="exam-icon">
                            📚
                        </div>


                        <h3>

                            <?= htmlspecialchars(
                                $cert['name'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </h3>


                        <p class="exam-description">

                            <?= htmlspecialchars(
                                $cert['description'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </p>


                        <div class="exam-info">

                            <span class="exam-badge">

                                ⭐
                                <?= htmlspecialchars(
                                    $cert['difficulty'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </span>


                            <span class="exam-badge">
                                📝 일반 CBT 20문제
                            </span>


                            <span class="exam-badge">
                                ⏱ 30분
                            </span>

                        </div>


                        <!-- 일반 CBT -->
                        <form
                            action="exam_start.php"
                            method="post"
                        >

                            <input
                                type="hidden"
                                name="certificate_id"
                                value="<?= (int)$cert['id'] ?>"
                            >

                            <input
                                type="hidden"
                                name="exam_mode"
                                value="normal"
                            >

                            <button
                                type="submit"
                                class="exam-start-btn"
                            >
                                🚀 일반 CBT 시작하기
                            </button>

                        </form>


	                        <?php foreach (
	                            $pastExamRounds[(int)$cert['id']] ?? []
	                            as $pastExamRound
	                        ): ?>

	                            <form
	                                action="exam_start.php"
                                method="post"
                                style="margin-top: 10px;"
                            >

                                <input
                                    type="hidden"
                                    name="certificate_id"
                                    value="<?= (int)$cert['id'] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="exam_mode"
                                    value="past"
                                >

	                                <input
	                                    type="hidden"
	                                    name="source_year"
	                                    value="<?= (int)$pastExamRound['source_year'] ?>"
	                                >

	                                <input
	                                    type="hidden"
	                                    name="source_round"
	                                    value="<?= (int)$pastExamRound['source_round'] ?>"
	                                >

                                <button
                                    type="submit"
	                                    class="exam-start-btn"
	                                >
	                                    📚 <?= (int)$pastExamRound['source_year'] ?>년
	                                    <?= (int)$pastExamRound['source_round'] ?>회
	                                    기출 CBT · 60문제 · 60분
	                                </button>

                            </form>

	                        <?php endforeach; ?>


                        <a
                            href="wrong_note.php?certificate_id=<?= (int)$cert['id'] ?>"
                            class="wrong-btn"
                        >
                            📒 오답노트
                        </a>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

    <?php endforeach; ?>

</section>
<?php include "includes/footer.php"; ?>


<script>

document.addEventListener(
    'DOMContentLoaded',
    function () {

        const departmentButtons =
            document.querySelectorAll(
                '.department-cbt-card'
            );

        const departmentPanels =
            document.querySelectorAll(
                '.department-exam-panel'
            );


        /*
         * =================================
         * 학과 선택 버튼
         * =================================
         */

        departmentButtons.forEach(
            function (button) {

                button.addEventListener(
                    'click',
                    function () {

                        const departmentId =
                            this.dataset.department;


                        /*
                         * 모든 학과 버튼 선택 해제
                         */
                        departmentButtons.forEach(
                            function (item) {

                                item.classList.remove(
                                    'active'
                                );

                            }
                        );


                        /*
                         * 모든 자격증 패널 숨기기
                         */
                        departmentPanels.forEach(
                            function (panel) {

                                panel.classList.remove(
                                    'active'
                                );

                            }
                        );


                        /*
                         * 클릭한 학과 버튼 활성화
                         */
                        this.classList.add(
                            'active'
                        );


                        /*
                         * 선택 학과 자격증 패널 표시
                         */
                        const targetPanel =
                            document.querySelector(
                                '.department-exam-panel[data-panel="' +
                                departmentId +
                                '"]'
                            );


                        if (targetPanel) {

                            targetPanel.classList.add(
                                'active'
                            );

                        }

                    }
                );

            }
        );


        /*
         * =================================
         * 정보 페이지에서 넘어온 경우
         * 해당 자격증으로 자동 이동
         * =================================
         */

        <?php if ($selectedCertificateId > 0): ?>

        const selectedCertificate =
            document.getElementById(
                'certificate-<?= (int)$selectedDepartmentId ?>-<?= (int)$selectedCertificateId ?>'
            );


        if (selectedCertificate) {

            setTimeout(
                function () {

                    selectedCertificate.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });

                },
                200
            );

        }

        <?php endif; ?>

    }
);

</script>


</body>

</html>
