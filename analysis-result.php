
<?php

require_once __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();

$analysisId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$analysisId) {
    header('Location: analysis-history.php');
    exit;
}

// Fetch the analysis and its associated resume.
$stmt = $pdo->prepare(
    "SELECT
        ra.*,
        r.title AS resume_title
     FROM resume_analyses ra
     LEFT JOIN resumes r ON ra.resume_id = r.id
     WHERE ra.id = ? AND ra.user_id = ?
     LIMIT 1"
);

$stmt->execute([$analysisId, $user['id']]);
$analysis = $stmt->fetch();

if (!$analysis) {
    http_response_code(404);
    die('Analysis not found.');
}

// Decode saved JSON data.
$matchedKeywords = json_decode($analysis['matched_keywords'] ?? '[]', true);
$missingKeywords = json_decode($analysis['missing_keywords'] ?? '[]', true);
$improvementTips = json_decode($analysis['improvement_tips'] ?? '[]', true);

$matchedKeywords = is_array($matchedKeywords) ? $matchedKeywords : [];
$missingKeywords = is_array($missingKeywords) ? $missingKeywords : [];
$improvementTips = is_array($improvementTips) ? $improvementTips : [];

$score = max(0, min(100, (int) $analysis['overall_score']));

function result_escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if ($score >= 75) {
    $scoreLabel = 'Strong Match';
    $scoreDescription = 'Your resume contains many of the keywords identified in the job description.';
    $scoreStroke = '#16a34a';
} elseif ($score >= 50) {
    $scoreLabel = 'Moderate Match';
    $scoreDescription = 'Your resume has some relevant keywords, but there are areas you can improve.';
    $scoreStroke = '#d97706';
} else {
    $scoreLabel = 'Needs Improvement';
    $scoreDescription = 'Your resume is missing several keywords found in the job description.';
    $scoreStroke = '#dc2626';
}

$totalKeywords = count($matchedKeywords) + count($missingKeywords);

$resumeId = (int) ($analysis['resume_id'] ?? 0);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Analysis Results | Hireva</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            background: #f6f8fc;
            color: #202124;
            font-family: 'Space Grotesk', sans-serif;
        }

        .topbar {
            height: 72px;
            background: #f6f8fc;
        }

        .sidebar {
            width: 260px;
            height: calc(100vh - 72px);
            position: fixed;
            top: 72px;
            left: 0;
            background: #f6f8fc;
            padding: 20px 14px;
            overflow-y: auto;
            transition: width 0.25s ease, transform 0.25s ease;
            z-index: 40;
        }

        .main-content {
            margin-left: 260px;
            transition: margin-left 0.25s ease;
        }

        body.sidebar-collapsed .sidebar {
            width: 82px;
        }

        body.sidebar-collapsed .main-content {
            margin-left: 82px;
        }

        body.sidebar-collapsed .nav-label,
        body.sidebar-collapsed .sidebar-heading,
        body.sidebar-collapsed .sidebar-action-text {
            display: none;
        }

        body.sidebar-collapsed .nav-link {
            justify-content: center;
            padding-left: 10px;
            padding-right: 10px;
        }

        body.sidebar-collapsed .sidebar-action {
            justify-content: center;
            padding-left: 10px;
            padding-right: 10px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 11px 16px;
            border-radius: 0 24px 24px 0;
            color: #444746;
            font-size: 14px;
            font-weight: 500;
            transition: 0.2s;
        }

        .nav-link:hover {
            background: #e9eef6;
        }

        .nav-link.active {
            background: #d3e3fd;
            color: #001d35;
            font-weight: 600;
        }

        .search-box {
            background: #e9eef6;
            border-radius: 30px;
        }

        .search-box:focus-within {
            background: white;
            box-shadow: 0 1px 5px rgba(60, 64, 67, 0.2);
        }

        .card {
            background: white;
            border: 1px solid #e8eaed;
            border-radius: 18px;
        }

        .primary-btn {
            background: #c2e7ff;
            color: #001d35;
            border-radius: 25px;
            font-weight: 600;
            transition: 0.2s;
        }

        .primary-btn:hover {
            background: #a8d8f5;
        }

        .secondary-btn {
            background: white;
            border: 1px solid #dadce0;
            border-radius: 25px;
            color: #3c4043;
            font-weight: 600;
            transition: 0.2s;
        }

        .secondary-btn:hover {
            background: #f8fafd;
        }

        .keyword-tag {
            overflow-wrap: anywhere;
        }

        @media (max-width: 767px) {
            .sidebar {
                transform: translateX(-100%);
                width: 260px;
                height: calc(100vh - 72px);
            }

            body.mobile-sidebar-open .sidebar {
                transform: translateX(0);
            }

            .main-content,
            body.sidebar-collapsed .main-content {
                margin-left: 0;
            }

            body.sidebar-collapsed .sidebar {
                width: 260px;
            }

            body.sidebar-collapsed .nav-label,
            body.sidebar-collapsed .sidebar-heading,
            body.sidebar-collapsed .sidebar-action-text {
                display: inline;
            }

            body.sidebar-collapsed .nav-link {
                justify-content: flex-start;
                padding-left: 16px;
                padding-right: 16px;
            }

            body.sidebar-collapsed .sidebar-action {
                justify-content: flex-start;
            }
        }

        @media print {
            .topbar,
            .sidebar,
            .no-print {
                display: none !important;
            }

            .main-content {
                margin: 0 !important;
            }

            body {
                background: white;
            }

            main {
                padding: 0 !important;
            }

            .card {
                break-inside: avoid;
                box-shadow: none !important;
            }

            .print-full {
                max-width: 100% !important;
            }
        }
    </style>
</head>

<body>

<!-- Top Navigation -->
<header class="topbar fixed top-0 left-0 right-0 z-50 flex items-center px-4 md:px-6 gap-4">

    <button
        onclick="toggleSidebar()"
        class="w-10 h-10 rounded-full hover:bg-slate-200 flex items-center justify-center flex-shrink-0"
        aria-label="Toggle sidebar"
    >
        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
            <path d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
    </button>

    <a href="dashboard.php" class="flex items-center gap-2 flex-shrink-0">
        <div class="w-9 h-9 bg-blue-600 rounded-xl flex items-center justify-center text-white font-bold text-lg">
            H
        </div>
        <span class="text-xl font-bold tracking-tight">Hireva</span>
    </a>

    <div class="search-box flex items-center gap-3 px-5 py-3 max-w-2xl w-full ml-2 md:ml-8">

        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#5f6368" stroke-width="2" stroke-linecap="round">
            <circle cx="11" cy="11" r="8"/>
            <path d="m21 21-4.35-4.35"/>
        </svg>

        <input
            type="search"
            id="pageSearch"
            placeholder="Search this page..."
            class="bg-transparent outline-none w-full text-sm"
        >

    </div>

    <div class="ml-auto flex items-center gap-3">

        <div class="w-9 h-9 rounded-full bg-blue-600 text-white flex items-center justify-center font-bold">
            <?= result_escape(strtoupper(substr($user['name'] ?? 'U', 0, 1))) ?>
        </div>

    </div>

</header>


<!-- Sidebar -->
<aside class="sidebar">

    <a href="create-resume.php"
       class="sidebar-action primary-btn flex items-center gap-3 px-5 py-4 mb-7 shadow-sm">

        <span class="text-xl">+</span>
        <span class="sidebar-action-text text-sm">Create Resume</span>

    </a>

    <p class="sidebar-heading text-xs font-bold text-slate-400 uppercase tracking-wider px-4 mb-3">
        Workspace
    </p>

    <nav class="space-y-1">

        <a href="dashboard.php" class="nav-link">
            <span>⌂</span>
            <span class="nav-label">Dashboard</span>
        </a>

        <a href="resumes.php" class="nav-link">
            <span>▤</span>
            <span class="nav-label">My Resumes</span>
        </a>

        <a href="resume-checker.php" class="nav-link">
            <span>✓</span>
            <span class="nav-label">Resume Checker</span>
        </a>

        <a href="analysis-history.php" class="nav-link active">
            <span>◷</span>
            <span class="nav-label">Analysis History</span>
        </a>

        <a href="subscription.php" class="nav-link">
            <span>◇</span>
            <span class="nav-label">Subscription</span>
        </a>

    </nav>

    <div class="border-t border-slate-200 mt-8 pt-5">

        <a href="logout.php" class="nav-link text-red-600 hover:bg-red-50">
            <span>↪</span>
            <span class="nav-label">Sign out</span>
        </a>

    </div>

</aside>


<!-- Main Content -->
<main class="main-content pt-24 px-4 md:px-8 pb-12">

    <div class="max-w-6xl mx-auto print-full">

        <!-- Page Header -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5 mb-8 searchable-section">

            <div>
                <p class="text-sm font-semibold text-blue-700 mb-2">
                    RESUME ANALYSIS
                </p>

                <h1 class="text-3xl font-bold tracking-tight">
                    Your Analysis Results
                </h1>

                <p class="text-slate-500 mt-2">
                    Understand how your resume matches the job requirements.
                </p>
            </div>

            <div class="flex flex-wrap gap-3 no-print">

                <button
                    onclick="window.print()"
                    class="secondary-btn px-5 py-3 text-sm"
                >
                    Print Results
                </button>

                <a href="resume-checker.php"
                   class="primary-btn px-5 py-3 text-sm">
                    + New Analysis
                </a>

            </div>

        </div>


        <!-- Job Information -->
        <section class="card p-6 mb-6 searchable-section">

            <p class="text-sm text-slate-500">Analysis for</p>

            <h2 class="text-xl font-bold mt-1">
                <?= result_escape($analysis['job_title'] ?: 'Untitled Job') ?>
            </h2>

            <div class="flex flex-col sm:flex-row sm:flex-wrap gap-x-8 gap-y-2 mt-3 text-sm text-slate-500">

                <p>
                    Resume:
                    <span class="font-semibold text-slate-700">
                        <?= result_escape($analysis['resume_title'] ?: 'Saved Resume') ?>
                    </span>
                </p>

                <p>
                    Analyzed on:
                    <span class="font-semibold text-slate-700">
                        <?= result_escape(date('d M Y, h:i A', strtotime($analysis['created_at']))) ?>
                    </span>
                </p>

            </div>

        </section>


        <!-- Score and Statistics -->
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6 searchable-section">

            <!-- Match Score -->
            <div class="card lg:col-span-2 p-7">

                <div class="flex flex-col sm:flex-row sm:items-center gap-7">

                    <div class="relative w-40 h-40 flex-shrink-0 mx-auto sm:mx-0">

                        <svg viewBox="0 0 120 120" class="w-full h-full">

                            <circle
                                cx="60"
                                cy="60"
                                r="50"
                                fill="none"
                                stroke="#e8eaed"
                                stroke-width="10"
                            />

                            <circle
                                cx="60"
                                cy="60"
                                r="50"
                                fill="none"
                                stroke="<?= $scoreStroke ?>"
                                stroke-width="10"
                                stroke-linecap="round"
                                stroke-dasharray="<?= round(314.16 * $score / 100, 2) ?> 314.16"
                                transform="rotate(-90 60 60)"
                            />

                            <text
                                x="60"
                                y="57"
                                text-anchor="middle"
                                font-size="27"
                                font-weight="bold"
                                fill="#202124"
                            >
                                <?= $score ?>%
                            </text>

                            <text
                                x="60"
                                y="75"
                                text-anchor="middle"
                                font-size="9"
                                fill="#64748b"
                            >
                                MATCH SCORE
                            </text>

                        </svg>

                    </div>

                    <div class="text-center sm:text-left">

                        <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold
                            <?= $score >= 75
                                ? 'bg-green-50 text-green-700'
                                : ($score >= 50
                                    ? 'bg-amber-50 text-amber-700'
                                    : 'bg-red-50 text-red-700') ?>">

                            <?= result_escape($scoreLabel) ?>

                        </span>

                        <h2 class="text-2xl font-bold mt-3">
                            <?= $score ?>% Keyword Match
                        </h2>

                        <p class="text-slate-500 mt-2 leading-relaxed text-sm">
                            <?= result_escape($scoreDescription) ?>
                        </p>

                    </div>

                </div>

            </div>


            <!-- Keyword Statistics -->
            <div class="card p-6">

                <h3 class="font-bold text-lg mb-5">
                    Keyword Overview
                </h3>

                <div class="space-y-5">

                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-slate-500">Total keywords</p>
                            <p class="text-2xl font-bold mt-1"><?= $totalKeywords ?></p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center text-slate-600">
                            #
                        </div>
                    </div>

                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-slate-500">Matched keywords</p>
                            <p class="text-2xl font-bold text-green-600 mt-1">
                                <?= count($matchedKeywords) ?>
                            </p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-green-50 flex items-center justify-center text-green-600">
                            ✓
                        </div>
                    </div>

                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-slate-500">Missing keywords</p>
                            <p class="text-2xl font-bold text-red-600 mt-1">
                                <?= count($missingKeywords) ?>
                            </p>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-red-50 flex items-center justify-center text-red-600">
                            !
                        </div>
                    </div>

                </div>

            </div>

        </section>


        <!-- Matched and Missing Keywords -->
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6 searchable-section">

            <!-- Matched Keywords -->
            <div class="card p-6">

                <div class="flex items-center justify-between gap-3 mb-5">

                    <div>
                        <h3 class="text-lg font-bold">
                            Matched Keywords
                        </h3>
                        <p class="text-sm text-slate-500 mt-1">
                            Keywords found in your resume.
                        </p>
                    </div>

                    <span class="text-xs font-semibold text-green-700 bg-green-50 px-3 py-2 rounded-full whitespace-nowrap">
                        <?= count($matchedKeywords) ?> found
                    </span>

                </div>

                <?php if (!empty($matchedKeywords)): ?>

                    <div class="flex flex-wrap gap-2">

                        <?php foreach ($matchedKeywords as $keyword): ?>

                            <span class="keyword-tag px-3 py-2 rounded-lg bg-green-50 text-green-700 text-sm font-medium border border-green-100">
                                <?= result_escape($keyword) ?>
                            </span>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="rounded-xl bg-slate-50 p-5 text-center">
                        <p class="text-slate-500 text-sm">
                            No matching keywords were identified.
                        </p>
                    </div>

                <?php endif; ?>

            </div>


            <!-- Missing Keywords -->
            <div class="card p-6">

                <div class="flex items-center justify-between gap-3 mb-5">

                    <div>
                        <h3 class="text-lg font-bold">
                            Missing Keywords
                        </h3>
                        <p class="text-sm text-slate-500 mt-1">
                            Relevant keywords not found in your resume.
                        </p>
                    </div>

                    <span class="text-xs font-semibold text-red-700 bg-red-50 px-3 py-2 rounded-full whitespace-nowrap">
                        <?= count($missingKeywords) ?> missing
                    </span>

                </div>

                <?php if (!empty($missingKeywords)): ?>

                    <div class="flex flex-wrap gap-2">

                        <?php foreach ($missingKeywords as $keyword): ?>

                            <span class="keyword-tag px-3 py-2 rounded-lg bg-red-50 text-red-700 text-sm font-medium border border-red-100">
                                <?= result_escape($keyword) ?>
                            </span>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="rounded-xl bg-green-50 p-5 text-center">
                        <p class="text-green-700 text-sm">
                            No missing keywords were identified.
                        </p>
                    </div>

                <?php endif; ?>

            </div>

        </section>


        <!-- Improvement Tips -->
        <section class="card p-6 mb-6 searchable-section">

            <div class="mb-6">

                <p class="text-xs font-bold text-blue-700 uppercase tracking-wider">
                    Recommendations
                </p>

                <h3 class="text-xl font-bold mt-2">
                    How to Improve Your Resume
                </h3>

                <p class="text-sm text-slate-500 mt-2">
                    Practical suggestions to improve your resume's relevance to this job.
                </p>

            </div>

            <?php if (!empty($improvementTips)): ?>

                <div class="space-y-3">

                    <?php foreach ($improvementTips as $index => $tip): ?>

                        <div class="flex gap-4 p-4 rounded-xl bg-slate-50 border border-slate-100">

                            <div class="w-9 h-9 flex-shrink-0 rounded-full bg-blue-100 text-blue-800 flex items-center justify-center font-bold text-sm">
                                <?= $index + 1 ?>
                            </div>

                            <p class="text-slate-700 text-sm leading-relaxed pt-2">
                                <?= result_escape($tip) ?>
                            </p>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p class="text-slate-500 text-sm">
                    No additional recommendations are available for this analysis.
                </p>

            <?php endif; ?>

        </section>


        <!-- Job Description -->
        <section class="card p-6 mb-6 searchable-section">

            <h3 class="text-lg font-bold mb-2">
                Job Description Used
            </h3>

            <p class="text-sm text-slate-500 mb-4">
                The job description used when this analysis was performed.
            </p>

            <div class="bg-slate-50 border border-slate-100 rounded-xl p-5 text-sm text-slate-600 whitespace-pre-line leading-relaxed">
                <?= result_escape($analysis['job_description']) ?>
            </div>

        </section>


        <!-- Disclaimer -->
        <section class="bg-blue-50 border border-blue-100 rounded-xl p-5 mb-8 searchable-section">

            <p class="text-sm text-blue-900 leading-relaxed">
                <strong>Important:</strong>
                This score is based on keyword overlap between your resume and the job description. It is a basic screening guide, not a guarantee of how an employer's Applicant Tracking System (ATS) will rank your application. Always include keywords naturally and only where they accurately reflect your experience and skills.
            </p>

        </section>


        <!-- Bottom Actions -->
        <div class="flex flex-col sm:flex-row gap-3 no-print">

            <?php if ($resumeId > 0): ?>

                <a href="edit-resume.php?id=<?= $resumeId ?>"
                   class="primary-btn px-6 py-3 text-center text-sm">
                    Improve My Resume
                </a>

            <?php endif; ?>

            <a href="analysis-history.php"
               class="secondary-btn px-6 py-3 text-center text-sm">
                View Analysis History
            </a>

            <a href="resume-checker.php"
               class="secondary-btn px-6 py-3 text-center text-sm">
                Run Another Analysis
            </a>

        </div>

    </div>

</main>


<!-- Floating Support Button -->
<a
    href="https://x.com/thekarlesi"
    target="_blank"
    rel="noopener noreferrer"
    aria-label="Contact Hireva support on X"
    title="Contact Support"
    class="fixed bottom-6 right-6 z-50 w-14 h-14 rounded-full bg-blue-600 hover:bg-blue-700 text-white shadow-lg flex items-center justify-center transition-all duration-200 hover:scale-110 no-print"
>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        width="25"
        height="25"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
    >
        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
    </svg>
</a>

<script>

function toggleSidebar() {

    if (window.innerWidth <= 767) {
        document.body.classList.toggle('mobile-sidebar-open');
    } else {
        document.body.classList.toggle('sidebar-collapsed');
    }

}


// Close mobile sidebar when clicking outside.
document.addEventListener('click', function(event) {

    if (window.innerWidth <= 767) {

        const sidebar = document.querySelector('.sidebar');
        const toggleButton = document.querySelector('.topbar button');

        if (
            document.body.classList.contains('mobile-sidebar-open') &&
            !sidebar.contains(event.target) &&
            !toggleButton.contains(event.target)
        ) {
            document.body.classList.remove('mobile-sidebar-open');
        }

    }

});


// Search page content.
document.getElementById('pageSearch').addEventListener('input', function() {

    const searchTerm = this.value.toLowerCase().trim();

    document.querySelectorAll('.searchable-section').forEach(function(section) {

        const sectionText = section.innerText.toLowerCase();

        section.style.display =
            sectionText.includes(searchTerm) ? '' : 'none';

    });

});

</script>

</body>
</html>
