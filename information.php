<?php


session_start();
if (!isset($_SESSION['user_id'])) {

    header("Location: login.php");
    exit;
}
include "db.php";


/*
 * =========================================
 * 학과 목록 조회
 * =========================================
 */

$departmentSql = "
    SELECT
        id,
        name,
        description,
        icon
    FROM departments
    ORDER BY id ASC
";

$departmentResult = mysqli_query(
    $conn,
    $departmentSql
);

if (!$departmentResult) {
    die("학과 정보를 불러오지 못했습니다.");
}


$departments = [];

while ($row = mysqli_fetch_assoc($departmentResult)) {
    $departments[] = $row;
}


/*
 * =========================================
 * 선택 학과 결정
 * =========================================
 */

$selectedDepartmentId =
    isset($_GET['department_id'])
        ? (int)$_GET['department_id']
        : 0;


/*
 * 파라미터가 없다면 첫 번째 학과 선택
 */
if (
    $selectedDepartmentId <= 0
    && !empty($departments)
) {
    $selectedDepartmentId =
        (int)$departments[0]['id'];
}


/*
 * =========================================
 * 선택 학과 조회
 * =========================================
 */

$selectedDepartment = null;

foreach ($departments as $department) {

    if (
        (int)$department['id']
        === $selectedDepartmentId
    ) {

        $selectedDepartment = $department;

        break;
    }
}


/*
 * 잘못된 학과 번호라면
 * 첫 번째 학과로 복구
 */
if (
    !$selectedDepartment
    && !empty($departments)
) {

    $selectedDepartment =
        $departments[0];

    $selectedDepartmentId =
        (int)$selectedDepartment['id'];
}


/*
 * =========================================
 * 자격증 조회
 * =========================================
 */

$certificates = [];

if ($selectedDepartment) {

    $certificateSql = "
    SELECT
        c.id,
        c.name,
        c.description,
        c.difficulty

    FROM department_certificates dc

    JOIN certificates c
        ON c.id = dc.certificate_id

    WHERE dc.department_id = ?

    ORDER BY
        FIELD(
            c.difficulty,
            'easy',
            'normal',
            'hard'
        ),
        c.id ASC
";

    $certificateStmt =
        mysqli_prepare(
            $conn,
            $certificateSql
        );

    mysqli_stmt_bind_param(
        $certificateStmt,
        "i",
        $selectedDepartmentId
    );

    mysqli_stmt_execute(
        $certificateStmt
    );

    $certificateResult =
        mysqli_stmt_get_result(
            $certificateStmt
        );

    while (
        $certificate =
            mysqli_fetch_assoc(
                $certificateResult
            )
    ) {

        $certificates[] =
            $certificate;
    }

    mysqli_stmt_close(
        $certificateStmt
    );
}


/*
 * =========================================
 * 진로 정보
 *
 * 추후 DB 테이블로 분리 가능
 * 현재는 학과별 기본 데이터 사용
 * =========================================
 */


$careerData = [

    '정보통신과' => [

        [
            'icon' => '💻',
            'title' => '백엔드 개발자',
            'description' =>
                '서버와 데이터베이스를 설계하고 서비스의 핵심 로직을 개발합니다.',
            'skills' =>
                'PHP · Java · SQL · Linux'
        ],

        [
            'icon' => '🌐',
            'title' => '네트워크 엔지니어',
            'description' =>
                '기업의 네트워크 인프라를 구축하고 안정적으로 운영합니다.',
            'skills' =>
                'TCP/IP · Routing · Switching · Linux'
        ],

        [
            'icon' => '🗄️',
            'title' => '데이터 엔지니어',
            'description' =>
                '데이터를 수집·저장·가공하고 분석 가능한 데이터 환경을 구축합니다.',
            'skills' =>
                'SQL · Database · Python · Data'
        ],

        [
            'icon' => '💳',
            'title' => '금융 IT',
            'description' =>
                '은행·증권·핀테크 서비스의 거래 시스템과 금융 플랫폼을 개발합니다.',
            'skills' =>
                'Backend · Database · Security · Finance'
        ],

        [
            'icon' => '☁️',
            'title' => '클라우드 / 서버 엔지니어',
            'description' =>
                '서버와 클라우드 인프라를 구축하고 서비스 운영 환경을 관리합니다.',
            'skills' =>
                'Linux · Docker · Cloud · Network'
        ],

        [
            'icon' => '🏢',
            'title' => '공기업 전산직',
            'description' =>
                '공공기관의 정보시스템, 데이터베이스, 네트워크 인프라를 운영합니다.',
            'skills' =>
                'IT 기본기 · DB · Network · Security'
        ]

    ],


    '전자제어과' => [

        [
            'icon' => '⚙️',
            'title' => '자동화 제어 엔지니어',
            'description' =>
                '생산 설비와 자동화 시스템을 제어하고 공정 효율을 개선합니다.',
            'skills' =>
                'PLC · Sensor · Control · Automation'
        ],

        [
            'icon' => '🏭',
            'title' => '스마트팩토리 엔지니어',
            'description' =>
                '제조설비와 소프트웨어를 연결해 자동화된 생산 시스템을 구축합니다.',
            'skills' =>
                'PLC · IoT · Network · Manufacturing'
        ],

        [
            'icon' => '🔌',
            'title' => '전기·전자 설비 엔지니어',
            'description' =>
                '산업 현장의 전기 및 전자 설비를 설치하고 유지보수합니다.',
            'skills' =>
                'Electric · Circuit · Control · Maintenance'
        ],

        [
            'icon' => '🧠',
            'title' => '임베디드 시스템 개발',
            'description' =>
                '마이크로컨트롤러를 활용해 장비와 전자제품의 제어 시스템을 개발합니다.',
            'skills' =>
                'C · MCU · Embedded · Sensor'
        ],

        [
            'icon' => '🤖',
            'title' => '로봇 제어 엔지니어',
            'description' =>
                '모터, 센서, 제어 기술을 활용해 산업용 로봇 시스템을 개발합니다.',
            'skills' =>
                'Motor · Control · Sensor · Robot'
        ],

        [
            'icon' => '🛠️',
            'title' => '설비 유지보수',
            'description' =>
                '자동화 설비의 장애를 진단하고 안정적인 생산 환경을 유지합니다.',
            'skills' =>
                'Maintenance · PLC · Electric · Safety'
        ]

    ],


    '인공지능전자과' => [

        [
            'icon' => '🤖',
            'title' => 'AI 엔지니어',
            'description' =>
                '데이터와 인공지능 모델을 활용해 지능형 서비스를 개발합니다.',
            'skills' =>
                'Python · AI · Machine Learning · Data'
        ],

        [
            'icon' => '📡',
            'title' => 'IoT 개발자',
            'description' =>
                '센서와 네트워크를 연결해 데이터를 수집하고 제어하는 시스템을 개발합니다.',
            'skills' =>
                'IoT · Sensor · Network · Embedded'
        ],

        [
            'icon' => '🧠',
            'title' => '임베디드 AI 개발자',
            'description' =>
                '전자기기에 인공지능 기능을 적용하는 임베디드 시스템을 개발합니다.',
            'skills' =>
                'Python · C · MCU · Edge AI'
        ],

        [
            'icon' => '👁️',
            'title' => '컴퓨터 비전 개발자',
            'description' =>
                '카메라 영상과 이미지를 인식하고 분석하는 AI 기술을 개발합니다.',
            'skills' =>
                'Python · OpenCV · Vision · AI'
        ],

        [
            'icon' => '💡',
            'title' => '스마트 디바이스 개발',
            'description' =>
                '전자회로, 센서, 소프트웨어를 결합한 지능형 기기를 개발합니다.',
            'skills' =>
                'Circuit · IoT · Embedded · AI'
        ],

        [
            'icon' => '📊',
            'title' => '데이터 분석 분야',
            'description' =>
                '수집된 데이터를 분석해 서비스와 제품 개선에 활용합니다.',
            'skills' =>
                'Python · SQL · Statistics · Data'
        ]

    ],


    '전자회로과' => [

        [
            'icon' => '🔧',
            'title' => '전자회로 설계 엔지니어',
            'description' =>
                '전자제품에 사용되는 아날로그·디지털 회로를 설계하고 검증합니다.',
            'skills' =>
                'Circuit · Electronics · Measurement · CAD'
        ],

        [
            'icon' => '🧩',
            'title' => 'PCB 설계 엔지니어',
            'description' =>
                '전자회로를 실제 기판으로 구현하기 위한 PCB를 설계합니다.',
            'skills' =>
                'PCB · CAD · Circuit · Layout'
        ],

        [
            'icon' => '💾',
            'title' => '반도체 분야',
            'description' =>
                '반도체 제조, 장비, 테스트, 품질 등 다양한 기술 직무를 수행합니다.',
            'skills' =>
                'Semiconductor · Electronics · Process · Test'
        ],

        [
            'icon' => '🧪',
            'title' => '전자제품 테스트 엔지니어',
            'description' =>
                '전자제품과 회로의 성능을 측정하고 불량 원인을 분석합니다.',
            'skills' =>
                'Measurement · Circuit · Test · Quality'
        ],

        [
            'icon' => '📟',
            'title' => '전자기기 개발',
            'description' =>
                '회로와 부품을 활용해 다양한 전자제품과 장치를 개발합니다.',
            'skills' =>
                'Electronics · Circuit · Embedded · CAD'
        ],

        [
            'icon' => '🏭',
            'title' => '전자·반도체 생산기술',
            'description' =>
                '전자 및 반도체 제품의 생산공정을 관리하고 생산성을 개선합니다.',
            'skills' =>
                'Process · Quality · Electronics · Manufacturing'
        ]

    ]

];

$selectedCareers =
    $selectedDepartment
    && isset(
        $careerData[
            $selectedDepartment['name']
        ]
    )
        ? $careerData[
            $selectedDepartment['name']
        ]
        : [];
/*
 * =========================================
 * 학과별 추천 학습 로드맵
 * =========================================
 */

$roadmapData = [

    '정보통신과' => [

        [
            'step' => 'STEP 01',
            'title' => 'IT · 네트워크 기본기',
            'description' =>
                'Linux, 네트워크, 프로그래밍, 데이터베이스의 기본 개념을 익힙니다.'
        ],

        [
            'step' => 'STEP 02',
            'title' => '서버 · 백엔드 실습',
            'description' =>
                'PHP·Java·SQL을 활용해 웹 서비스와 서버 프로그램을 직접 구현합니다.'
        ],

        [
            'step' => 'STEP 03',
            'title' => '자격증 · 프로젝트',
            'description' =>
                '정보처리, 네트워크, Linux, SQL 관련 자격증과 GitHub 프로젝트를 준비합니다.'
        ],

        [
            'step' => 'STEP 04',
            'title' => 'IT 직무 취업 준비',
            'description' =>
                '백엔드·데이터·네트워크·금융IT 등 희망 직무에 맞춰 포트폴리오와 면접을 준비합니다.'
        ]

    ],


    '전자제어과' => [

        [
            'step' => 'STEP 01',
            'title' => '전기 · 제어 기본기',
            'description' =>
                '전기회로, 센서, 모터와 자동제어의 기본 원리를 익힙니다.'
        ],

        [
            'step' => 'STEP 02',
            'title' => 'PLC · 자동화 실습',
            'description' =>
                'PLC 프로그래밍과 센서·액추에이터 제어를 통해 자동화 설비를 구현합니다.'
        ],

        [
            'step' => 'STEP 03',
            'title' => '스마트팩토리 프로젝트',
            'description' =>
                'PLC, IoT, 제어 기술을 결합해 생산 자동화 또는 로봇 제어 프로젝트를 제작합니다.'
        ],

        [
            'step' => 'STEP 04',
            'title' => '자동화 · 설비 취업 준비',
            'description' =>
                '생산기술, 자동화제어, 설비보전, 스마트팩토리 직무를 중심으로 취업을 준비합니다.'
        ]

    ],


    '인공지능전자과' => [

        [
            'step' => 'STEP 01',
            'title' => '전자 · 프로그래밍 기본기',
            'description' =>
                '전자회로와 센서의 기본 원리를 배우고 Python·C 프로그래밍 기초를 익힙니다.'
        ],

        [
            'step' => 'STEP 02',
            'title' => 'AI · IoT 기술 학습',
            'description' =>
                '머신러닝 기초와 IoT 통신, 센서 데이터 수집 및 처리 방법을 학습합니다.'
        ],

        [
            'step' => 'STEP 03',
            'title' => 'AI 전자 프로젝트',
            'description' =>
                '카메라·센서·임베디드 장치에 AI를 결합한 스마트 디바이스 프로젝트를 개발합니다.'
        ],

        [
            'step' => 'STEP 04',
            'title' => 'AI · 임베디드 취업 준비',
            'description' =>
                'AI, IoT, 임베디드, 스마트 디바이스 관련 직무에 맞춘 프로젝트와 포트폴리오를 준비합니다.'
        ]

    ],


    '전자회로과' => [

        [
            'step' => 'STEP 01',
            'title' => '전자회로 기본기',
            'description' =>
                '전자부품의 특성과 아날로그·디지털 회로의 기본 동작 원리를 익힙니다.'
        ],

        [
            'step' => 'STEP 02',
            'title' => '회로 · PCB 설계',
            'description' =>
                '전자 CAD를 활용해 회로도를 작성하고 PCB 설계 및 측정 장비 사용법을 익힙니다.'
        ],

        [
            'step' => 'STEP 03',
            'title' => '전자제품 제작 프로젝트',
            'description' =>
                '직접 회로를 설계하고 PCB 제작·조립·측정을 거쳐 실제 전자장치를 구현합니다.'
        ],

        [
            'step' => 'STEP 04',
            'title' => '전자 · 반도체 취업 준비',
            'description' =>
                '회로설계, PCB, 반도체 생산·장비·테스트 및 전자제품 개발 직무를 준비합니다.'
        ]

    ]

];


$selectedRoadmap =
    $selectedDepartment
    && isset(
        $roadmapData[
            $selectedDepartment['name']
        ]
    )
        ? $roadmapData[
            $selectedDepartment['name']
        ]
        : [];

/*
 * =========================================
 * 난이도 표시 함수
 * =========================================
 */

function getDifficultyLabel(
    string $difficulty
): string {

    switch ($difficulty) {

        case 'easy':
            return '입문';

        case 'hard':
            return '어려움';

        default:
            return '보통';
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
        학과·자격증 정보 | CertHub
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


<body class="information-body">


<header class="information-header">

    <div class="information-header-inner">

        <a
            href="home.php"
            class="information-logo"
        >
            CertHub
        </a>


        <nav class="information-nav">

            <a href="home.php">
                홈
            </a>

            <a
                href="information.php"
                class="active"
            >
                자격증
            </a>

            <a href="exam.php">
                CBT
            </a>

            <a href="ranking.php">
                랭킹
            </a>

            <a href="mypage.php">
                마이페이지
            </a>

        </nav>

    </div>

</header>



<main class="information-container">


    <!-- Intro -->

    <section class="information-intro">

        <span class="information-eyebrow">
            DEPARTMENT ROADMAP
        </span>

        <h1>
            학과별 자격증과 진로를
            <br>
            한 번에 확인하세요.
        </h1>

        <p>
            전공에 맞는 자격증부터 취업 분야까지
            CertHub가 학습 방향을 정리해드립니다.
        </p>

    </section>



    <!-- 학과 선택 -->

    <?php if (!empty($departments)): ?>

        <section class="department-selector">

            <?php foreach ($departments as $department): ?>

                <a
                    href="information.php?department_id=<?= (int)$department['id'] ?>"
                    class="
                        department-selector-item
                        <?= (int)$department['id']
                            === $selectedDepartmentId
                                ? 'active'
                                : ''
                        ?>
                    "
                >

                    <span>
                        <?= htmlspecialchars(
                            $department['icon']
                                ?: '🎓',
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

                </a>

            <?php endforeach; ?>

        </section>

    <?php endif; ?>



    <?php if ($selectedDepartment): ?>


        <!-- 학과 Hero -->

        <section class="department-hero">

            <div>

                <span class="department-badge">

                    <?= htmlspecialchars(
                        $selectedDepartment['icon']
                            ?: '🎓',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                    Department

                </span>


                <h2>

                    <?= htmlspecialchars(
                        $selectedDepartment['name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </h2>


                <p>

                    <?= htmlspecialchars(
                        $selectedDepartment['description']
                            ?: '학과 정보를 준비하고 있습니다.',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </p>

            </div>


            <div class="department-hero-stat">

                <span>
                    등록 자격증
                </span>

                <strong>
                    <?= count($certificates) ?>
                </strong>

                <small>
                    Certificates
                </small>

            </div>

        </section>



        <!-- 추천 자격증 -->

        <section class="information-section">


            <div class="information-section-heading">

                <div>

                    <span>
                        CERTIFICATES
                    </span>

                    <h2>
                        추천 자격증
                    </h2>

                    <p>
                        <p>
    해당 학과에서 준비하기 좋은 자격증을
    진로와 함께 확인해보세요.
</p>
                    </p>

                </div>


               <a
    href="exam.php?department_id=<?= (int)$selectedDepartmentId ?>"
    class="section-action"
>
    CBT 시험 보기 →
</a>

            </div>



            <?php if (!empty($certificates)): ?>

                <div class="certificate-info-grid">


                    <?php foreach ($certificates as $certificate): ?>

                        <?php

                        $difficulty =
                            $certificate[
                                'difficulty'
                            ];

                        ?>


                        <article class="certificate-info-card">


                            <div class="certificate-card-top">


                                <div class="certificate-card-icon">

                                    📘

                                </div>


                                <span
                                    class="
                                        certificate-difficulty
                                        <?= htmlspecialchars(
                                            $difficulty,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    "
                                >

                                    <?= getDifficultyLabel(
                                        $difficulty
                                    ) ?>

                                </span>


                            </div>


                            <h3>

                                <?= htmlspecialchars(
                                    $certificate['name'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </h3>


                            <p>

                                <?= htmlspecialchars(
                                    $certificate[
                                        'description'
                                    ]
                                    ?: '자격증 설명을 준비하고 있습니다.',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </p>


                            <div class="certificate-card-bottom">

                                <span>
                                    자격증 학습 바로가기
                                </span>

             <a href="exam.php?department_id=<?= (int)$selectedDepartmentId ?>&certificate_id=<?= (int)$certificate['id'] ?>">
    🎯 CBT 풀기
</a>

                            </div>


                        </article>


                    <?php endforeach; ?>


                </div>


            <?php else: ?>

                <div class="information-empty">

                    아직 등록된 자격증이 없습니다.

                </div>

            <?php endif; ?>


        </section>



        <!-- 진로 -->

        <section class="information-section">


            <div class="information-section-heading">

                <div>

                    <span>
                        CAREER
                    </span>

                    <h2>
                        추천 진로
                    </h2>

                    <p>
                        전공 기술을 활용할 수 있는
                        대표적인 직무입니다.
                    </p>

                </div>

            </div>



            <?php if (!empty($selectedCareers)): ?>

                <div class="career-grid">


                    <?php foreach ($selectedCareers as $career): ?>


                        <article class="career-card">


                            <div class="career-icon">

                                <?= $career['icon'] ?>

                            </div>


                            <h3>

                                <?= htmlspecialchars(
                                    $career['title'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </h3>


                            <p>

                                <?= htmlspecialchars(
                                    $career[
                                        'description'
                                    ],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </p>


                            <span class="career-skills">

                                <?= htmlspecialchars(
                                    $career['skills'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </span>


                        </article>


                    <?php endforeach; ?>


                </div>


            <?php else: ?>

                <div class="information-empty">

                    진로 정보를 준비하고 있습니다.

                </div>

            <?php endif; ?>


        </section>



        <!-- 로드맵 -->

        <section class="information-section">


            <div class="information-section-heading">

                <div>

                    <span>
                        ROADMAP
                    </span>

                    <h2>
                        추천 학습 로드맵
                    </h2>

                    <p>
                        자격증 취득에서 취업 준비까지
                        단계적으로 진행해보세요.
                    </p>

                </div>

            </div>


            <?php if (!empty($selectedRoadmap)): ?>

    <div class="roadmap">

        <?php foreach ($selectedRoadmap as $index => $roadmap): ?>

            <article>

                <span>
                    <?= htmlspecialchars(
                        $roadmap['step'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </span>

                <strong>
                    <?= htmlspecialchars(
                        $roadmap['title'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </strong>

                <p>
                    <?= htmlspecialchars(
                        $roadmap['description'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </p>

            </article>


            <?php if (
                $index
                < count($selectedRoadmap) - 1
            ): ?>

                <div class="roadmap-arrow">
                    →
                </div>

            <?php endif; ?>

        <?php endforeach; ?>

    </div>

<?php else: ?>

    <div class="information-empty">
        추천 학습 로드맵을 준비하고 있습니다.
    </div>

<?php endif; ?>


        </section>


    <?php else: ?>


        <div class="information-empty">

            등록된 학과가 없습니다.

        </div>


    <?php endif; ?>


</main>


</body>

</html>