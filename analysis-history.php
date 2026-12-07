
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

function history_escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Analysis History | Hireva</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            background: #f8fafc;
        }

        .sidebar {
            width: 250px;
            min-height: 100vh;
        }
    </style>
</head>

<body class="text-slate-800">

<div class="min-h-screen flex flex-col md:flex-row">

    <!-- Sidebar -->
    <aside class="sidebar bg-white border-r border-slate-200 p-6">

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

            <!-- Page Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">

                <div>

                    <p class="text-sm font-semibold text-indigo-600 uppercase tracking-wide">
                        Your Activity
                    </p>

                    <h1 class="text-3xl font-bold mt-2">
                        Analysis History
                    </h1>

                    <p class="text-slate-500 mt-2">
                        View and review your previous resume analyses.
                    </p>

                </div>

                <a href="resume-checker.php"
                   class="inline-block px-5 py-3 rounded-xl bg-indigo-600 text-white font-semibold text-center hover:bg-indigo-700">
                    New Analysis
                </a>

            </div>


            <!-- Statistics -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mb-8">

                <div class="bg-white border border-slate-200 rounded-2xl p-6">

                    <p class="text-sm text-slate-500">
                        Total Analyses
                    </p>

                    <h2 class="text-3xl font-bold mt-2">
                        <?= $totalAnalyses ?>
                    </h2>

                    <p class="text-sm text-slate-500 mt-2">
                        Resume checks completed
                    </p>

                </div>

                <div class="bg-white border border-slate-200 rounded-2xl p-6">

                    <p class="text-sm text-slate-500">
                        Latest Analysis
                    </p>

                    <h2 class="text-xl font-bold mt-2">

                        <?php if (!empty($analyses)): ?>
                            <?= date('d M Y', strtotime($analyses[0]['created_at'])) ?>
                        <?php else: ?>
                            Not available
                        <?php endif; ?>

                    </h2>

                    <p class="text-sm text-slate-500 mt-2">
                        Date of your most recent resume check
                    </p>

                </div>

            </div>


            <!-- Analysis List -->
            <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">

                <div class="p-6 border-b border-slate-200">

                    <h2 class="text-xl font-bold">
                        Previous Analyses
                    </h2>

                    <p class="text-sm text-slate-500 mt-1">
                        Your saved resume checking reports.
                    </p>

                </div>


                <?php if (!empty($analyses)): ?>

                    <div class="overflow-x-auto">

                        <table class="w-full text-left">

                            <thead class="bg-slate-50 text-slate-500 text-sm">

                                <tr>

                                    <th class="px-6 py-4 font-semibold">
                                        Job Title
                                    </th>

                                    <th class="px-6 py-4 font-semibold">
                                        Resume
                                    </th>

                                    <th class="px-6 py-4 font-semibold">
                                        Match Score
                                    </th>

                                    <th class="px-6 py-4 font-semibold">
                                        Date
                                    </th>

                                    <th class="px-6 py-4 font-semibold">
                                        Action
                                    </th>

                                </tr>

                            </thead>


                            <tbody class="divide-y divide-slate-100">

                                <?php foreach ($analyses as $analysis): ?>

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

                                    <tr class="hover:bg-slate-50">

                                        <td class="px-6 py-5">

                                            <p class="font-semibold">
                                                <?= history_escape($analysis['job_title'] ?: 'Untitled Job') ?>
                                            </p>

                                        </td>


                                        <td class="px-6 py-5 text-sm text-slate-600">

                                            <?= history_escape($analysis['resume_title'] ?: 'Deleted Resume') ?>

                                        </td>


                                        <td class="px-6 py-5">

                                            <span class="inline-block px-3 py-1 rounded-full text-sm font-semibold <?= $scoreClass ?>">
                                                <?= $score ?>%
                                            </span>

                                        </td>


                                        <td class="px-6 py-5 text-sm text-slate-500 whitespace-nowrap">

                                            <?= date('d M Y, h:i A', strtotime($analysis['created_at'])) ?>

                                        </td>


                                        <td class="px-6 py-5">

                                            <a href="analysis-result.php?id=<?= (int) $analysis['id'] ?>"
                                               class="text-indigo-600 font-semibold hover:text-indigo-800 whitespace-nowrap">
                                                View Results
                                            </a>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <div class="p-12 text-center">

                        <div class="w-16 h-16 rounded-full bg-indigo-50 flex items-center justify-center mx-auto mb-5">

                            <svg xmlns="http://www.w3.org/2000/svg"
                                 class="w-8 h-8 text-indigo-600"
                                 fill="none"
                                 viewBox="0 0 24 24"
                                 stroke="currentColor">

                                <path stroke-linecap="round"
                                      stroke-linejoin="round"
                                      stroke-width="1.8"
                                      d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />

                            </svg>

                        </div>

                        <h3 class="text-xl font-bold">
                            No analyses yet
                        </h3>

                        <p class="text-slate-500 mt-2 max-w-md mx-auto">
                            You haven't checked a resume against a job description yet. Start your first analysis to see your results here.
                        </p>

                        <a href="resume-checker.php"
                           class="inline-block mt-6 px-6 py-3 rounded-xl bg-indigo-600 text-white font-semibold hover:bg-indigo-700">
                            Check My Resume
                        </a>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </main>

</div>

</body>
</html>
