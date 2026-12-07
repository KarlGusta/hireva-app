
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
    $scoreColor = 'green';
} elseif ($score >= 50) {
    $scoreLabel = 'Moderate Match';
    $scoreDescription = 'Your resume has some relevant keywords, but there are areas you can improve.';
    $scoreColor = 'yellow';
} else {
    $scoreLabel = 'Needs Improvement';
    $scoreDescription = 'Your resume is missing several keywords found in the job description.';
    $scoreColor = 'red';
}

$totalKeywords = count($matchedKeywords) + count($missingKeywords);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Analysis Results | Hireva</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            background: #f8fafc;
        }

        .sidebar {
            width: 250px;
            min-height: 100vh;
        }

        @media print {
            .sidebar,
            .no-print {
                display: none !important;
            }

            main {
                margin: 0 !important;
                padding: 20px !important;
            }

            body {
                background: white;
            }
        }
    </style>
</head>

<body class="text-slate-800">

<div class="min-h-screen flex flex-col md:flex-row">

    <!-- Sidebar -->
    <aside class="sidebar bg-white border-r border-slate-200 p-6 no-print">

        <a href="dashboard.php" class="text-2xl font-bold text-indigo-600">
            Hireva.
        </a>

        <nav class="mt-10 space-y-2">

            <a href="dashboard.php"
               class="block px-4 py-3 rounded-xl text-slate-600 hover:bg-slate-100">
                Dashboard
            </a>

            <a href="resumes.php"
               class="block px-4 py-3 rounded-xl text-slate-600 hover:bg-slate-100">
                My Resumes
            </a>

            <a href="resume-checker.php"
               class="block px-4 py-3 rounded-xl text-slate-600 hover:bg-slate-100">
                Resume Checker
            </a>

            <a href="analysis-history.php"
               class="block px-4 py-3 rounded-xl bg-indigo-50 text-indigo-700 font-semibold">
                Analysis History
            </a>

            <a href="subscription.php"
               class="block px-4 py-3 rounded-xl text-slate-600 hover:bg-slate-100">
                Subscription
            </a>

        </nav>

        <div class="mt-12 border-t pt-5">

            <a href="logout.php"
               class="block px-4 py-3 rounded-xl text-red-600 hover:bg-red-50">
                Sign out
            </a>

        </div>

    </aside>


    <!-- Main Content -->
    <main class="flex-1 p-5 md:p-10">

        <div class="max-w-6xl mx-auto">

            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">

                <div>
                    <p class="text-sm font-semibold text-indigo-600 uppercase tracking-wide">
                        Resume Analysis
                    </p>

                    <h1 class="text-3xl font-bold mt-2">
                        Your Analysis Results
                    </h1>

                    <p class="text-slate-500 mt-2">
                        Review your resume's keyword match and discover areas for improvement.
                    </p>
                </div>

                <div class="flex gap-3 no-print">

                    <button onclick="window.print()"
                            class="px-5 py-3 rounded-xl border border-slate-300 bg-white font-semibold hover:bg-slate-50">
                        Print Results
                    </button>

                    <a href="resume-checker.php"
                       class="px-5 py-3 rounded-xl bg-indigo-600 text-white font-semibold hover:bg-indigo-700">
                        New Analysis
                    </a>

                </div>

            </div>


            <!-- Job Information -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 mb-6">

                <p class="text-sm text-slate-500">Analysis for</p>

                <h2 class="text-xl font-bold mt-1">
                    <?= result_escape($analysis['job_title'] ?: 'Untitled Job') ?>
                </h2>

                <p class="text-sm text-slate-500 mt-2">
                    Resume: <?= result_escape($analysis['resume_title'] ?: 'Saved Resume') ?>
                </p>

                <p class="text-sm text-slate-500 mt-1">
                    Analyzed on:
                    <?= date('d M Y, h:i A', strtotime($analysis['created_at'])) ?>
                </p>

            </div>


            <!-- Score Section -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">

                <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-7">

                    <div class="flex flex-col sm:flex-row sm:items-center gap-6">

                        <div class="relative w-36 h-36 flex-shrink-0 mx-auto sm:mx-0">

                            <svg viewBox="0 0 120 120" class="w-full h-full">

                                <circle
                                    cx="60"
                                    cy="60"
                                    r="50"
                                    fill="none"
                                    stroke="#e2e8f0"
                                    stroke-width="10"
                                />

                                <circle
                                    cx="60"
                                    cy="60"
                                    r="50"
                                    fill="none"
                                    stroke="<?= $score >= 75 ? '#16a34a' : ($score >= 50 ? '#d97706' : '#dc2626') ?>"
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
                                    fill="#0f172a"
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

                            <span class="inline-block px-3 py-1 rounded-full text-sm font-semibold
                                <?= $score >= 75
                                    ? 'bg-green-100 text-green-700'
                                    : ($score >= 50
                                        ? 'bg-yellow-100 text-yellow-700'
                                        : 'bg-red-100 text-red-700') ?>">

                                <?= result_escape($scoreLabel) ?>

                            </span>

                            <h2 class="text-2xl font-bold mt-3">
                                <?= $score ?>% Keyword Match
                            </h2>

                            <p class="text-slate-500 mt-2 leading-relaxed">
                                <?= result_escape($scoreDescription) ?>
                            </p>

                        </div>

                    </div>

                </div>


                <!-- Keyword Statistics -->
                <div class="bg-white border border-slate-200 rounded-2xl p-6">

                    <h3 class="font-bold text-lg mb-5">
                        Keyword Overview
                    </h3>

                    <div class="space-y-5">

                        <div>
                            <p class="text-sm text-slate-500">Total job keywords</p>
                            <p class="text-2xl font-bold">
                                <?= $totalKeywords ?>
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-slate-500">Matched keywords</p>
                            <p class="text-2xl font-bold text-green-600">
                                <?= count($matchedKeywords) ?>
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-slate-500">Missing keywords</p>
                            <p class="text-2xl font-bold text-red-600">
                                <?= count($missingKeywords) ?>
                            </p>
                        </div>

                    </div>

                </div>

            </div>


            <!-- Matched and Missing Keywords -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">

                <!-- Matched Keywords -->
                <div class="bg-white border border-slate-200 rounded-2xl p-6">

                    <div class="flex items-center justify-between mb-5">

                        <h3 class="text-lg font-bold">
                            Matched Keywords
                        </h3>

                        <span class="text-sm font-semibold text-green-700 bg-green-50 px-3 py-1 rounded-full">
                            <?= count($matchedKeywords) ?> found
                        </span>

                    </div>

                    <?php if (!empty($matchedKeywords)): ?>

                        <div class="flex flex-wrap gap-2">

                            <?php foreach ($matchedKeywords as $keyword): ?>

                                <span class="px-3 py-2 rounded-lg bg-green-50 text-green-700 text-sm font-medium border border-green-100">
                                    <?= result_escape($keyword) ?>
                                </span>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <p class="text-slate-500 text-sm">
                            No matching keywords were identified.
                        </p>

                    <?php endif; ?>

                </div>


                <!-- Missing Keywords -->
                <div class="bg-white border border-slate-200 rounded-2xl p-6">

                    <div class="flex items-center justify-between mb-5">

                        <h3 class="text-lg font-bold">
                            Missing Keywords
                        </h3>

                        <span class="text-sm font-semibold text-red-700 bg-red-50 px-3 py-1 rounded-full">
                            <?= count($missingKeywords) ?> missing
                        </span>

                    </div>

                    <?php if (!empty($missingKeywords)): ?>

                        <div class="flex flex-wrap gap-2">

                            <?php foreach ($missingKeywords as $keyword): ?>

                                <span class="px-3 py-2 rounded-lg bg-red-50 text-red-700 text-sm font-medium border border-red-100">
                                    <?= result_escape($keyword) ?>
                                </span>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <p class="text-green-600 text-sm">
                            Excellent! No missing keywords were identified.
                        </p>

                    <?php endif; ?>

                </div>

            </div>


            <!-- Improvement Tips -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 mb-6">

                <div class="mb-6">

                    <p class="text-sm font-semibold text-indigo-600 uppercase tracking-wide">
                        Recommendations
                    </p>

                    <h3 class="text-xl font-bold mt-1">
                        How to Improve Your Resume
                    </h3>

                    <p class="text-slate-500 text-sm mt-2">
                        Use these suggestions to improve your resume's relevance to the job.
                    </p>

                </div>

                <?php if (!empty($improvementTips)): ?>

                    <div class="space-y-4">

                        <?php foreach ($improvementTips as $index => $tip): ?>

                            <div class="flex gap-4 p-4 rounded-xl bg-slate-50 border border-slate-100">

                                <div class="w-8 h-8 flex-shrink-0 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold">
                                    <?= $index + 1 ?>
                                </div>

                                <p class="text-slate-700 leading-relaxed">
                                    <?= result_escape($tip) ?>
                                </p>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <p class="text-slate-500">
                        No additional recommendations are available for this analysis.
                    </p>

                <?php endif; ?>

            </div>


            <!-- Job Description -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 mb-8">

                <h3 class="text-lg font-bold mb-3">
                    Job Description Used
                </h3>

                <div class="bg-slate-50 rounded-xl p-5 text-sm text-slate-600 whitespace-pre-line leading-relaxed">
                    <?= result_escape($analysis['job_description']) ?>
                </div>

            </div>


            <!-- Disclaimer -->
            <div class="bg-blue-50 border border-blue-100 rounded-xl p-5 mb-8">

                <p class="text-sm text-blue-800 leading-relaxed">
                    <strong>Important:</strong>
                    This score is based on keyword overlap between your resume and the job description. It is a basic screening guide, not a guarantee of how an employer's Applicant Tracking System (ATS) will rank your application.
                    Always include keywords naturally and only where they accurately reflect your experience and skills.
                </p>

            </div>


            <!-- Bottom Actions -->
            <div class="flex flex-col sm:flex-row gap-3 no-print">

                <a href="edit-resume.php?id=<?= (int) $analysis['resume_id'] ?>"
                   class="px-6 py-3 rounded-xl bg-indigo-600 text-white text-center font-semibold hover:bg-indigo-700">
                    Improve My Resume
                </a>

                <a href="analysis-history.php"
                   class="px-6 py-3 rounded-xl border border-slate-300 bg-white text-center font-semibold hover:bg-slate-50">
                    View Analysis History
                </a>

            </div>

        </div>

    </main>

</div>

</body>
</html>
