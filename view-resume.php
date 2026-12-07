
<?php

require_once __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();

if (!$user) {
    header('Location: login.php');
    exit;
}

$resumeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$resumeId) {
    header('Location: resumes.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT id, title, template, content, created_at, updated_at
     FROM resumes
     WHERE id = ? AND user_id = ?
     LIMIT 1"
);

$stmt->execute([$resumeId, $user['id']]);

$resume = $stmt->fetch();

if (!$resume) {
    http_response_code(404);
    exit('Resume not found.');
}

$data = json_decode($resume['content'] ?? '', true);

if (!is_array($data)) {
    $data = [];
}

/*
|--------------------------------------------------------------------------
| Resume template configuration
|--------------------------------------------------------------------------
*/

$templates = [
    'professional' => [
        'name' => 'Professional',
        'primary' => '174EA6',
        'text' => '202124',
        'muted' => '5F6368',
        'font' => 'Arial',
        'title_size' => '36'
    ],

    'modern' => [
        'name' => 'Modern',
        'primary' => '2563EB',
        'text' => '172033',
        'muted' => '64748B',
        'font' => 'Arial',
        'title_size' => '38'
    ],

    'minimal' => [
        'name' => 'Minimal',
        'primary' => '111827',
        'text' => '111827',
        'muted' => '555555',
        'font' => 'Arial',
        'title_size' => '34'
    ],

    'executive' => [
        'name' => 'Executive',
        'primary' => '344054',
        'text' => '182230',
        'muted' => '667085',
        'font' => 'Georgia',
        'title_size' => '38'
    ],

    'creative' => [
        'name' => 'Creative',
        'primary' => '7C3AED',
        'text' => '2D1B4E',
        'muted' => '6B5B80',
        'font' => 'Arial',
        'title_size' => '38'
    ]
];

$templateKey = $resume['template'] ?? 'professional';

if (!isset($templates[$templateKey])) {
    $templateKey = 'professional';
}

$theme = $templates[$templateKey];

/*
|--------------------------------------------------------------------------
| Helper functions
|--------------------------------------------------------------------------
*/

function resume_value(array $data, string $key): string
{
    return htmlspecialchars(
        (string) ($data[$key] ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function docx_escape(string $text): string
{
    return htmlspecialchars(
        $text,
        ENT_XML1 | ENT_QUOTES,
        'UTF-8'
    );
}

function docx_paragraph(string $text, string $style = ''): string
{
    $styleXml = $style !== ''
        ? '<w:pPr><w:pStyle w:val="' . $style . '"/></w:pPr>'
        : '';

    $lines = preg_split('/\r\n|\r|\n/', $text);
    $content = '';

    foreach ($lines as $line) {
        if ($line === '') {
            $content .= '<w:r><w:br/></w:r>';
            continue;
        }

        $content .= '<w:r><w:t xml:space="preserve">'
            . docx_escape($line)
            . '</w:t></w:r>';
    }

    return '<w:p>' . $styleXml . $content . '</w:p>';
}

/*
|--------------------------------------------------------------------------
| Download Word document
|--------------------------------------------------------------------------
*/

if (isset($_GET['download']) && $_GET['download'] === 'word') {

    if (!class_exists('ZipArchive')) {
        http_response_code(500);
        exit('Word download requires the PHP ZIP extension. Enable php_zip in XAMPP.');
    }

    $fullName = trim((string) ($data['full_name'] ?? 'My Resume'));
    $professionalTitle = trim((string) ($data['professional_title'] ?? ''));
    $email = trim((string) ($data['email'] ?? ''));
    $phone = trim((string) ($data['phone'] ?? ''));
    $location = trim((string) ($data['location'] ?? ''));

    $contactDetails = array_filter([
        $email,
        $phone,
        $location
    ]);

    $sections = [
        'Professional Summary' => trim((string) ($data['summary'] ?? '')),
        'Work Experience' => trim((string) ($data['experience'] ?? '')),
        'Education' => trim((string) ($data['education'] ?? '')),
        'Skills' => trim((string) ($data['skills'] ?? ''))
    ];

    $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';

    $documentXml .= '
    <w:document
        xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
        <w:body>';

    $documentXml .= docx_paragraph(
        $fullName !== '' ? $fullName : 'My Resume',
        'Title'
    );

    if ($professionalTitle !== '') {
        $documentXml .= docx_paragraph($professionalTitle, 'Subtitle');
    }

    if (!empty($contactDetails)) {
        $documentXml .= docx_paragraph(
            implode(' | ', $contactDetails),
            'Contact'
        );
    }

    $documentXml .= docx_paragraph('', '');

    foreach ($sections as $heading => $content) {

        if ($content === '') {
            continue;
        }

        $documentXml .= docx_paragraph($heading, 'Heading1');

        $lines = preg_split('/\r\n|\r|\n/', $content);

        foreach ($lines as $line) {
            $documentXml .= docx_paragraph($line);
        }

        $documentXml .= docx_paragraph('', '');
    }

    $documentXml .= '
        <w:sectPr>
            <w:pgSz w:w="11906" w:h="16838"/>
            <w:pgMar
                w:top="850"
                w:right="1000"
                w:bottom="850"
                w:left="1000"
                w:header="500"
                w:footer="500"
                w:gutter="0"/>
        </w:sectPr>
        </w:body>
    </w:document>';

    $font = docx_escape($theme['font']);
    $primary = $theme['primary'];
    $textColor = $theme['text'];
    $muted = $theme['muted'];
    $titleSize = $theme['title_size'];

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';

    $stylesXml .= '
    <w:styles
        xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">

        <w:docDefaults>
            <w:rPrDefault>
                <w:rPr>
                    <w:rFonts w:ascii="' . $font . '" w:hAnsi="' . $font . '"/>
                    <w:sz w:val="21"/>
                    <w:color w:val="' . $textColor . '"/>
                </w:rPr>
            </w:rPrDefault>
        </w:docDefaults>

        <w:style w:type="paragraph" w:default="1" w:styleId="Normal">
            <w:name w:val="Normal"/>
            <w:rPr>
                <w:rFonts w:ascii="' . $font . '" w:hAnsi="' . $font . '"/>
            </w:rPr>
            <w:pPr>
                <w:spacing w:after="120" w:line="300"/>
            </w:pPr>
        </w:style>

        <w:style w:type="paragraph" w:styleId="Title">
            <w:name w:val="Title"/>
            <w:rPr>
                <w:rFonts w:ascii="' . $font . '" w:hAnsi="' . $font . '"/>
                <w:b/>
                <w:sz w:val="' . $titleSize . '"/>
                <w:color w:val="' . $textColor . '"/>
            </w:rPr>
            <w:pPr>
                <w:spacing w:after="100"/>
            </w:pPr>
        </w:style>

        <w:style w:type="paragraph" w:styleId="Subtitle">
            <w:name w:val="Subtitle"/>
            <w:rPr>
                <w:rFonts w:ascii="' . $font . '" w:hAnsi="' . $font . '"/>
                <w:b/>
                <w:sz w:val="24"/>
                <w:color w:val="' . $primary . '"/>
            </w:rPr>
            <w:pPr>
                <w:spacing w:after="100"/>
            </w:pPr>
        </w:style>

        <w:style w:type="paragraph" w:styleId="Contact">
            <w:name w:val="Contact"/>
            <w:rPr>
                <w:rFonts w:ascii="' . $font . '" w:hAnsi="' . $font . '"/>
                <w:sz w:val="19"/>
                <w:color w:val="' . $muted . '"/>
            </w:rPr>
            <w:pPr>
                <w:spacing w:after="250"/>
            </w:pPr>
        </w:style>

        <w:style w:type="paragraph" w:styleId="Heading1">
            <w:name w:val="Heading 1"/>
            <w:rPr>
                <w:rFonts w:ascii="' . $font . '" w:hAnsi="' . $font . '"/>
                <w:b/>
                <w:sz w:val="23"/>
                <w:color w:val="' . $primary . '"/>
            </w:rPr>
            <w:pPr>
                <w:spacing w:before="250" w:after="100"/>
                <w:keepNext/>
                <w:pBdr>
                    <w:bottom w:val="single" w:sz="4" w:space="5" w:color="' . $primary . '"/>
                </w:pBdr>
            </w:pPr>
        </w:style>

    </w:styles>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';

    $contentTypes .= '
    <Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
        <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
        <Default Extension="xml" ContentType="application/xml"/>
        <Override PartName="/word/document.xml"
            ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
        <Override PartName="/word/styles.xml"
            ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>
    </Types>';

    $relationships = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';

    $relationships .= '
    <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
        <Relationship
            Id="rId1"
            Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument"
            Target="word/document.xml"/>
    </Relationships>';

    $documentRelationships = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';

    $documentRelationships .= '
    <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
        <Relationship
            Id="rId1"
            Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles"
            Target="styles.xml"/>
    </Relationships>';

    $temporaryFile = tempnam(sys_get_temp_dir(), 'hireva_');

    $zip = new ZipArchive();

    if ($zip->open($temporaryFile, ZipArchive::OVERWRITE) !== true) {
        @unlink($temporaryFile);
        http_response_code(500);
        exit('Could not create the Word document.');
    }

    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $relationships);
    $zip->addFromString('word/document.xml', $documentXml);
    $zip->addFromString('word/styles.xml', $stylesXml);
    $zip->addFromString('word/_rels/document.xml.rels', $documentRelationships);

    $zip->close();

    $safeName = preg_replace(
        '/[^A-Za-z0-9_-]/',
        '_',
        $fullName !== '' ? $fullName : 'My_Resume'
    );

    $filename = $safeName . '_Resume.docx';

    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($temporaryFile));
    header('Cache-Control: no-store, no-cache, must-revalidate');

    readfile($temporaryFile);

    @unlink($temporaryFile);
    exit;
}

/*
|--------------------------------------------------------------------------
| Prepare copy-ready resume text
|--------------------------------------------------------------------------
*/

$copyText = [];

$copyText[] = trim((string) ($data['full_name'] ?? ''));

if (!empty($data['professional_title'])) {
    $copyText[] = trim((string) $data['professional_title']);
}

$contactDetails = array_filter([
    trim((string) ($data['email'] ?? '')),
    trim((string) ($data['phone'] ?? '')),
    trim((string) ($data['location'] ?? ''))
]);

if (!empty($contactDetails)) {
    $copyText[] = implode(' | ', $contactDetails);
}

$copyText[] = '';

$copySections = [
    'PROFESSIONAL SUMMARY' => 'summary',
    'WORK EXPERIENCE' => 'experience',
    'EDUCATION' => 'education',
    'SKILLS' => 'skills'
];

foreach ($copySections as $heading => $key) {

    $content = trim((string) ($data[$key] ?? ''));

    if ($content === '') {
        continue;
    }

    $copyText[] = $heading;
    $copyText[] = $content;
    $copyText[] = '';
}

$copyReadyText = trim(implode("\n", $copyText));

$resumeTitle = resume_value(['title' => $resume['title']], 'title');

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $resumeTitle ?> | Hireva</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Space Grotesk', sans-serif;
            background: #f6f8fc;
            color: #202124;
        }

        .resume-paper {
            background: white;
            width: 100%;
            max-width: 850px;
            min-height: 1050px;
            margin: 0 auto;
            padding: 65px 70px;
            box-shadow: 0 2px 8px rgba(60, 64, 67, 0.12);
            border: 1px solid #e5e7eb;
            font-family: <?= json_encode($theme['font']) ?>, sans-serif;
            color: #<?= $theme['text'] ?>;
        }

        .resume-paper .resume-name {
            color: #<?= $theme['text'] ?>;
        }

        .resume-paper .resume-title {
            color: #<?= $theme['primary'] ?>;
        }

        .resume-paper .resume-heading {
            color: #<?= $theme['primary'] ?>;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 13px;
        }

        .resume-paper .resume-content {
            font-size: 13px;
            line-height: 1.9;
            color: #<?= $theme['muted'] ?>;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .resume-paper .resume-header {
            border-color: #<?= $theme['primary'] ?>;
        }

        .resume-paper .resume-footer {
            border-color: #e5e7eb;
        }

        /* Modern */
        .template-modern .resume-header {
            border-bottom-width: 4px;
        }

        .template-modern .resume-heading {
            letter-spacing: 2px;
            border-bottom: 1px solid #dbeafe;
            padding-bottom: 8px;
        }

        /* Minimal */
        .template-minimal .resume-header {
            border-bottom: 1px solid #111827;
        }

        .template-minimal .resume-heading {
            letter-spacing: 1px;
            border-bottom: 1px solid #d1d5db;
            padding-bottom: 8px;
        }

        .template-minimal .resume-title {
            color: #111827;
        }

        /* Executive */
        .template-executive .resume-header {
            border-bottom: 3px double #344054;
        }

        .template-executive .resume-name {
            font-family: Georgia, serif;
            letter-spacing: 0.5px;
        }

        .template-executive .resume-heading {
            font-family: Georgia, serif;
            letter-spacing: 1.2px;
            border-bottom: 1px solid #d0d5dd;
            padding-bottom: 8px;
        }

        /* Creative */
        .template-creative .resume-header {
            border-bottom: 4px solid #7c3aed;
            background: #faf7ff;
            padding: 24px;
            border-radius: 12px;
        }

        .template-creative .resume-heading {
            display: inline-block;
            background: #f3e8ff;
            padding: 7px 12px;
            border-radius: 5px;
            letter-spacing: 1px;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 12px 20px;
            margin-right: 12px;
            border-radius: 0 25px 25px 0;
            color: #5f6368;
            font-size: 14px;
            font-weight: 500;
        }

        .sidebar-link:hover {
            background: #f1f3f4;
        }

        @media (max-width: 1023px) {
            .sidebar {
                display: none;
            }

            .sidebar.mobile-open {
                display: flex;
                position: fixed;
                z-index: 50;
                top: 65px;
                bottom: 0;
                left: 0;
                width: 270px;
                box-shadow: 5px 0 20px rgba(0,0,0,0.08);
            }
        }

        @media (max-width: 640px) {
            .resume-paper {
                padding: 30px 22px;
                min-height: auto;
            }

            .template-creative .resume-header {
                padding: 15px;
            }
        }

        @media print {
            @page {
                size: A4;
                margin: 15mm;
            }

            html, body {
                background: white !important;
                color: #202124 !important;
                margin: 0 !important;
                padding: 0 !important;
                font-family: Arial, sans-serif !important;
            }

            .no-print {
                display: none !important;
            }

            main {
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }

            .resume-paper {
                width: 100% !important;
                max-width: 100% !important;
                min-height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border: none !important;
            }

            .resume-heading,
            .resume-title {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            section {
                break-inside: avoid;
            }

            a {
                color: inherit !important;
                text-decoration: none !important;
            }
        }
    </style>
</head>

<body class="min-h-screen">

<div class="min-h-screen flex">

    <!-- Sidebar -->
    <aside id="sidebar" class="sidebar w-64 bg-[#f6f8fc] flex-col shrink-0 no-print">

        <div class="h-20 flex items-center px-7">
            <a href="dashboard.php" class="text-2xl font-bold tracking-tight">
                Hireva<span class="text-blue-600">.</span>
            </a>
        </div>

        <div class="px-3 mb-7">
            <a href="create-resume.php"
               class="flex items-center gap-3 bg-[#c2e7ff] text-[#001d35] rounded-2xl px-5 py-4 font-semibold text-sm">
                <span class="text-xl">+</span>
                Create Resume
            </a>
        </div>

        <nav class="flex-1 space-y-1">

            <a href="dashboard.php" class="sidebar-link">
                <span>▦</span>
                Dashboard
            </a>

            <a href="resumes.php" class="sidebar-link">
                <span>▤</span>
                My Resumes
            </a>

            <a href="resume-checker.php" class="sidebar-link">
                <span>✓</span>
                Resume Checker
            </a>

            <a href="analysis-history.php" class="sidebar-link">
                <span>◷</span>
                Analysis History
            </a>

            <a href="subscription.php" class="sidebar-link">
                <span>◇</span>
                Subscription
            </a>

        </nav>

        <div class="pb-6">
            <a href="logout.php" class="sidebar-link">
                <span>↪</span>
                Sign out
            </a>
        </div>

    </aside>

    <!-- Main content -->
    <main class="flex-1 min-w-0">

        <!-- Topbar -->
        <header class="no-print h-20 bg-[#f6f8fc] flex items-center gap-4 px-4 md:px-7 sticky top-0 z-30">

            <button onclick="toggleSidebar()"
                    class="w-11 h-11 rounded-full hover:bg-gray-200 flex items-center justify-center text-xl"
                    aria-label="Toggle navigation">
                ☰
            </button>

            <a href="dashboard.php" class="text-xl font-bold lg:hidden">
                Hireva<span class="text-blue-600">.</span>
            </a>

            <div class="flex-1 max-w-2xl">
                <div class="flex items-center bg-[#e9eef6] rounded-full px-5 h-12">
                    <span class="text-gray-500 mr-3">▤</span>
                    <span class="text-sm text-gray-600 truncate">
                        <?= $resumeTitle ?>
                    </span>
                </div>
            </div>

            <div class="w-10 h-10 rounded-full bg-[#d3e3fd] text-[#174ea6] flex items-center justify-center font-bold">
                <?= resume_value(['name' => strtoupper(substr($user['name'] ?? 'U', 0, 1))], 'name') ?>
            </div>

        </header>

        <div class="max-w-6xl mx-auto px-4 md:px-8 py-8">

            <!-- Preview heading -->
            <div class="no-print flex flex-col md:flex-row md:items-center md:justify-between gap-5 mb-8">

                <div>
                    <p class="text-sm text-gray-500 mb-2">
                        Workspace / My Resumes / Preview
                    </p>

                    <h1 class="text-2xl md:text-3xl font-bold mb-2">
                        Resume Preview
                    </h1>

                    <p class="text-sm text-gray-500">
                        Review, copy or download your professional resume.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">

                    <a href="resumes.php"
                       class="px-5 py-3 bg-white border border-gray-200 rounded-full text-sm font-semibold hover:bg-gray-50">
                        Back to Resumes
                    </a>

                    <a href="edit-resume.php?id=<?= (int) $resume['id'] ?>"
                       class="px-5 py-3 bg-white border border-gray-200 rounded-full text-sm font-semibold hover:bg-gray-50">
                        Edit Resume
                    </a>

                </div>

            </div>

            <!-- Download options -->
            <div class="no-print max-w-[850px] mx-auto mb-6 bg-white border border-gray-200 rounded-2xl p-5">

                <h2 class="font-bold text-lg mb-1">
                    Download your resume
                </h2>

                <p class="text-sm text-gray-500 mb-5">
                    Your selected style is <strong><?= htmlspecialchars($theme['name']) ?></strong>.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    <button type="button"
                            onclick="copyResume()"
                            class="flex items-center gap-4 p-4 text-left border border-gray-200 rounded-xl hover:border-blue-400 hover:bg-blue-50 transition">

                        <span class="w-12 h-12 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center text-xl font-bold">
                            C
                        </span>

                        <span>
                            <span class="block font-semibold text-gray-900">
                                Copy Resume
                            </span>

                            <span class="block text-xs text-gray-500 mt-1">
                                Copy and paste into Word or email
                            </span>
                        </span>

                    </button>

                    <a href="view-resume.php?id=<?= (int) $resume['id'] ?>&download=word"
                       class="flex items-center gap-4 p-4 border border-gray-200 rounded-xl hover:border-blue-400 hover:bg-blue-50 transition">

                        <span class="w-12 h-12 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center text-xl font-bold">
                            W
                        </span>

                        <span>
                            <span class="block font-semibold text-gray-900">
                                Download Word
                            </span>

                            <span class="block text-xs text-gray-500 mt-1">
                                Download editable .docx document
                            </span>
                        </span>

                    </a>

                </div>

                <p id="copyStatus" class="hidden text-sm text-green-700 mt-4 font-semibold">
                    Resume copied successfully.
                </p>

            </div>

            <!-- Document information -->
            <div class="no-print max-w-[850px] mx-auto mb-4 flex items-center justify-between">

                <div>
                    <p class="text-sm font-semibold text-gray-700">
                        <?= $resumeTitle ?>
                    </p>

                    <p class="text-xs text-gray-500 mt-1">
                        <?= htmlspecialchars($theme['name']) ?> template,
                        Last updated <?= date('d M Y', strtotime($resume['updated_at'])) ?>
                    </p>
                </div>

                <span class="text-xs bg-green-50 text-green-700 px-3 py-2 rounded-full font-semibold">
                    Saved
                </span>

            </div>

            <!-- Resume document -->
            <article
                class="resume-paper template-<?= htmlspecialchars($templateKey) ?>"
                id="resumePreview">

                <header class="resume-header border-b-2 pb-7 mb-8">

                    <h1 class="resume-name text-3xl md:text-4xl font-bold mb-3">
                        <?= resume_value($data, 'full_name') ?>
                    </h1>

                    <?php if (!empty($data['professional_title'])): ?>
                        <p class="resume-title text-lg font-semibold mb-4">
                            <?= resume_value($data, 'professional_title') ?>
                        </p>
                    <?php endif; ?>

                    <div class="flex flex-wrap gap-x-5 gap-y-2 text-xs text-gray-600">

                        <?php if (!empty($data['email'])): ?>
                            <span><?= resume_value($data, 'email') ?></span>
                        <?php endif; ?>

                        <?php if (!empty($data['phone'])): ?>
                            <span><?= resume_value($data, 'phone') ?></span>
                        <?php endif; ?>

                        <?php if (!empty($data['location'])): ?>
                            <span><?= resume_value($data, 'location') ?></span>
                        <?php endif; ?>

                    </div>

                </header>

                <?php if (!empty($data['summary'])): ?>
                    <section class="mb-8">
                        <h2 class="resume-heading">Professional Summary</h2>
                        <div class="resume-content"><?= resume_value($data, 'summary') ?></div>
                    </section>
                <?php endif; ?>

                <?php if (!empty($data['experience'])): ?>
                    <section class="mb-8">
                        <h2 class="resume-heading">Work Experience</h2>
                        <div class="resume-content"><?= resume_value($data, 'experience') ?></div>
                    </section>
                <?php endif; ?>

                <?php if (!empty($data['education'])): ?>
                    <section class="mb-8">
                        <h2 class="resume-heading">Education</h2>
                        <div class="resume-content"><?= resume_value($data, 'education') ?></div>
                    </section>
                <?php endif; ?>

                <?php if (!empty($data['skills'])): ?>
                    <section class="mb-8">
                        <h2 class="resume-heading">Skills</h2>
                        <div class="resume-content"><?= resume_value($data, 'skills') ?></div>
                    </section>
                <?php endif; ?>

                <footer class="resume-footer border-t pt-5 mt-12 text-xs text-gray-400">
                    Created with Hireva
                </footer>

            </article>

            <!-- Bottom actions -->
            <div class="no-print max-w-[850px] mx-auto mt-7 flex flex-wrap justify-between gap-3">

                <a href="resumes.php"
                   class="text-sm font-semibold text-gray-600 hover:text-blue-600">
                    Back to My Resumes
                </a>

                <div class="flex flex-wrap gap-4">

                    <a href="edit-resume.php?id=<?= (int) $resume['id'] ?>"
                       class="text-sm font-semibold text-blue-700 hover:underline">
                        Edit this resume
                    </a>

                    <button onclick="window.print()"
                            class="text-sm font-semibold text-blue-700 hover:underline">
                        Print / Save PDF
                    </button>

                </div>

            </div>

        </div>

    </main>

</div>

<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('mobile-open');
    }

    async function copyResume() {
        const resumeText = <?= json_encode(
            $copyReadyText,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        ) ?>;

        const status = document.getElementById('copyStatus');

        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(resumeText);
            } else {
                const textarea = document.createElement('textarea');

                textarea.value = resumeText;
                textarea.style.position = 'fixed';
                textarea.style.opacity = '0';

                document.body.appendChild(textarea);
                textarea.select();

                const successful = document.execCommand('copy');

                document.body.removeChild(textarea);

                if (!successful) {
                    throw new Error('Copy failed');
                }
            }

            status.textContent = 'Resume copied successfully. You can now paste it into Word or another document.';
            status.classList.remove('hidden');

        } catch (error) {
            status.textContent = 'Unable to copy automatically. Please try again or use the Word download.';
            status.classList.remove('hidden');
            status.classList.remove('text-green-700');
            status.classList.add('text-red-600');
        }
    }
</script>

</body>
</html>
