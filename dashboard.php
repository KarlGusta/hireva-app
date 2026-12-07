
<?php

require_once __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();

// Get resume count.
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM resumes WHERE user_id = ?"
);
$stmt->execute([$user['id']]);
$resumeCount = (int) $stmt->fetchColumn();

// Get analysis count.
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM resume_analyses WHERE user_id = ?"
);
$stmt->execute([$user['id']]);
$analysisCount = (int) $stmt->fetchColumn();

// Get latest resumes.
$stmt = $pdo->prepare(
    "SELECT id, title, updated_at
     FROM resumes
     WHERE user_id = ?
     ORDER BY updated_at DESC
     LIMIT 5"
);
$stmt->execute([$user['id']]);
$recentResumes = $stmt->fetchAll();

// Get latest analyses.
$stmt = $pdo->prepare(
    "SELECT id, job_title, overall_score, created_at
     FROM resume_analyses
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 5"
);
$stmt->execute([$user['id']]);
$recentAnalyses = $stmt->fetchAll();

// Get current subscription.
$stmt = $pdo->prepare(
    "SELECT plan, status
     FROM subscriptions
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 1"
);
$stmt->execute([$user['id']]);
$subscription = $stmt->fetch();

$currentPlan = $subscription['plan'] ?? 'free';

$planNames = [
    'free' => 'Free Plan',
    'pro_monthly' => 'Pro Monthly',
    'pro_yearly' => 'Pro Yearly'
];

$planName = $planNames[$currentPlan] ?? 'Free Plan';

function dashboard_escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Hireva</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Space Grotesk Font -->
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
        }

        button,
        input,
        textarea,
        select {
            font-family: 'Space Grotesk', sans-serif;
        }

        .topbar {
            height: 72px;
            background: #f6f8fc;
        }

        .sidebar {
            width: 260px;
            transition: width 0.25s ease;
        }

        .sidebar.collapsed {
            width: 82px;
        }

        .sidebar.collapsed .nav-label,
        .sidebar.collapsed .brand-name,
        .sidebar.collapsed .sidebar-section {
            display: none;
        }

        .sidebar.collapsed .nav-link {
            justify-content: center;
            padding-left: 0;
            padding-right: 0;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 20px;
            margin-bottom: 5px;
            border-radius: 0 25px 25px 0;
            color: #444746;
            font-size: 14px;
            transition: background 0.2s;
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
            height: 48px;
        }

        .search-box:focus-within {
            background: white;
            box-shadow: 0 1px 5px rgba(60, 64, 67, 0.2);
        }

        .content-card {
            background: white;
            border: 1px solid #e8eaed;
            border-radius: 16px;
        }

        .primary-button {
            background: #c2e7ff;
            color: #001d35;
            border-radius: 24px;
            padding: 13px 22px;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: background 0.2s;
        }

        .primary-button:hover {
            background: #a8d8f5;
        }

        @media (max-width: 767px) {

            .sidebar {
                width: 82px;
            }

            .sidebar .nav-label,
            .sidebar .brand-name,
            .sidebar .sidebar-section {
                display: none;
            }

            .sidebar .nav-link {
                justify-content: center;
                padding-left: 0;
                padding-right: 0;
            }

            .main-content {
                padding: 18px;
            }

            .topbar {
                gap: 8px;
            }

            .search-box {
                margin-left: 0;
                padding-left: 12px;
                padding-right: 12px;
            }

        }

    </style>

</head>

<body>

<!-- Top Navigation -->
<header class="topbar flex items-center px-4 md:px-6 gap-4 sticky top-0 z-30">

    <button onclick="toggleSidebar()"
            class="p-3 rounded-full hover:bg-slate-200"
            title="Toggle sidebar"
            aria-label="Toggle sidebar">

        <svg width="22" height="22" viewBox="0 0 24 24"
             fill="none" stroke="currentColor" stroke-width="1.8">

            <path d="M4 6h16M4 12h16M4 18h16"/>

        </svg>

    </button>


    <a href="dashboard.php" class="flex items-center gap-2 min-w-fit">

        <div class="w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center text-white font-bold text-lg">
            H
        </div>

        <span class="brand-name text-2xl font-semibold text-slate-700">
            Hireva
        </span>

    </a>


    <!-- Search -->
    <div class="search-box flex items-center gap-3 px-5 flex-1 max-w-2xl ml-3">

        <svg width="21" height="21" viewBox="0 0 24 24"
             fill="none" stroke="#5f6368" stroke-width="2">

            <circle cx="11" cy="11" r="7"/>
            <path d="m20 20-4-4"/>

        </svg>

        <input type="text"
               id="dashboardSearch"
               placeholder="Search resumes and analyses"
               class="bg-transparent outline-none border-none w-full text-sm text-slate-700 placeholder:text-slate-500">

    </div>


    <div class="ml-auto flex items-center gap-2">

        <a href="subscription.php"
           class="hidden sm:block text-sm text-slate-600 hover:bg-slate-200 rounded-full px-4 py-2">
            <?= dashboard_escape($planName) ?>
        </a>

        <div class="w-10 h-10 rounded-full bg-blue-600 text-white flex items-center justify-center font-semibold">
            <?= strtoupper(substr($user['name'], 0, 1)) ?>
        </div>

    </div>

</header>


<div class="flex min-h-screen">

    <!-- Sidebar -->
    <aside id="sidebar" class="sidebar bg-[#f6f8fc] flex-shrink-0 pt-5">

        <div class="px-3 mb-7">

            <a href="create-resume.php"
               class="primary-button shadow-sm">

                <svg width="21" height="21" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="2">

                    <path d="M12 5v14M5 12h14"/>

                </svg>

                <span class="nav-label">Create Resume</span>

            </a>

        </div>


        <div class="sidebar-section px-5 text-xs uppercase text-slate-400 font-semibold mb-3">
            Workspace
        </div>


        <nav>

            <a href="dashboard.php" class="nav-link active">

                <svg width="21" height="21" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="1.8">

                    <rect x="3" y="3" width="8" height="8" rx="1"/>
                    <rect x="13" y="3" width="8" height="5" rx="1"/>
                    <rect x="13" y="10" width="8" height="11" rx="1"/>
                    <rect x="3" y="13" width="8" height="8" rx="1"/>

                </svg>

                <span class="nav-label">Dashboard</span>

            </a>


            <a href="resumes.php" class="nav-link">

                <svg width="21" height="21" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="1.8">

                    <path d="M6 3h9l4 4v14H6z"/>
                    <path d="M14 3v5h5M9 13h7M9 17h7"/>

                </svg>

                <span class="nav-label">My Resumes</span>

            </a>


            <a href="resume-checker.php" class="nav-link">

                <svg width="21" height="21" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="1.8">

                    <circle cx="10" cy="10" r="6"/>
                    <path d="m15 15 5 5M8 10h4M10 8v4"/>

                </svg>

                <span class="nav-label">Resume Checker</span>

            </a>


            <a href="analysis-history.php" class="nav-link">

                <svg width="21" height="21" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="1.8">

                    <path d="M3 12a9 9 0 1 0 3-6.7L3 8"/>
                    <path d="M3 3v5h5M12 7v5l3 2"/>

                </svg>

                <span class="nav-label">Analysis History</span>

            </a>

        </nav>


        <div class="sidebar-section px-5 text-xs uppercase text-slate-400 font-semibold mt-8 mb-3">
            Account
        </div>


        <nav>

            <a href="subscription.php" class="nav-link">

                <svg width="21" height="21" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="1.8">

                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                    <path d="M3 10h18M7 15h4"/>

                </svg>

                <span class="nav-label">Subscription</span>

            </a>


            <a href="logout.php" class="nav-link">

                <svg width="21" height="21" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="1.8">

                    <path d="M10 17l5-5-5-5M15 12H3"/>
                    <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>

                </svg>

                <span class="nav-label">Sign out</span>

            </a>

        </nav>

    </aside>


    <!-- Main Content -->
    <main class="main-content flex-1 min-w-0 px-6 md:px-10 py-8">

        <div class="max-w-6xl mx-auto">


            <!-- Welcome -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5 mb-8">

                <div>

                    <p class="text-sm text-slate-500">
                        Your career workspace
                    </p>

                    <h1 class="text-3xl font-semibold text-slate-800 mt-1">
                        Welcome back, <?= dashboard_escape($user['name']) ?>
                    </h1>

                    <p class="text-slate-500 mt-2 text-sm">
                        Manage your resumes and prepare for your next opportunity.
                    </p>

                </div>

                <a href="create-resume.php" class="primary-button">
                    <span class="text-lg">+</span>
                    Create Resume
                </a>

            </div>


            <!-- Statistics -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 mb-9">

                <div class="content-card p-6">

                    <div class="flex items-center justify-between">

                        <div>

                            <p class="text-sm text-slate-500">
                                Saved Resumes
                            </p>

                            <h2 class="text-3xl font-semibold mt-2">
                                <?= $resumeCount ?>
                            </h2>

                        </div>

                        <div class="w-12 h-12 rounded-full bg-blue-50 flex items-center justify-center text-blue-600">

                            <svg width="23" height="23" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="1.8">

                                <path d="M6 3h9l4 4v14H6z"/>
                                <path d="M14 3v5h5M9 13h7M9 17h7"/>

                            </svg>

                        </div>

                    </div>

                    <a href="resumes.php"
                       class="text-sm text-blue-600 font-semibold mt-5 inline-block">
                        View all resumes →
                    </a>

                </div>


                <div class="content-card p-6">

                    <div class="flex items-center justify-between">

                        <div>

                            <p class="text-sm text-slate-500">
                                Resume Analyses
                            </p>

                            <h2 class="text-3xl font-semibold mt-2">
                                <?= $analysisCount ?>
                            </h2>

                        </div>

                        <div class="w-12 h-12 rounded-full bg-purple-50 flex items-center justify-center text-purple-600">

                            <svg width="23" height="23" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="1.8">

                                <circle cx="10" cy="10" r="6"/>
                                <path d="m15 15 5 5M8 10h4M10 8v4"/>

                            </svg>

                        </div>

                    </div>

                    <a href="analysis-history.php"
                       class="text-sm text-blue-600 font-semibold mt-5 inline-block">
                        View analysis history →
                    </a>

                </div>


                <div class="content-card p-6">

                    <div class="flex items-center justify-between">

                        <div>

                            <p class="text-sm text-slate-500">
                                Current Subscription
                            </p>

                            <h2 class="text-xl font-semibold mt-2">
                                <?= dashboard_escape($planName) ?>
                            </h2>

                        </div>

                        <div class="w-12 h-12 rounded-full bg-green-50 flex items-center justify-center text-green-600">

                            <svg width="23" height="23" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="1.8">

                                <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>

                            </svg>

                        </div>

                    </div>

                    <a href="subscription.php"
                       class="text-sm text-blue-600 font-semibold mt-5 inline-block">
                        Manage subscription →
                    </a>

                </div>

            </div>


            <!-- Quick Actions -->
            <div class="mb-9">

                <h2 class="text-lg font-semibold mb-4">
                    Quick Actions
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    <a href="create-resume.php"
                       class="content-card p-5 flex items-center gap-4 hover:bg-slate-50 transition">

                        <div class="w-11 h-11 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center">

                            <svg width="22" height="22" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="1.8">

                                <path d="M12 5v14M5 12h14"/>

                            </svg>

                        </div>

                        <div>

                            <h3 class="font-semibold">
                                Create a Resume
                            </h3>

                            <p class="text-sm text-slate-500 mt-1">
                                Build a professional resume.
                            </p>

                        </div>

                    </a>


                    <a href="resume-checker.php"
                       class="content-card p-5 flex items-center gap-4 hover:bg-slate-50 transition">

                        <div class="w-11 h-11 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center">

                            <svg width="22" height="22" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="1.8">

                                <circle cx="10" cy="10" r="6"/>
                                <path d="m15 15 5 5M8 10h4M10 8v4"/>

                            </svg>

                        </div>

                        <div>

                            <h3 class="font-semibold">
                                Check Your Resume
                            </h3>

                            <p class="text-sm text-slate-500 mt-1">
                                Compare your resume with a job description.
                            </p>

                        </div>

                    </a>

                </div>

            </div>


            <!-- Recent Activity -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">


                <!-- Recent Resumes -->
                <div class="content-card overflow-hidden">

                    <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">

                        <h2 class="font-semibold text-lg">
                            Recent Resumes
                        </h2>

                        <a href="resumes.php"
                           class="text-sm text-blue-600 font-semibold">
                            View all
                        </a>

                    </div>


                    <?php if (!empty($recentResumes)): ?>

                        <div>

                            <?php foreach ($recentResumes as $resume): ?>

                                <a href="view-resume.php?id=<?= (int) $resume['id'] ?>"
                                   class="flex items-center gap-4 px-6 py-4 border-b border-slate-100 hover:bg-slate-50 transition">

                                    <div class="w-10 h-10 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center">

                                        <svg width="20" height="20" viewBox="0 0 24 24"
                                             fill="none" stroke="currentColor" stroke-width="1.8">

                                            <path d="M6 3h9l4 4v14H6z"/>
                                            <path d="M14 3v5h5M9 13h7M9 17h7"/>

                                        </svg>

                                    </div>

                                    <div class="min-w-0 flex-1">

                                        <p class="font-medium text-sm truncate">
                                            <?= dashboard_escape($resume['title']) ?>
                                        </p>

                                        <p class="text-xs text-slate-500 mt-1">
                                            Updated <?= date('d M Y', strtotime($resume['updated_at'])) ?>
                                        </p>

                                    </div>

                                    <span class="text-slate-400">›</span>

                                </a>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="p-8 text-center">

                            <p class="text-sm text-slate-500">
                                You haven't created a resume yet.
                            </p>

                            <a href="create-resume.php"
                               class="text-sm text-blue-600 font-semibold mt-3 inline-block">
                                Create your first resume
                            </a>

                        </div>

                    <?php endif; ?>

                </div>


                <!-- Recent Analyses -->
                <div class="content-card overflow-hidden">

                    <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">

                        <h2 class="font-semibold text-lg">
                            Recent Analyses
                        </h2>

                        <a href="analysis-history.php"
                           class="text-sm text-blue-600 font-semibold">
                            View all
                        </a>

                    </div>


                    <?php if (!empty($recentAnalyses)): ?>

                        <div>

                            <?php foreach ($recentAnalyses as $analysis): ?>

                                <?php
                                $score = max(0, min(100, (int) $analysis['overall_score']));

                                if ($score >= 75) {
                                    $scoreClass = 'bg-green-100 text-green-700';
                                } elseif ($score >= 50) {
                                    $scoreClass = 'bg-yellow-100 text-yellow-700';
                                } else {
                                    $scoreClass = 'bg-red-100 text-red-700';
                                }
                                ?>

                                <a href="analysis-result.php?id=<?= (int) $analysis['id'] ?>"
                                   class="flex items-center gap-4 px-6 py-4 border-b border-slate-100 hover:bg-slate-50 transition">

                                    <div class="w-10 h-10 rounded-full bg-purple-50 text-purple-600 flex items-center justify-center">

                                        <svg width="20" height="20" viewBox="0 0 24 24"
                                             fill="none" stroke="currentColor" stroke-width="1.8">

                                            <circle cx="10" cy="10" r="6"/>
                                            <path d="m15 15 5 5"/>

                                        </svg>

                                    </div>

                                    <div class="min-w-0 flex-1">

                                        <p class="font-medium text-sm truncate">
                                            <?= dashboard_escape($analysis['job_title'] ?: 'Untitled Job') ?>
                                        </p>

                                        <p class="text-xs text-slate-500 mt-1">
                                            <?= date('d M Y', strtotime($analysis['created_at'])) ?>
                                        </p>

                                    </div>

                                    <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $scoreClass ?>">
                                        <?= $score ?>%
                                    </span>

                                </a>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="p-8 text-center">

                            <p class="text-sm text-slate-500">
                                No resume analyses yet.
                            </p>

                            <a href="resume-checker.php"
                               class="text-sm text-blue-600 font-semibold mt-3 inline-block">
                                Check your resume
                            </a>

                        </div>

                    <?php endif; ?>

                </div>

            </div>


            <footer class="text-center text-xs text-slate-400 mt-10 pb-5">
                Hireva · Your career workspace
            </footer>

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

    const sidebar = document.getElementById('sidebar');

    sidebar.classList.toggle('collapsed');

}


// Dashboard search.
document.getElementById('dashboardSearch').addEventListener('input', function () {

    const query = this.value.toLowerCase().trim();

    document.querySelectorAll('.searchable-item').forEach(function (item) {

        const searchableText = item.textContent.toLowerCase();

        item.style.display = searchableText.includes(query) ? 'flex' : 'none';

    });

});

</script>

</body>
</html>
