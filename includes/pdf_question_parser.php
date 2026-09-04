<?php

declare(strict_types=1);

/*
 * CertHub PDF Question Parser v2
 *
 * PDF
 * → bbox 좌표 분석
 * → 문제 1~60 탐지
 * → 정답 자동 매칭
 * → 문제 영역 자동 계산
 * → q01.png ~ q60.png 자동 생성
 *
 * DB INSERT는 아직 하지 않음.
 */

if (PHP_SAPI !== 'cli') {
    exit("CLI 전용 스크립트입니다.\n");
}

if ($argc < 2) {
    exit(
        "사용법:\n" .
        "php includes/pdf_question_parser.php \"PDF파일경로\"\n"
    );
}

$pdfPath = $argv[1];

if (!is_file($pdfPath)) {
    exit("PDF 파일을 찾을 수 없습니다: {$pdfPath}\n");
}


/* =========================================
   설정
========================================= */

$outputDirectory =
    dirname(__DIR__)
    . '/storage/pdf_test/auto_crops';

$dpi = 180;

/*
 * PDF 좌표 단위는 point.
 * 72 point = 1 inch.
 */
$pixelScale = $dpi / 72;


/* =========================================
   명령어 확인
========================================= */

$pdftotext =
    trim(
        (string) shell_exec(
            'command -v pdftotext'
        )
    );

$pdftoppm =
    trim(
        (string) shell_exec(
            'command -v pdftoppm'
        )
    );

if ($pdftotext === '') {
    exit("pdftotext를 찾을 수 없습니다.\n");
}

if ($pdftoppm === '') {
    exit("pdftoppm을 찾을 수 없습니다.\n");
}


/* =========================================
   출력 폴더
========================================= */

if (!is_dir($outputDirectory)) {

    if (
        !mkdir(
            $outputDirectory,
            0775,
            true
        )
        && !is_dir($outputDirectory)
    ) {
        exit("이미지 출력 폴더 생성 실패\n");
    }
}


/*
 * 이전 테스트 이미지 삭제
 */
foreach (
    glob(
        $outputDirectory
        . '/q*.png'
    ) ?: []
    as $oldFile
) {
    @unlink($oldFile);
}


/* =========================================
   임시 파일
========================================= */

$tempBase =
    tempnam(
        sys_get_temp_dir(),
        'certhub_pdf_'
    );

if ($tempBase === false) {
    exit("임시 파일 생성 실패\n");
}

@unlink($tempBase);

$bboxPath =
    $tempBase
    . '_bbox.html';

$textPath =
    $tempBase
    . '_text.txt';


/* =========================================
   PDF → bbox
========================================= */

$bboxCommand =
    escapeshellcmd($pdftotext)
    . ' -bbox-layout '
    . escapeshellarg($pdfPath)
    . ' '
    . escapeshellarg($bboxPath)
    . ' 2>&1';

exec(
    $bboxCommand,
    $bboxOutput,
    $bboxExitCode
);

if (
    $bboxExitCode !== 0
    || !is_file($bboxPath)
) {
    cleanupTempFiles(
        $bboxPath,
        $textPath
    );

    exit(
        "bbox 추출 실패\n"
        . implode(
            "\n",
            $bboxOutput
        )
        . "\n"
    );
}


/* =========================================
   PDF → 일반 텍스트
========================================= */

$textCommand =
    escapeshellcmd($pdftotext)
    . ' -layout '
    . escapeshellarg($pdfPath)
    . ' '
    . escapeshellarg($textPath)
    . ' 2>&1';

exec(
    $textCommand,
    $textOutput,
    $textExitCode
);

if (
    $textExitCode !== 0
    || !is_file($textPath)
) {
    cleanupTempFiles(
        $bboxPath,
        $textPath
    );

    exit(
        "텍스트 추출 실패\n"
        . implode(
            "\n",
            $textOutput
        )
        . "\n"
    );
}


/* =========================================
   결과 읽기
========================================= */

$bboxHtml =
    file_get_contents(
        $bboxPath
    );

$plainText =
    file_get_contents(
        $textPath
    );

if (
    $bboxHtml === false
    || $plainText === false
) {
    cleanupTempFiles(
        $bboxPath,
        $textPath
    );

    exit(
        "PDF 추출 결과를 읽을 수 없습니다.\n"
    );
}


/* =========================================
   분석
========================================= */

$pages =
    parseBboxPages(
        $bboxHtml
    );

$questionStarts =
    detectQuestionStarts(
        $pages
    );

$answers =
    parseAnswers(
        $plainText
    );

$regions =
    calculateQuestionRegions(
        $pages,
        $questionStarts
    );

$choices =
    extractQuestionChoices(
        $pages,
        $regions
    );

$choiceManifestPath =
    $outputDirectory
    . '/choices.json';

file_put_contents(
    $choiceManifestPath,
    json_encode(
        $choices,
        JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_PRETTY_PRINT
    )
);
/* =========================================
   화면 출력
========================================= */

echo PHP_EOL;
echo "============================================\n";
echo " CertHub PDF Parser v2\n";
echo "============================================\n";

echo 'PDF: '
    . basename($pdfPath)
    . PHP_EOL;

echo '페이지 수: '
    . count($pages)
    . PHP_EOL;

echo '문제 시작점: '
    . count($questionStarts)
    . PHP_EOL;

echo '정답 개수: '
    . count($answers)
    . PHP_EOL;

echo 'crop 영역: '
    . count($regions)
    . PHP_EOL;

echo '보기 추출 성공: '
    . count($choices)
    . PHP_EOL;

echo "============================================\n\n";


/* =========================================
   문제 이미지 생성
========================================= */

$successCount = 0;
$failCount = 0;

foreach ($regions as $number => $questionRegions) {

    $answer =
        $answers[$number]
        ?? '?';
    $questionChoices =
    $choices[$number]
    ?? [];
    $partCount =
        count(
            $questionRegions
        );

    foreach (
        $questionRegions
        as $partIndex => $region
    ) {

        /*
         * 일반 문제:
         * q04.png
         *
         * 페이지 넘어가는 문제:
         * q16_1.png
         * q16_2.png
         */
        if ($partCount === 1) {

            $filename =
                sprintf(
                    'q%02d.png',
                    $number
                );

        } else {

            $filename =
                sprintf(
                    'q%02d_%d.png',
                    $number,
                    $partIndex + 1
                );
        }


        $outputPath =
            $outputDirectory
            . '/'
            . $filename;


        $success =
            renderQuestionCrop(
                $pdftoppm,
                $pdfPath,
                $outputPath,
                $region,
                $dpi,
                $pixelScale
            );


        if ($success) {

            $successCount++;

            printf(
                "Q%02d PART %d/%d | PAGE %-2d | %-5s | ANSWER=%s | ✅ %s\n",
                $number,
                $partIndex + 1,
                $partCount,
                $region['page'],
                $region['column'],
                $answer,
                $filename
            );

        } else {

            $failCount++;

            printf(
                "Q%02d PART %d/%d | PAGE %-2d | ❌ crop 실패\n",
                $number,
                $partIndex + 1,
                $partCount,
                $region['page']
            );
        }
    }

    if (count($questionChoices) === 4) {

        echo "     ① {$questionChoices[1]}\n";
        echo "     ② {$questionChoices[2]}\n";
        echo "     ③ {$questionChoices[3]}\n";
        echo "     ④ {$questionChoices[4]}\n";

    } else {

        echo "     ⚠ 보기 추출 실패\n";
    }
}

/* =========================================
   검증
========================================= */

$missingQuestions = [];
$missingAnswers = [];

for ($i = 1; $i <= 60; $i++) {

    if (
        !isset(
            $questionStarts[$i]
        )
    ) {
        $missingQuestions[] = $i;
    }

    if (
        !isset(
            $answers[$i]
        )
    ) {
        $missingAnswers[] = $i;
    }
}


echo PHP_EOL;
echo "============================================\n";

echo '이미지 생성 성공: '
    . $successCount
    . PHP_EOL;

echo '이미지 생성 실패: '
    . $failCount
    . PHP_EOL;

echo '누락 문제: ';

echo empty($missingQuestions)
    ? '없음'
    : implode(
        ', ',
        $missingQuestions
    );

echo PHP_EOL;

echo '누락 정답: ';

echo empty($missingAnswers)
    ? '없음'
    : implode(
        ', ',
        $missingAnswers
    );

echo PHP_EOL;

echo '출력 폴더: '
    . $outputDirectory
    . PHP_EOL;

echo '보기 JSON: '
    . $choiceManifestPath
    . PHP_EOL;

echo "============================================\n";


cleanupTempFiles(
    $bboxPath,
    $textPath
);


/* =========================================
   bbox 페이지 파싱
========================================= */

function parseBboxPages(
    string $html
): array {

    $pages = [];

    preg_match_all(
        '/<page\s+width="([^"]+)"\s+height="([^"]+)"[^>]*>(.*?)<\/page>/su',
        $html,
        $pageMatches,
        PREG_SET_ORDER
    );

    foreach (
        $pageMatches
        as $pageIndex => $pageMatch
    ) {

        $pageNumber =
            $pageIndex + 1;

        $pageWidth =
            (float) $pageMatch[1];

        $pageHeight =
            (float) $pageMatch[2];

        $pageBody =
            $pageMatch[3];

        $lines = [];

        preg_match_all(
            '/<line\s+xMin="([^"]+)"\s+yMin="([^"]+)"\s+xMax="([^"]+)"\s+yMax="([^"]+)"[^>]*>(.*?)<\/line>/su',
            $pageBody,
            $lineMatches,
            PREG_SET_ORDER
        );

        foreach (
            $lineMatches
            as $lineMatch
        ) {

            $lineBody =
                $lineMatch[5];

            preg_match_all(
                '/<word\s+xMin="([^"]+)"\s+yMin="([^"]+)"\s+xMax="([^"]+)"\s+yMax="([^"]+)"[^>]*>(.*?)<\/word>/su',
                $lineBody,
                $wordMatches,
                PREG_SET_ORDER
            );

            $words = [];

            foreach (
                $wordMatches
                as $wordMatch
            ) {

                $word =
                    html_entity_decode(
                        strip_tags(
                            $wordMatch[5]
                        ),
                        ENT_QUOTES
                        | ENT_HTML5,
                        'UTF-8'
                    );

                $word =
                    trim(
                        $word
                    );

                if ($word === '') {
                    continue;
                }

                $words[] =
                    $word;
            }

            if (empty($words)) {
                continue;
            }

            $text =
                normalizeSpaces(
                    implode(
                        ' ',
                        $words
                    )
                );

            $lines[] = [
                'xMin' =>
                    (float) $lineMatch[1],

                'yMin' =>
                    (float) $lineMatch[2],

                'xMax' =>
                    (float) $lineMatch[3],

                'yMax' =>
                    (float) $lineMatch[4],

                'text' =>
                    $text,
            ];
        }

        $pages[$pageNumber] = [
            'width' =>
                $pageWidth,

            'height' =>
                $pageHeight,

            'lines' =>
                $lines,
        ];
    }

    return $pages;
}


/* =========================================
   문제 시작 위치 탐지
========================================= */

function detectQuestionStarts(
    array $pages
): array {

    $questions = [];

    foreach (
        $pages
        as $pageNumber => $page
    ) {

        $middleX =
            $page['width']
            / 2;

        foreach (
            $page['lines']
            as $line
        ) {

            $text =
                normalizeSpaces(
                    $line['text']
                );

            if (
                !preg_match(
                    '/^\s*(\d{1,2})\s*\.\s*(.*)$/u',
                    $text,
                    $matches
                )
            ) {
                continue;
            }

            $number =
                (int) $matches[1];

            if (
                $number < 1
                || $number > 60
            ) {
                continue;
            }

            $afterNumber =
                trim(
                    $matches[2]
                );

            /*
             * 마지막 정답표 제외
             */
            if (
                preg_match(
                    '/^[①②③④]/u',
                    $afterNumber
                )
            ) {
                continue;
            }

            /*
             * footer 제외
             */
            if (
                $line['yMin']
                > (
                    $page['height']
                    * 0.95
                )
            ) {
                continue;
            }

            $column =
                $line['xMin']
                < $middleX
                    ? 'left'
                    : 'right';

            $candidate = [
                'number' =>
                    $number,

                'page' =>
                    $pageNumber,

                'column' =>
                    $column,

                'x' =>
                    $line['xMin'],

                'y' =>
                    $line['yMin'],

                'text' =>
                    $text,
            ];

            if (
                !isset(
                    $questions[$number]
                )
            ) {

                $questions[$number] =
                    $candidate;

                continue;
            }

            $oldLength =
                mb_strlen(
                    $questions[$number]['text'],
                    'UTF-8'
                );

            $newLength =
                mb_strlen(
                    $text,
                    'UTF-8'
                );

            if (
                $newLength
                > $oldLength
            ) {
                $questions[$number] =
                    $candidate;
            }
        }
    }

    ksort(
        $questions
    );

    return $questions;
}


/* =========================================
   정답 추출
========================================= */

function parseAnswers(
    string $text
): array {

    $answers = [];

    $answerPosition =
        mb_strrpos(
            $text,
            '정답',
            0,
            'UTF-8'
        );

    if (
        $answerPosition
        !== false
    ) {

        $text =
            mb_substr(
                $text,
                $answerPosition,
                null,
                'UTF-8'
            );
    }

    preg_match_all(
        '/(?<!\d)(\d{1,2})\s*\.\s*([①②③④])/u',
        $text,
        $matches,
        PREG_SET_ORDER
    );

    $answerMap = [
        '①' => 1,
        '②' => 2,
        '③' => 3,
        '④' => 4,
    ];

    foreach (
        $matches
        as $match
    ) {

        $number =
            (int) $match[1];

        if (
            $number < 1
            || $number > 60
        ) {
            continue;
        }

        $answers[$number] =
            $answerMap[
                $match[2]
            ];
    }

    ksort(
        $answers
    );

    return $answers;
}
function extractQuestionChoices(
    array $pages,
    array $regions
): array {

    $result = [];

    foreach (
        $regions
        as $questionNumber => $questionRegions
    ) {

        $parts = [];


        /*
         * 문제 하나가 여러 페이지에 걸칠 수도 있으므로
         * 모든 crop 영역의 텍스트를 순서대로 합침.
         */
        foreach (
            $questionRegions
            as $region
        ) {

            $pageNumber =
                (int)$region['page'];

            if (
                !isset(
                    $pages[$pageNumber]
                )
            ) {
                continue;
            }


            $regionX1 =
                (float)$region['x'];

            $regionY1 =
                (float)$region['y'];

            $regionX2 =
                $regionX1
                +
                (float)$region['width'];

            $regionY2 =
                $regionY1
                +
                (float)$region['height'];


            $regionLines = [];


            foreach (
                $pages[$pageNumber]['lines']
                as $line
            ) {

                /*
                 * 해당 문제 영역 밖이면 제외
                 */
                if (
                    $line['xMax'] < $regionX1
                    ||
                    $line['xMin'] > $regionX2
                    ||
                    $line['yMax'] < $regionY1
                    ||
                    $line['yMin'] > $regionY2
                ) {
                    continue;
                }


                $regionLines[] =
                    $line;
            }


            /*
             * PDF 읽는 순서가 아니라
             * 실제 화면 좌표 순으로 재정렬.
             */
            usort(
                $regionLines,
                function (
                    array $a,
                    array $b
                ): int {

                    $yDifference =
                        $a['yMin']
                        -
                        $b['yMin'];


                    /*
                     * 거의 같은 줄이면 X 순서
                     */
                    if (
                        abs(
                            $yDifference
                        )
                        < 3.0
                    ) {

                        return
                            $a['xMin']
                            <=>
                            $b['xMin'];
                    }


                    return
                        $a['yMin']
                        <=>
                        $b['yMin'];
                }
            );


            foreach (
                $regionLines
                as $line
            ) {

                $text =
                    normalizeSpaces(
                        $line['text']
                    );


                if ($text === '') {
                    continue;
                }


                $parts[] =
                    $text;
            }
        }


        if (empty($parts)) {
            continue;
        }


        /*
         * 줄바꿈을 유지해야
         * 여러 줄짜리 선택지도 비교적 자연스럽게 합쳐짐.
         */
        $fullText =
            implode(
                "\n",
                $parts
            );


        /*
         * 보기 번호 앞뒤 공백 정리
         */
        $fullText =
            preg_replace(
                '/\s*([①②③④])\s*/u',
                "\n$1 ",
                $fullText
            );


        if ($fullText === null) {
            continue;
        }


        /*
         * ① ~ ④ 각각의 내용을 분리.
         *
         * (?=②|③|④|$) 방식으로
         * 다음 보기 직전까지 가져옴.
         */
        preg_match(
            '/①\s*(.*?)\s*(?=②)/su',
            $fullText,
            $choice1Match
        );

        preg_match(
            '/②\s*(.*?)\s*(?=③)/su',
            $fullText,
            $choice2Match
        );

        preg_match(
            '/③\s*(.*?)\s*(?=④)/su',
            $fullText,
            $choice3Match
        );

        preg_match(
            '/④\s*(.*)$/su',
            $fullText,
            $choice4Match
        );


        if (
            !isset(
                $choice1Match[1],
                $choice2Match[1],
                $choice3Match[1],
                $choice4Match[1]
            )
        ) {
            continue;
        }


        $choices = [

            1 =>
                cleanChoiceText(
                    $choice1Match[1]
                ),

            2 =>
                cleanChoiceText(
                    $choice2Match[1]
                ),

            3 =>
                cleanChoiceText(
                    $choice3Match[1]
                ),

            4 =>
                cleanChoiceText(
                    $choice4Match[1]
                ),
        ];


        /*
         * 비어 있는 보기가 하나라도 있으면 실패 처리
         */
        if (
            $choices[1] === ''
            ||
            $choices[2] === ''
            ||
            $choices[3] === ''
            ||
            $choices[4] === ''
        ) {
            continue;
        }


        $result[
            $questionNumber
        ] =
            $choices;
    }


    ksort(
        $result
    );

    return $result;
}
function cleanChoiceText(
    string $text
): string {

    /*
     * 줄바꿈/여러 공백을 한 칸으로
     */
    $text =
        preg_replace(
            '/\s+/u',
            ' ',
            $text
        );


    if ($text === null) {
        return '';
    }


    $text =
        trim(
            $text
        );


    /*
     * 혹시 문제 번호나 페이지 footer가 마지막에
     * 섞이는 경우 일부 방어.
     */
    $text =
        preg_replace(
            '/\s*-\s*\d+\s*-\s*$/u',
            '',
            $text
        );


    return trim(
        (string)$text
    );
}
/* =========================================
   문제 crop 영역 계산
========================================= */

function calculateQuestionRegions(
    array $pages,
    array $questions
): array {

    $regions = [];

    foreach (
        $questions
        as $number => $question
    ) {

        $pageNumber =
            $question['page'];

        $column =
            $question['column'];

        $page =
            $pages[$pageNumber];

        $pageWidth =
            $page['width'];

        $pageHeight =
            $page['height'];

        $middleX =
            $pageWidth / 2;


        /* -----------------------------
           현재 페이지 X 영역
        ----------------------------- */

        if ($column === 'left') {

            $xStart = 40.0;

            $xEnd =
                $middleX
                - 8.0;

        } else {

            $xStart =
                $middleX
                + 7.0;

            $xEnd =
                $pageWidth
                - 40.0;
        }


        $yStart =
            max(
                0.0,
                $question['y']
                - 10.0
            );


        /* -----------------------------
           같은 페이지 / 같은 칼럼
           다음 문제 찾기
        ----------------------------- */

        $nextSameColumnY = null;

        foreach (
            $questions
            as $nextNumber => $nextQuestion
        ) {

            if (
                $nextNumber
                === $number
            ) {
                continue;
            }

            if (
                $nextQuestion['page']
                !== $pageNumber
            ) {
                continue;
            }

            if (
                $nextQuestion['column']
                !== $column
            ) {
                continue;
            }

            if (
                $nextQuestion['y']
                <= $question['y']
            ) {
                continue;
            }

            if (
                $nextSameColumnY === null
                || $nextQuestion['y']
                < $nextSameColumnY
            ) {
                $nextSameColumnY =
                    $nextQuestion['y'];
            }
        }


        /* -----------------------------
           일반 문제
        ----------------------------- */

        if ($nextSameColumnY !== null) {

            $yEnd =
                $nextSameColumnY
                - 5.0;

        } else {

            $yEnd =
                $pageHeight
                - 48.0;
        }


        if ($yEnd > $yStart) {

            $regions[$number][] = [
                'page' =>
                    $pageNumber,

                'column' =>
                    $column,

                'x' =>
                    $xStart,

                'y' =>
                    $yStart,

                'width' =>
                    $xEnd
                    - $xStart,

                'height' =>
                    $yEnd
                    - $yStart,
            ];
        }


        /* =====================================
           다음 페이지로 이어지는 문제 탐지
        ===================================== */

        $nextNumber =
            $number + 1;

        if (
            !isset(
                $questions[$nextNumber]
            )
        ) {
            continue;
        }

        $nextQuestion =
            $questions[$nextNumber];


        /*
         * 다음 문제 자체가 다음 페이지에 있어야 함.
         */
        if (
            $nextQuestion['page']
            !== $pageNumber + 1
        ) {
            continue;
        }


        /*
         * 다음 페이지의 첫 칼럼에서 시작하는 경우만
         * cross-page 후보.
         */
        if (
            $nextQuestion['column']
            !== 'left'
        ) {
            continue;
        }


        $nextPage =
            $pages[
                $nextQuestion['page']
            ];

        $nextMiddleX =
            $nextPage['width']
            / 2;


        /*
         * 다음 페이지 상단에서
         * 다음 문제 시작 전까지 실제 내용이 있는지 확인.
         *
         * y < 55 정도는 제목/회차 header로 보고 제외.
         */
        $continuationLines = [];

        foreach (
            $nextPage['lines']
            as $line
        ) {

            if (
                $line['xMin']
                >= $nextMiddleX
            ) {
                continue;
            }

            if (
                $line['yMin']
                < 55.0
            ) {
                continue;
            }

            if (
                $line['yMin']
                >= (
                    $nextQuestion['y']
                    - 4.0
                )
            ) {
                continue;
            }

            $text =
                normalizeSpaces(
                    $line['text']
                );

            if ($text === '') {
                continue;
            }

            /*
             * 페이지 번호 같은 잡음 방지
             */
            if (
                preg_match(
                    '/^-\s*\d+\s*-$/u',
                    $text
                )
            ) {
                continue;
            }

            /*
             * 단순 회차 header 방지
             */
            if (
                preg_match(
                    '/^\d+\s*회$/u',
                    $text
                )
            ) {
                continue;
            }

            $continuationLines[] =
                $line;
        }


        /*
         * 실제 내용이 없다면
         * 페이지 넘김 문제가 아님.
         */
        if (
            empty(
                $continuationLines
            )
        ) {
            continue;
        }


        /*
         * 이어지는 내용 중 가장 위의 Y
         */
        $continuationY =
            min(
                array_column(
                    $continuationLines,
                    'yMin'
                )
            );


        /*
         * 다음 페이지 왼쪽 칼럼 crop
         */
        $secondXStart =
            40.0;

        $secondXEnd =
            $nextMiddleX
            - 8.0;

        $secondYStart =
            max(
                55.0,
                $continuationY
                - 8.0
            );

        $secondYEnd =
            $nextQuestion['y']
            - 5.0;


        if (
            $secondYEnd
            > $secondYStart
        ) {

            $regions[$number][] = [
                'page' =>
                    $nextQuestion['page'],

                'column' =>
                    'left',

                'x' =>
                    $secondXStart,

                'y' =>
                    $secondYStart,

                'width' =>
                    $secondXEnd
                    - $secondXStart,

                'height' =>
                    $secondYEnd
                    - $secondYStart,

                'continuation' =>
                    true,
            ];
        }
    }


    ksort(
        $regions
    );

    return $regions;
}


/* =========================================
   실제 PNG 렌더링
========================================= */

function renderQuestionCrop(
    string $pdftoppm,
    string $pdfPath,
    string $outputPath,
    array $region,
    int $dpi,
    float $pixelScale
): bool {

    $page =
        (int) $region['page'];

    /*
     * PDF point → rendered pixel
     */

    $x =
        max(
            0,
            (int) floor(
                $region['x']
                * $pixelScale
            )
        );

    $y =
        max(
            0,
            (int) floor(
                $region['y']
                * $pixelScale
            )
        );

    $width =
        max(
            1,
            (int) ceil(
                $region['width']
                * $pixelScale
            )
        );

    $height =
        max(
            1,
            (int) ceil(
                $region['height']
                * $pixelScale
            )
        );


    /*
     * pdftoppm은 출력 확장자를 자동으로 붙임.
     */
    $outputBase =
        preg_replace(
            '/\.png$/i',
            '',
            $outputPath
        );

    if (
        $outputBase === null
    ) {
        return false;
    }


    $command =
        escapeshellcmd(
            $pdftoppm
        )
        . ' -f '
        . $page
        . ' -l '
        . $page
        . ' -singlefile'
        . ' -png'
        . ' -r '
        . $dpi
        . ' -x '
        . $x
        . ' -y '
        . $y
        . ' -W '
        . $width
        . ' -H '
        . $height
        . ' '
        . escapeshellarg(
            $pdfPath
        )
        . ' '
        . escapeshellarg(
            $outputBase
        )
        . ' 2>&1';

    exec(
        $command,
        $output,
        $exitCode
    );

    return (
        $exitCode === 0
        && is_file(
            $outputPath
        )
        && filesize(
            $outputPath
        ) > 0
    );
}


/* =========================================
   Utility
========================================= */

function normalizeSpaces(
    string $text
): string {

    $text =
        preg_replace(
            '/[\x{00A0}\t ]+/u',
            ' ',
            $text
        );

    return trim(
        (string) $text
    );
}


function cleanupTempFiles(
    string ...$files
): void {

    foreach (
        $files
        as $file
    ) {

        if (
            is_file(
                $file
            )
        ) {
            @unlink(
                $file
            );
        }
    }
}