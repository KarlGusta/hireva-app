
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

function subscription_escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$currentPlanDetails = $plans[$currentPlan] ?? $plans['free'];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Subscription | Hireva</title>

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
               class="block px-4 py-3 rounded-xl text-slate-600 hover:bg-slate-100">
                Analysis History
            </a>

            <a href="subscription.php"
               class="block px-4 py-3 rounded-xl bg-indigo-50 text-indigo-700 font-semibold">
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
            <div class="mb-8">

                <p class="text-sm font-semibold text-indigo-600 uppercase tracking-wide">
                    Account Billing
                </p>

                <h1 class="text-3xl font-bold mt-2">
                    Subscription Plans
                </h1>

                <p class="text-slate-500 mt-2">
                    Choose the plan that gives you the tools you need to improve your job applications.
                </p>

            </div>


            <!-- Current Plan -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 mb-10">

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5">

                    <div>

                        <p class="text-sm text-slate-500">
                            Your Current Plan
                        </p>

                        <h2 class="text-2xl font-bold mt-2">
                            <?= subscription_escape($currentPlanDetails['name']) ?>
                        </h2>

                        <p class="text-sm text-slate-500 mt-2">
                            Status:
                            <span class="font-semibold text-green-600">
                                <?= subscription_escape(ucfirst($subscriptionStatus)) ?>
                            </span>
                        </p>

                        <?php if (!empty($subscription['end_date'])): ?>

                            <p class="text-sm text-slate-500 mt-1">
                                Ends on:
                                <?= date('d M Y', strtotime($subscription['end_date'])) ?>
                            </p>

                        <?php endif; ?>

                    </div>

                    <div class="sm:text-right">

                        <p class="text-3xl font-bold">
                            <?= subscription_escape($currentPlanDetails['price']) ?>
                        </p>

                        <p class="text-sm text-slate-500">
                            <?= subscription_escape($currentPlanDetails['period']) ?>
                        </p>

                    </div>

                </div>

            </div>


            <!-- Available Plans -->
            <div class="mb-6">

                <h2 class="text-2xl font-bold">
                    Available Plans
                </h2>

                <p class="text-slate-500 mt-2">
                    Compare the features available with each plan.
                </p>

            </div>


            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">


                <!-- Free Plan -->
                <div class="bg-white border border-slate-200 rounded-2xl p-7 flex flex-col">

                    <h3 class="text-xl font-bold">
                        Free
                    </h3>

                    <p class="text-sm text-slate-500 mt-2">
                        Essential tools to get started.
                    </p>

                    <div class="mt-6">

                        <span class="text-4xl font-bold">$0</span>

                        <span class="text-slate-500 text-sm">
                            / forever
                        </span>

                    </div>

                    <div class="border-t border-slate-100 my-6"></div>

                    <p class="font-semibold mb-4">
                        What's included
                    </p>

                    <ul class="space-y-3 text-sm text-slate-600 flex-1">

                        <?php foreach ($plans['free']['features'] as $feature): ?>

                            <li class="flex gap-3">

                                <span class="text-green-600 font-bold">✓</span>

                                <span><?= subscription_escape($feature) ?></span>

                            </li>

                        <?php endforeach; ?>

                    </ul>

                    <?php if ($currentPlan === 'free'): ?>

                        <button disabled
                                class="mt-8 w-full py-3 rounded-xl bg-slate-100 text-slate-500 font-semibold cursor-not-allowed">
                            Current Plan
                        </button>

                    <?php else: ?>

                        <div class="mt-8 w-full py-3 rounded-xl border border-slate-200 text-center text-slate-500 font-semibold">
                            Free Plan
                        </div>

                    <?php endif; ?>

                </div>


                <!-- Pro Monthly -->
                <div class="bg-white border-2 border-indigo-600 rounded-2xl p-7 flex flex-col relative">

                    <div class="absolute top-0 right-6 -translate-y-1/2 bg-indigo-600 text-white text-xs font-bold px-3 py-1 rounded-full">
                        PRO
                    </div>

                    <h3 class="text-xl font-bold">
                        Pro Monthly
                    </h3>

                    <p class="text-sm text-slate-500 mt-2">
                        More tools for serious job seekers.
                    </p>

                    <div class="mt-6">

                        <span class="text-4xl font-bold">$49</span>

                        <span class="text-slate-500 text-sm">
                            / month
                        </span>

                    </div>

                    <div class="border-t border-slate-100 my-6"></div>

                    <p class="font-semibold mb-4">
                        What's included
                    </p>

                    <ul class="space-y-3 text-sm text-slate-600 flex-1">

                        <?php foreach ($plans['pro_monthly']['features'] as $feature): ?>

                            <li class="flex gap-3">

                                <span class="text-green-600 font-bold">✓</span>

                                <span><?= subscription_escape($feature) ?></span>

                            </li>

                        <?php endforeach; ?>

                    </ul>

                    <?php if ($currentPlan === 'pro_monthly' && $subscriptionStatus === 'active'): ?>

                        <button disabled
                                class="mt-8 w-full py-3 rounded-xl bg-indigo-100 text-indigo-700 font-semibold cursor-not-allowed">
                            Current Plan
                        </button>

                    <?php else: ?>

                        <button disabled
                                class="mt-8 w-full py-3 rounded-xl bg-indigo-600 text-white font-semibold opacity-70 cursor-not-allowed">
                            Coming Soon
                        </button>

                    <?php endif; ?>

                </div>


                <!-- Pro Yearly -->
                <div class="bg-white border border-slate-200 rounded-2xl p-7 flex flex-col">

                    <h3 class="text-xl font-bold">
                        Pro Yearly
                    </h3>

                    <p class="text-sm text-slate-500 mt-2">
                        Long-term access to Hireva Pro.
                    </p>

                    <div class="mt-6">

                        <span class="text-2xl font-bold">
                            To be configured
                        </span>

                        <p class="text-sm text-slate-500 mt-1">
                            Annual billing
                        </p>

                    </div>

                    <div class="border-t border-slate-100 my-6"></div>

                    <p class="font-semibold mb-4">
                        What's included
                    </p>

                    <ul class="space-y-3 text-sm text-slate-600 flex-1">

                        <?php foreach ($plans['pro_yearly']['features'] as $feature): ?>

                            <li class="flex gap-3">

                                <span class="text-green-600 font-bold">✓</span>

                                <span><?= subscription_escape($feature) ?></span>

                            </li>

                        <?php endforeach; ?>

                    </ul>

                    <button disabled
                            class="mt-8 w-full py-3 rounded-xl bg-slate-100 text-slate-500 font-semibold cursor-not-allowed">
                        Coming Soon
                    </button>

                </div>

            </div>


            <!-- Payment Information -->
            <div class="mt-10 bg-indigo-50 border border-indigo-100 rounded-2xl p-6">

                <h3 class="font-bold text-indigo-900">
                    Secure Payments
                </h3>

                <p class="text-sm text-indigo-800 mt-2 leading-relaxed">
                    Paid subscriptions and online payments will be enabled once payment processing is integrated. Your current plan remains unchanged.
                </p>

            </div>

        </div>

    </main>

</div>

</body>
</html>
