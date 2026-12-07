<?php

require_once __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();

// Fetch the user's previous analyses.
$stmt = $pdo->prepare(
    "SELECT
        ra.id,
        ra.job_title,
        ra.overall_score,
        ra.created_at,
        r.title AS resume_title
     FROM resume_analyses ra
     LEFT JOIN resumes r ON ra.resume_id = r.id
     WHERE ra.user_id = ?
     ORDER BY ra.created_at DESC"
);

$stmt->execute([$user['id']]);
$analyses = $stmt->fetchAll();

$totalAnalyses = count($analyses);

function history_escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$latestAnalysis = !empty($analyses)
    ? date('d M Y', strtotime($analyses[0]['created_at']))
    : 'Not available';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Analysis History | Hireva</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            background: #f6f8fc;
            color: #202124;
            font-family: 'Space Grotesk', sans-serif;
            margin: 0;
        }

        .app-sidebar {
            width: 260px;
            min-width: 260px;
            background: #f6f8fc;
            border-right: 1px solid #e8eaed;
            transition: width 0.25s ease, min-width 0.25s ease;
            overflow: hidden;
        }

        .app-sidebar.collapsed {
            width: 82px;
            min-width: 82px;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 18px;
            margin: 3px 12px;
            border-radius: 0 24px 24px 0;
            color: #444746;
            font-size: 14px;
            font-weight: 500;
            white-space: nowrap;
            transition: 0.2s ease;
        }

        .sidebar-link:hover {
            background: #e9eef6;
        }

        .sidebar-link.active {
            background: #d3e3fd;
            color: #001d35;
            font-weight: 700;
        }

        .sidebar-icon {
            width: 22px;
            min-width: 22px;
            text-align: center;
            font-size: 17px;
        }

        .collapsed .sidebar-text,
        .collapsed .sidebar-heading,
        .collapsed .brand-name {
            display: none;
        }

        .collapsed .sidebar-link {
            justify-content: center;
            padding: 13px 8px;
            margin: 5px 10px;
        }

        .collapsed .sidebar-create {
            font-size: 0;
            justify-content: center;
            padding: 13px;
            margin: 10px;
        }

        .collapsed .sidebar-create::after {
            content: "+";
            font-size: 24px;
        }

        .top-search {
            background: #e9eef6;
            border: 1px solid transparent;
            border-radius: 28px;
            padding: 12px 20px;
            width: 100%;
            max-width: 580px;
            outline: none;
        }

        .top-search:focus {
            background: white;
            border-color: #c2d7f5;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
        }

        .content-card {
            background: white;
            border: 1px solid #e8eaed;
            border-radius: 18px;
        }

        .primary-button {
            background: #c2e7ff;
            color: #001d35;
            border-radius: 25px;
            padding: 13px 22px;
            font-weight: 700;
            transition: 0.2s ease;
        }

        .primary-button:hover {
            background: #a8d8f5;
        }

        .history-table th,
        .history-table td {
            padding: 18px 22px;
            text-align: left;
        }

        .history-table tbody tr {
            transition: background 0.15s ease;
        }

        .history-table tbody tr:hover {
            background: #f8fafd;
        }

        .mobile-overlay {
            display: none;
        }

        @media (max-width: 1023px) {
            .app-sidebar {
                position: fixed;
                z-index: 50;
                top: 0;
                bottom: 0;
                left: -270px;
                width: 260px;
                min-width: 260px;
                transition: left 0.25s ease;
                box-shadow: 4px 0 20px rgba(0, 0, 0, 0.08);
            }

            .app-sidebar.mobile-open {
                left: 0;
            }

            .mobile-overlay.show {
                display: block;
                position: fixed;
                inset: 0;
                z-index: 40;
                background: rgba(0, 0, 0, 0.35);
            }
        }

        @media (max-width: 640px) {
            .top-search {
                display: none;
            }

            .history-table th,
            .history-table td {
                padding: 14px 16px;
            }
        }
    </style>
</head>

<body>

    <div class="min-h-screen flex">

        <div class="mobile-overlay" id="mobileOverlay" onclick="toggleMobileSidebar()"></div>

        <!-- Sidebar -->
        <aside class="app-sidebar flex flex-col" id="appSidebar">

            <div class="h-[72px] flex items-center px-7">
                <a href="dashboard.php" class="text-2xl font-bold text-[#202124] brand-name">
                    Hireva<span class="text-blue-600">.</span>
                </a>
            </div>

            <div class="px-4 py-4">
                <a href="create-resume.php"
                    class="sidebar-create flex items-center gap-3 bg-[#c2e7ff] text-[#001d35] rounded-2xl px-5 py-3 font-bold text-sm hover:bg-[#a8d8f5] transition">
                    <span class="text-xl">+</span>
                    <span class="sidebar-text">Create Resume</span>
                </a>
            </div>

            <nav class="flex-1 py-3">

                <p class="sidebar-heading text-[11px] font-bold text-gray-400 uppercase tracking-wider px-7 mb-3">
                    Workspace
                </p>

                <a href="dashboard.php" class="sidebar-link">
                    <span class="sidebar-icon">⌂</span>
                    <span class="sidebar-text">Dashboard</span>
                </a>

                <a href="resumes.php" class="sidebar-link">
                    <span class="sidebar-icon">▤</span>
                    <span class="sidebar-text">My Resumes</span>
                </a>

                <a href="resume-checker.php" class="sidebar-link">
                    <span class="sidebar-icon">✓</span>
                    <span class="sidebar-text">Resume Checker</span>
                </a>

                <a href="analysis-history.php" class="sidebar-link active">
                    <span class="sidebar-icon">◷</span>
                    <span class="sidebar-text">Analysis History</span>
                </a>

                <a href="subscription.php" class="sidebar-link">
                    <span class="sidebar-icon">◇</span>
                    <span class="sidebar-text">Subscription</span>
                </a>

            </nav>

            <div class="border-t border-gray-200 py-4">
                <a href="logout.php" class="sidebar-link text-red-600 hover:bg-red-50">
                    <span class="sidebar-icon">↪</span>
                    <span class="sidebar-text">Sign out</span>
                </a>
            </div>

        </aside>

        <!-- Main workspace -->
        <main class="flex-1 min-w-0">

            <!-- Top navigation -->
            <header class="h-[72px] bg-[#f6f8fc] border-b border-gray-200 flex items-center gap-5 px-5 lg:px-8 sticky top-0 z-30">

                <button type="button"
                    onclick="toggleSidebar()"
                    class="w-10 h-10 rounded-full hover:bg-gray-200 flex items-center justify-center text-xl"
                    aria-label="Toggle sidebar">
                    ☰
                </button>

                <a href="dashboard.php" class="lg:hidden text-xl font-bold">
                    Hireva<span class="text-blue-600">.</span>
                </a>

                <div class="flex-1">
                    <input
                        type="search"
                        id="pageSearch"
                        class="top-search"
                        placeholder="Search your analyses..."
                        aria-label="Search your analyses">
                </div>

                <a href="subscription.php"
                    class="hidden sm:inline-flex items-center gap-2 text-sm font-semibold text-gray-600 hover:text-blue-700">
                    <span>◇</span>
                    Upgrade
                </a>

                <div class="w-9 h-9 rounded-full bg-[#d3e3fd] text-[#174ea6] flex items-center justify-center font-bold text-sm">
                    <?= history_escape(strtoupper(substr($user['name'] ?? 'U', 0, 1))) ?>
                </div>

            </header>

            <!-- Page content -->
            <div class="max-w-7xl mx-auto p-6 lg:p-10">

                <!-- Page heading -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5 mb-8 searchable-section">

                    <div>

                        <div class="flex items-center gap-2 text-sm font-semibold text-blue-700 mb-3">
                            <span>WORKSPACE</span>
                            <span class="text-gray-300">/</span>
                            <span>ANALYSIS HISTORY</span>
                        </div>

                        <h1 class="text-3xl lg:text-4xl font-bold tracking-tight">
                            Analysis History
                        </h1>

                        <p class="text-gray-500 mt-3">
                            Review your previous resume checks and track your progress.
                        </p>

                    </div>

                    <a href="resume-checker.php"
                        class="primary-button inline-flex items-center justify-center gap-2">
                        <span>+</span>
                        New Analysis
                    </a>

                </div>

                <!-- Statistics -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mb-8 searchable-section">

                    <div class="content-card p-6">

                        <div class="flex items-center justify-between">

                            <div>
                                <p class="text-sm text-gray-500 font-medium">
                                    Total Analyses
                                </p>

                                <h2 class="text-4xl font-bold mt-3 tabular-nums">
                                    <?= number_format($totalAnalyses) ?>
                                </h2>

                                <p class="text-sm text-gray-400 mt-2">
                                    Resume checks completed
                                </p>
                            </div>

                            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-700 flex items-center justify-center text-2xl">
                                ▤
                            </div>

                        </div>

                    </div>

                    <div class="content-card p-6">

                        <div class="flex items-center justify-between">

                            <div>
                                <p class="text-sm text-gray-500 font-medium">
                                    Latest Analysis
                                </p>

                                <h2 class="text-2xl font-bold mt-3">
                                    <?= history_escape($latestAnalysis) ?>
                                </h2>

                                <p class="text-sm text-gray-400 mt-2">
                                    Your most recent resume check
                                </p>
                            </div>

                            <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-700 flex items-center justify-center text-2xl">
                                ◷
                            </div>

                        </div>

                    </div>

                </div>

                <!-- Analysis history -->
                <section class="content-card overflow-hidden searchable-section">

                    <div class="p-6 lg:p-7 border-b border-gray-100">

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">

                            <div>
                                <h2 class="text-xl font-bold">
                                    Previous Analyses
                                </h2>

                                <p class="text-sm text-gray-500 mt-1">
                                    Your saved resume checking reports.
                                </p>
                            </div>

                            <span class="text-sm text-gray-500">
                                <?= number_format($totalAnalyses) ?> <?= $totalAnalyses === 1 ? 'report' : 'reports' ?>
                            </span>

                        </div>

                    </div>

                    <?php if (!empty($analyses)): ?>

                        <div class="overflow-x-auto">

                            <table class="history-table w-full min-w-[760px]">

                                <thead class="bg-[#f8fafd] text-gray-500 text-xs uppercase tracking-wide">

                                    <tr>
                                        <th class="font-semibold">Job Title</th>
                                        <th class="font-semibold">Resume</th>
                                        <th class="font-semibold">Match Score</th>
                                        <th class="font-semibold">Date</th>
                                        <th class="font-semibold">Action</th>
                                    </tr>

                                </thead>

                                <tbody class="divide-y divide-gray-100">

                                    <?php foreach ($analyses as $analysis): ?>

                                        <?php
                                        $score = max(0, min(100, (int) $analysis['overall_score']));

                                        if ($score >= 75) {
                                            $scoreClass = 'bg-green-50 text-green-700';
                                        } elseif ($score >= 50) {
                                            $scoreClass = 'bg-yellow-50 text-yellow-700';
                                        } else {
                                            $scoreClass = 'bg-red-50 text-red-700';
                                        }
                                        ?>

                                        <tr>

                                            <td>
                                                <p class="font-semibold text-gray-800">
                                                    <?= history_escape($analysis['job_title'] ?: 'Untitled Job') ?>
                                                </p>
                                            </td>

                                            <td>
                                                <p class="text-sm text-gray-600">
                                                    <?= history_escape($analysis['resume_title'] ?: 'Deleted Resume') ?>
                                                </p>
                                            </td>

                                            <td>
                                                <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-bold <?= $scoreClass ?>">
                                                    <?= $score ?>%
                                                </span>
                                            </td>

                                            <td>
                                                <p class="text-sm text-gray-500 whitespace-nowrap">
                                                    <?= date('d M Y', strtotime($analysis['created_at'])) ?>
                                                </p>

                                                <p class="text-xs text-gray-400 mt-1">
                                                    <?= date('h:i A', strtotime($analysis['created_at'])) ?>
                                                </p>
                                            </td>

                                            <td>
                                                <a href="analysis-result.php?id=<?= (int) $analysis['id'] ?>"
                                                    class="inline-flex items-center gap-2 text-sm font-bold text-blue-700 hover:text-blue-900 whitespace-nowrap">
                                                    View Results
                                                    <span>→</span>
                                                </a>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php else: ?>

                        <div class="p-10 lg:p-16 text-center">

                            <div class="w-16 h-16 rounded-full bg-blue-50 flex items-center justify-center mx-auto mb-5 text-3xl text-blue-700">
                                ▤
                            </div>

                            <h3 class="text-xl font-bold text-gray-800">
                                No analyses yet
                            </h3>

                            <p class="text-gray-500 mt-2 max-w-md mx-auto leading-relaxed">
                                You haven't checked a resume against a job description yet. Start your first analysis to see your results here.
                            </p>

                            <a href="resume-checker.php"
                                class="primary-button inline-flex items-center gap-2 mt-6">
                                Check My Resume
                                <span>→</span>
                            </a>

                        </div>

                    <?php endif; ?>

                </section>

                <p class="text-xs text-gray-400 text-center mt-8">
                    Hireva Resume Analysis
                </p>

            </div>

        </main>

    </div>

    <!-- Floating Support Button -->
    <a
        href="https://x.com/thekarlesi"
        target="_blank"
        rel="noopener noreferrer"
        aria-label="Contact Hireva support on X"
        title="Contact Support"
        class="fixed bottom-6 right-6 z-50 w-14 h-14 rounded-full bg-blue-600 hover:bg-blue-700 text-white shadow-lg flex items-center justify-center transition-all duration-200 hover:scale-110 no-print">
        <svg
            xmlns="http://www.w3.org/2000/svg"
            width="25"
            height="25"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            stroke-linecap="round"
            stroke-linejoin="round">
            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
        </svg>
    </a>

    <script>
        const sidebar = document.getElementById('appSidebar');
        const overlay = document.getElementById('mobileOverlay');

        function toggleSidebar() {
            if (window.innerWidth < 1024) {
                toggleMobileSidebar();
            } else {
                sidebar.classList.toggle('collapsed');
            }
        }

        function toggleMobileSidebar() {
            sidebar.classList.toggle('mobile-open');
            overlay.classList.toggle('show');
        }

        // Search analysis history.
        const pageSearch = document.getElementById('pageSearch');

        if (pageSearch) {
            pageSearch.addEventListener('input', function() {

                const searchTerm = this.value.toLowerCase();

                document.querySelectorAll('.searchable-section').forEach(section => {

                    section.style.display = section.innerText.toLowerCase().includes(searchTerm) ?
                        '' :
                        'none';

                });

            });
        }
    </script>

</body>

</html>