
<?php

require_once __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();

if (!$user) {
    header('Location: login.php');
    exit;
}

// Get the user's resumes.
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM resumes WHERE user_id = ?"
);
$stmt->execute([$user['id']]);
$resumeCount = (int) $stmt->fetchColumn();

// Get the user's resume analyses.
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM resume_analyses WHERE user_id = ?"
);
$stmt->execute([$user['id']]);
$analysisCount = (int) $stmt->fetchColumn();

// Get the user's subscription.
$stmt = $pdo->prepare(
    "SELECT plan, status
     FROM subscriptions
     WHERE user_id = ?
     ORDER BY id DESC
     LIMIT 1"
);
$stmt->execute([$user['id']]);
$subscription = $stmt->fetch();

$plan = $subscription['plan'] ?? 'free';

$planNames = [
    'free' => 'Free Plan',
    'pro_monthly' => 'Pro Monthly',
    'pro_yearly' => 'Pro Yearly'
];

$planName = $planNames[$plan] ?? 'Free Plan';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Hireva</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: '#6741D9',
                        ink: '#172033'
                    }
                }
            }
        }
    </script>
</head>

<body class="bg-[#F8F7FC] min-h-screen text-ink">

<div class="min-h-screen flex">

    <!-- Sidebar -->
    <aside class="hidden lg:flex w-64 bg-white border-r border-gray-100 flex-col">

        <div class="p-7">
            <a href="index.php" class="text-2xl font-extrabold">
                Hireva<span class="text-brand">.</span>
            </a>
        </div>

        <nav class="px-4 space-y-2 flex-1">

            <a href="dashboard.php"
               class="flex items-center gap-3 px-4 py-3 rounded-xl bg-purple-50 text-brand font-semibold">
                Dashboard
            </a>

            <a href="resumes.php"
               class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-gray-50">
                My Resumes
            </a>

            <a href="resume-checker.php"
               class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-gray-50">
                Resume Checker
            </a>

            <a href="analysis-history.php"
               class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-gray-50">
                Analysis History
            </a>

            <a href="subscription.php"
               class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-600 hover:bg-gray-50">
                Subscription
            </a>

        </nav>

        <div class="p-5 border-t border-gray-100">

            <a href="logout.php"
               class="block px-4 py-3 rounded-xl text-red-600 hover:bg-red-50 font-semibold">
                Sign out
            </a>

        </div>

    </aside>

    <!-- Main content -->
    <main class="flex-1 min-w-0">

        <!-- Top navigation -->
        <header class="bg-white border-b border-gray-100 px-6 lg:px-10 py-5 flex justify-between items-center">

            <div>
                <a href="index.php" class="lg:hidden text-xl font-extrabold">
                    Hireva<span class="text-brand">.</span>
                </a>

                <h1 class="hidden lg:block text-xl font-bold">
                    Dashboard
                </h1>
            </div>

            <div class="flex items-center gap-3">

                <div class="text-right hidden sm:block">
                    <p class="text-sm font-bold">
                        <?= htmlspecialchars($user['name']) ?>
                    </p>

                    <p class="text-xs text-gray-500">
                        <?= htmlspecialchars($planName) ?>
                    </p>
                </div>

                <div class="w-10 h-10 rounded-full bg-purple-100 text-brand flex items-center justify-center font-bold">
                    <?= htmlspecialchars(strtoupper(substr($user['name'], 0, 1))) ?>
                </div>

            </div>

        </header>

        <div class="p-6 lg:p-10 max-w-7xl mx-auto">

            <!-- Welcome section -->
            <section class="mb-9">

                <p class="text-sm text-gray-500 mb-2">
                    Your career workspace
                </p>

                <h2 class="text-3xl font-extrabold mb-3">
                    Welcome back, <?= htmlspecialchars($user['name']) ?>.
                </h2>

                <p class="text-gray-500">
                    Manage your resumes, check your ATS compatibility and prepare for your next opportunity.
                </p>

            </section>

            <!-- Quick actions -->
            <section class="grid md:grid-cols-2 gap-5 mb-9">

                <div class="bg-brand text-white rounded-2xl p-7">

                    <p class="text-purple-100 text-sm font-medium mb-3">
                        Ready for your next opportunity?
                    </p>

                    <h3 class="text-2xl font-extrabold mb-3">
                        Build a stronger resume.
                    </h3>

                    <p class="text-purple-100 text-sm mb-6">
                        Create and manage a professional resume for your next application.
                    </p>

                    <a href="create-resume.php"
                       class="inline-block bg-white text-brand px-5 py-3 rounded-xl font-bold hover:bg-purple-50 transition">
                        Create Resume
                    </a>

                </div>

                <div class="bg-white border border-gray-100 rounded-2xl p-7">

                    <p class="text-gray-500 text-sm font-medium mb-3">
                        Improve your applications
                    </p>

                    <h3 class="text-2xl font-extrabold mb-3">
                        Check your ATS score.
                    </h3>

                    <p class="text-gray-500 text-sm mb-6">
                        Compare your resume with a job description and identify areas to improve.
                    </p>

                    <a href="resume-checker.php"
                       class="inline-block bg-ink text-white px-5 py-3 rounded-xl font-bold hover:bg-gray-800 transition">
                        Check My Resume
                    </a>

                </div>

            </section>

            <!-- Statistics -->
            <section class="grid sm:grid-cols-2 xl:grid-cols-3 gap-5 mb-9">

                <div class="bg-white border border-gray-100 rounded-2xl p-6">
                    <p class="text-sm text-gray-500 mb-3">
                        My Resumes
                    </p>

                    <p class="text-3xl font-extrabold">
                        <?= $resumeCount ?>
                    </p>

                    <p class="text-xs text-gray-400 mt-2">
                        Resumes created
                    </p>
                </div>

                <div class="bg-white border border-gray-100 rounded-2xl p-6">
                    <p class="text-sm text-gray-500 mb-3">
                        ATS Analyses
                    </p>

                    <p class="text-3xl font-extrabold">
                        <?= $analysisCount ?>
                    </p>

                    <p class="text-xs text-gray-400 mt-2">
                        Analyses completed
                    </p>
                </div>

                <div class="bg-white border border-gray-100 rounded-2xl p-6">
                    <p class="text-sm text-gray-500 mb-3">
                        Current Plan
                    </p>

                    <p class="text-2xl font-extrabold text-brand">
                        <?= htmlspecialchars($planName) ?>
                    </p>

                    <a href="subscription.php"
                       class="text-xs text-gray-500 hover:text-brand mt-2 inline-block">
                        View subscription
                    </a>
                </div>

            </section>

            <!-- Getting started -->
            <section class="bg-white border border-gray-100 rounded-2xl p-7">

                <h3 class="text-xl font-extrabold mb-2">
                    Get started with Hireva
                </h3>

                <p class="text-gray-500 text-sm mb-6">
                    Follow these steps to prepare for your next job application.
                </p>

                <div class="space-y-5">

                    <div class="flex items-start gap-4">
                        <div class="w-9 h-9 rounded-full bg-purple-100 text-brand flex items-center justify-center font-bold">
                            1
                        </div>

                        <div>
                            <h4 class="font-bold">Create your resume</h4>
                            <p class="text-sm text-gray-500">
                                Add your experience, education and skills.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4">
                        <div class="w-9 h-9 rounded-full bg-purple-100 text-brand flex items-center justify-center font-bold">
                            2
                        </div>

                        <div>
                            <h4 class="font-bold">Check your ATS compatibility</h4>
                            <p class="text-sm text-gray-500">
                                Compare your resume with your target job description.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4">
                        <div class="w-9 h-9 rounded-full bg-purple-100 text-brand flex items-center justify-center font-bold">
                            3
                        </div>

                        <div>
                            <h4 class="font-bold">Improve your application</h4>
                            <p class="text-sm text-gray-500">
                                Use the analysis recommendations to strengthen your resume.
                            </p>
                        </div>
                    </div>

                </div>

            </section>

            <footer class="text-center text-xs text-gray-400 mt-10">
                © <?= date('Y') ?> Hireva. All rights reserved.
            </footer>

        </div>

    </main>

</div>

</body>
</html>
