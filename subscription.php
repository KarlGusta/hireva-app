<?php

require_once __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();

// Get the user's latest subscription.
$stmt = $pdo->prepare(
    "SELECT *
     FROM subscriptions
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 1"
);

$stmt->execute([$user['id']]);
$subscription = $stmt->fetch();

$currentPlan = $subscription['plan'] ?? 'free';
$subscriptionStatus = $subscription['status'] ?? 'active';

$plans = [
    'free' => [
        'name' => 'Free',
        'price' => '$0',
        'period' => 'Forever',
        'description' => 'Essential tools to get started.',
        'features' => [
            'Create and save resumes',
            'Basic resume templates',
            'Basic ATS keyword checker',
            'View analysis history',
            'Print resumes',
        ],
    ],

    'pro_monthly' => [
        'name' => 'Pro Monthly',
        'price' => '$49',
        'period' => 'Per month',
        'description' => 'More tools to improve your job applications.',
        'features' => [
            'Everything in Free',
            'Premium resume templates',
            'Advanced resume analysis',
            'Detailed improvement suggestions',
            'Priority support',
        ],
    ],

    'pro_yearly' => [
        'name' => 'Pro Yearly',
        'price' => 'To be configured',
        'period' => 'Per year',
        'description' => 'Long-term access to Hireva Pro.',
        'features' => [
            'Everything in Pro Monthly',
            'Annual subscription',
            'Access to premium features',
            'Priority support',
        ],
    ],
];

function subscription_escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$currentPlanDetails = $plans[$currentPlan] ?? $plans['free'];

$activeStatus = strtolower($subscriptionStatus) === 'active';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Subscription | Hireva</title>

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

        .plan-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .plan-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(32, 33, 36, 0.06);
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

                <a href="analysis-history.php" class="sidebar-link">
                    <span class="sidebar-icon">◷</span>
                    <span class="sidebar-text">Analysis History</span>
                </a>

                <a href="subscription.php" class="sidebar-link active">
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
                        placeholder="Search this page..."
                        aria-label="Search this page">
                </div>

                <div class="w-9 h-9 rounded-full bg-[#d3e3fd] text-[#174ea6] flex items-center justify-center font-bold text-sm">
                    <?= subscription_escape(strtoupper(substr($user['name'] ?? 'U', 0, 1))) ?>
                </div>

            </header>

            <!-- Page content -->
            <div class="max-w-7xl mx-auto p-6 lg:p-10">

                <!-- Header -->
                <div class="mb-8 searchable-section">

                    <div class="flex items-center gap-2 text-sm font-semibold text-blue-700 mb-3">
                        <span>ACCOUNT</span>
                        <span class="text-gray-300">/</span>
                        <span>SUBSCRIPTION</span>
                    </div>

                    <h1 class="text-3xl lg:text-4xl font-bold tracking-tight">
                        Subscription Plans
                    </h1>

                    <p class="text-gray-500 mt-3 max-w-2xl">
                        Choose the plan that gives you the tools you need to improve your job applications.
                    </p>

                </div>

                <!-- Current plan -->
                <section class="content-card p-6 lg:p-8 mb-10 searchable-section">

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">

                        <div>

                            <div class="flex items-center gap-2 mb-3">

                                <span class="w-2 h-2 rounded-full <?= $activeStatus ? 'bg-green-500' : 'bg-red-500' ?>"></span>

                                <p class="text-sm text-gray-500 font-semibold">
                                    YOUR CURRENT PLAN
                                </p>

                            </div>

                            <h2 class="text-2xl font-bold">
                                <?= subscription_escape($currentPlanDetails['name']) ?>
                            </h2>

                            <p class="text-sm text-gray-500 mt-2">
                                <?= subscription_escape($currentPlanDetails['description']) ?>
                            </p>

                            <p class="text-sm text-gray-500 mt-3">
                                Status:
                                <span class="font-bold <?= $activeStatus ? 'text-green-700' : 'text-red-600' ?>">
                                    <?= subscription_escape(ucfirst($subscriptionStatus)) ?>
                                </span>
                            </p>

                            <?php if (!empty($subscription['end_date'])): ?>

                                <p class="text-sm text-gray-500 mt-1">
                                    Ends on:
                                    <?= date('d M Y', strtotime($subscription['end_date'])) ?>
                                </p>

                            <?php endif; ?>

                        </div>

                        <div class="sm:text-right">

                            <p class="text-4xl font-bold tracking-tight">
                                <?= subscription_escape($currentPlanDetails['price']) ?>
                            </p>

                            <p class="text-sm text-gray-500 mt-1">
                                <?= subscription_escape($currentPlanDetails['period']) ?>
                            </p>

                        </div>

                    </div>

                </section>

                <!-- Available plans heading -->
                <div class="mb-6 searchable-section">

                    <h2 class="text-2xl font-bold">
                        Available Plans
                    </h2>

                    <p class="text-gray-500 mt-2">
                        Compare the features available with each plan.
                    </p>

                </div>

                <!-- Plans -->
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">

                    <!-- Free -->
                    <section class="content-card plan-card p-7 flex flex-col searchable-section">

                        <div class="mb-5">
                            <span class="inline-block px-3 py-1 rounded-full bg-gray-100 text-gray-600 text-xs font-bold uppercase tracking-wide">
                                Starter
                            </span>
                        </div>

                        <h3 class="text-xl font-bold">
                            Free
                        </h3>

                        <p class="text-sm text-gray-500 mt-2">
                            Essential tools to get started.
                        </p>

                        <div class="mt-6">

                            <span class="text-4xl font-bold">$0</span>

                            <span class="text-gray-500 text-sm">
                                / forever
                            </span>

                        </div>

                        <div class="border-t border-gray-100 my-6"></div>

                        <p class="font-bold mb-5">
                            What's included
                        </p>

                        <ul class="space-y-4 text-sm text-gray-600 flex-1">

                            <?php foreach ($plans['free']['features'] as $feature): ?>

                                <li class="flex items-start gap-3">
                                    <span class="text-green-600 font-bold">✓</span>
                                    <span><?= subscription_escape($feature) ?></span>
                                </li>

                            <?php endforeach; ?>

                        </ul>

                        <?php if ($currentPlan === 'free'): ?>

                            <button disabled
                                class="mt-8 w-full py-3 rounded-full bg-[#e8eaed] text-gray-600 font-bold cursor-not-allowed">
                                Current Plan
                            </button>

                        <?php else: ?>

                            <div class="mt-8 w-full py-3 rounded-full border border-gray-200 text-center text-gray-500 font-semibold">
                                Free Plan
                            </div>

                        <?php endif; ?>

                    </section>

                    <!-- Pro Monthly -->
                    <section class="content-card plan-card border-2 border-[#4285f4] p-7 flex flex-col relative searchable-section">

                        <div class="absolute top-0 right-6 -translate-y-1/2 bg-[#1a73e8] text-white text-xs font-bold px-4 py-1.5 rounded-full">
                            MOST POPULAR
                        </div>

                        <div class="mb-5">
                            <span class="inline-block px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold uppercase tracking-wide">
                                Professional
                            </span>
                        </div>

                        <h3 class="text-xl font-bold">
                            Pro Monthly
                        </h3>

                        <p class="text-sm text-gray-500 mt-2">
                            More tools for serious job seekers.
                        </p>

                        <div class="mt-6">

                            <span class="text-4xl font-bold">$49</span>

                            <span class="text-gray-500 text-sm">
                                / month
                            </span>

                        </div>

                        <div class="border-t border-gray-100 my-6"></div>

                        <p class="font-bold mb-5">
                            What's included
                        </p>

                        <ul class="space-y-4 text-sm text-gray-600 flex-1">

                            <?php foreach ($plans['pro_monthly']['features'] as $feature): ?>

                                <li class="flex items-start gap-3">
                                    <span class="text-green-600 font-bold">✓</span>
                                    <span><?= subscription_escape($feature) ?></span>
                                </li>

                            <?php endforeach; ?>

                        </ul>

                        <?php if ($currentPlan === 'pro_monthly' && $activeStatus): ?>

                            <button disabled
                                class="mt-8 w-full py-3 rounded-full bg-blue-50 text-blue-700 font-bold cursor-not-allowed">
                                Current Plan
                            </button>

                        <?php else: ?>

                            <button disabled
                                class="mt-8 w-full py-3 rounded-full bg-[#c2e7ff] text-[#001d35] font-bold opacity-70 cursor-not-allowed">
                                Coming Soon
                            </button>

                        <?php endif; ?>

                    </section>

                    <!-- Pro Yearly -->
                    <section class="content-card plan-card p-7 flex flex-col searchable-section">

                        <div class="mb-5">
                            <span class="inline-block px-3 py-1 rounded-full bg-purple-50 text-purple-700 text-xs font-bold uppercase tracking-wide">
                                Annual
                            </span>
                        </div>

                        <h3 class="text-xl font-bold">
                            Pro Yearly
                        </h3>

                        <p class="text-sm text-gray-500 mt-2">
                            Long-term access to Hireva Pro.
                        </p>

                        <div class="mt-6">

                            <span class="text-2xl font-bold">
                                To be configured
                            </span>

                            <p class="text-sm text-gray-500 mt-2">
                                Annual billing
                            </p>

                        </div>

                        <div class="border-t border-gray-100 my-6"></div>

                        <p class="font-bold mb-5">
                            What's included
                        </p>

                        <ul class="space-y-4 text-sm text-gray-600 flex-1">

                            <?php foreach ($plans['pro_yearly']['features'] as $feature): ?>

                                <li class="flex items-start gap-3">
                                    <span class="text-green-600 font-bold">✓</span>
                                    <span><?= subscription_escape($feature) ?></span>
                                </li>

                            <?php endforeach; ?>

                        </ul>

                        <button disabled
                            class="mt-8 w-full py-3 rounded-full bg-gray-100 text-gray-500 font-bold cursor-not-allowed">
                            Coming Soon
                        </button>

                    </section>

                </div>

                <!-- Payment information -->
                <section class="mt-10 bg-blue-50 border border-blue-100 rounded-2xl p-6 searchable-section">

                    <div class="flex items-start gap-4">

                        <div class="w-10 h-10 rounded-xl bg-white text-blue-700 flex items-center justify-center text-xl shrink-0">
                            i
                        </div>

                        <div>

                            <h3 class="font-bold text-blue-900">
                                Secure Payments
                            </h3>

                            <p class="text-sm text-blue-800 mt-2 leading-relaxed">
                                Paid subscriptions and online payments will be enabled once payment processing is integrated. Your current plan remains unchanged.
                            </p>

                        </div>

                    </div>

                </section>

                <p class="text-xs text-gray-400 text-center mt-8">
                    Hireva Subscription Management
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

        // Search page sections.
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