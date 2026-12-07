<?php

require_once __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();

if (!$user) {
    header('Location: login.php');
    exit;
}

$success = '';
$error = '';

// Handle resume deletion.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_resume'])) {

    $resumeId = filter_input(INPUT_POST, 'resume_id', FILTER_VALIDATE_INT);

    if ($resumeId) {

        $stmt = $pdo->prepare(
            "DELETE FROM resumes WHERE id = ? AND user_id = ?"
        );

        $stmt->execute([$resumeId, $user['id']]);

        if ($stmt->rowCount() > 0) {
            $success = 'Resume deleted successfully.';
        } else {
            $error = 'Resume could not be found.';
        }
    } else {
        $error = 'Invalid resume selected.';
    }
}

// Fetch all resumes belonging to the logged-in user.
$stmt = $pdo->prepare(
    "SELECT id, title, template, created_at, updated_at
     FROM resumes
     WHERE user_id = ?
     ORDER BY updated_at DESC"
);

$stmt->execute([$user['id']]);

$resumes = $stmt->fetchAll();

$resumeCount = count($resumes);

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Resumes | Hireva</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: '#1A73E8',
                        ink: '#202124'
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Space Grotesk', sans-serif;
            background: #f6f8fc;
            color: #202124;
        }

        button,
        input {
            font-family: inherit;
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
            transition: 0.2s;
        }

        .sidebar-link:hover {
            background: #f1f3f4;
        }

        .sidebar-link.active {
            background: #d3e3fd;
            color: #174ea6;
            font-weight: 700;
        }

        .resume-card {
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .resume-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(60, 64, 67, 0.10);
        }

        .search-input:focus {
            outline: none;
            background: white;
            box-shadow: 0 1px 5px rgba(60, 64, 67, 0.2);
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
                box-shadow: 5px 0 20px rgba(0, 0, 0, 0.08);
            }
        }
    </style>
</head>

<body class="min-h-screen">

    <div class="min-h-screen flex">

        <!-- Sidebar -->
        <aside id="sidebar" class="sidebar w-64 bg-[#f6f8fc] flex-col shrink-0">

            <div class="h-20 flex items-center px-7">
                <a href="dashboard.php" class="text-2xl font-bold tracking-tight">
                    Hireva<span class="text-blue-600">.</span>
                </a>
            </div>

            <div class="px-3 mb-7">
                <a href="create-resume.php"
                    class="flex items-center gap-3 bg-[#c2e7ff] hover:bg-[#b3ddf7] text-[#001d35] rounded-2xl px-5 py-4 font-semibold text-sm shadow-sm transition">
                    <span class="text-xl">+</span>
                    Create Resume
                </a>
            </div>

            <nav class="flex-1 space-y-1">

                <a href="dashboard.php" class="sidebar-link">
                    <span>▦</span>
                    Dashboard
                </a>

                <a href="resumes.php" class="sidebar-link active">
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

        <!-- Main area -->
        <main class="flex-1 min-w-0">

            <!-- Top navigation -->
            <header class="h-20 bg-[#f6f8fc] flex items-center gap-4 px-4 md:px-7 sticky top-0 z-30">

                <button onclick="toggleSidebar()"
                    class="w-11 h-11 rounded-full hover:bg-gray-200 flex items-center justify-center text-xl"
                    aria-label="Toggle navigation">
                    ☰
                </button>

                <a href="dashboard.php" class="text-xl font-bold lg:hidden">
                    Hireva<span class="text-blue-600">.</span>
                </a>

                <div class="flex-1 max-w-2xl">

                    <div class="flex items-center bg-[#e9eef6] hover:bg-white rounded-full px-5 h-12 transition search-input">

                        <span class="text-gray-500 text-xl mr-3">⌕</span>

                        <input
                            type="search"
                            id="resumeSearch"
                            placeholder="Search your resumes..."
                            class="w-full bg-transparent border-none text-sm text-gray-700"
                            autocomplete="off">

                    </div>

                </div>

                <a href="subscription.php"
                    class="hidden sm:block text-sm font-semibold text-gray-600 hover:text-blue-600">
                    Upgrade plan
                </a>

                <div class="w-10 h-10 rounded-full bg-[#d3e3fd] text-[#174ea6] flex items-center justify-center font-bold">
                    <?= e(strtoupper(substr($user['name'] ?? 'U', 0, 1))) ?>
                </div>

            </header>

            <!-- Content -->
            <div class="max-w-7xl mx-auto px-5 md:px-8 pb-12">

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">

                    <div>
                        <p class="text-sm text-gray-500 mb-2">
                            Workspace / My Resumes
                        </p>

                        <h1 class="text-3xl font-bold tracking-tight">
                            My Resumes
                        </h1>

                        <p class="text-gray-500 text-sm mt-2">
                            Manage your professional resumes in one place.
                        </p>
                    </div>

                    <a href="create-resume.php"
                        class="inline-flex items-center justify-center gap-2 bg-[#0b57d0] hover:bg-[#0842a0] text-white px-6 py-3 rounded-full text-sm font-semibold transition shadow-sm">
                        <span class="text-lg">+</span>
                        Create Resume
                    </a>

                </div>

                <!-- Notifications -->
                <?php if ($success): ?>
                    <div class="bg-green-50 border border-green-100 text-green-800 rounded-xl px-5 py-4 mb-6 text-sm">
                        <?= e($success) ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="bg-red-50 border border-red-100 text-red-700 rounded-xl px-5 py-4 mb-6 text-sm">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <!-- Resume summary -->
                <div class="bg-white rounded-2xl border border-gray-100 p-6 mb-7">

                    <div class="flex items-center justify-between">

                        <div>
                            <p class="text-sm text-gray-500 mb-2">
                                Total resumes
                            </p>

                            <h2 class="text-3xl font-bold">
                                <?= $resumeCount ?>
                            </h2>
                        </div>

                        <div class="w-14 h-14 rounded-2xl bg-[#e8f0fe] text-[#1967d2] flex items-center justify-center text-2xl">
                            ▤
                        </div>

                    </div>

                </div>

                <!-- Resume heading -->
                <div class="flex items-center justify-between mb-5">

                    <div>
                        <h2 class="text-lg font-bold">
                            Your documents
                        </h2>

                        <p class="text-sm text-gray-500 mt-1">
                            Your saved resume documents
                        </p>
                    </div>

                    <?php if ($resumeCount > 0): ?>
                        <span class="text-sm text-gray-500">
                            <?= $resumeCount ?> <?= $resumeCount === 1 ? 'resume' : 'resumes' ?>
                        </span>
                    <?php endif; ?>

                </div>

                <?php if ($resumeCount > 0): ?>

                    <div id="resumeGrid" class="grid sm:grid-cols-2 xl:grid-cols-3 gap-5">

                        <?php foreach ($resumes as $resume): ?>

                            <div class="resume-card searchable-item bg-white border border-gray-200 rounded-2xl p-6"
                                data-title="<?= e(strtolower($resume['title'])) ?>">

                                <div class="flex items-start justify-between mb-6">

                                    <div class="w-12 h-14 bg-[#f1f3f4] rounded-lg flex items-center justify-center text-[#5f6368] font-bold text-sm border border-gray-200">
                                        CV
                                    </div>

                                    <span class="text-xs font-semibold bg-[#e8f0fe] text-[#1967d2] px-3 py-1.5 rounded-full">
                                        <?= e(ucfirst($resume['template'] ?? 'Simple')) ?>
                                    </span>

                                </div>

                                <h3 class="text-lg font-bold mb-2 break-words">
                                    <?= e($resume['title']) ?>
                                </h3>

                                <p class="text-xs text-gray-500 mb-1">
                                    Created <?= date('d M Y', strtotime($resume['created_at'])) ?>
                                </p>

                                <p class="text-xs text-gray-400 mb-6">
                                    Updated <?= date('d M Y', strtotime($resume['updated_at'])) ?>
                                </p>

                                <div class="border-t border-gray-100 pt-4 flex flex-wrap gap-2">

                                    <a href="view-resume.php?id=<?= (int) $resume['id'] ?>"
                                        class="flex-1 text-center bg-[#0b57d0] hover:bg-[#0842a0] text-white px-3 py-2.5 rounded-full text-sm font-semibold transition">
                                        View
                                    </a>

                                    <a href="edit-resume.php?id=<?= (int) $resume['id'] ?>"
                                        class="flex-1 text-center bg-[#f1f3f4] hover:bg-[#e8eaed] text-gray-700 px-3 py-2.5 rounded-full text-sm font-semibold transition">
                                        Edit
                                    </a>

                                    <form method="POST"
                                        action="resumes.php"
                                        onsubmit="return confirm('Are you sure you want to delete this resume? This action cannot be undone.');">

                                        <input type="hidden" name="resume_id"
                                            value="<?= (int) $resume['id'] ?>">

                                        <button
                                            type="submit"
                                            name="delete_resume"
                                            value="1"
                                            class="px-3 py-2.5 rounded-full bg-red-50 hover:bg-red-100 text-red-600 text-sm font-semibold transition">
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <div id="noSearchResults" class="hidden bg-white rounded-2xl border border-gray-200 p-10 text-center mt-5">
                        <h3 class="font-bold text-lg mb-2">No matching resumes</h3>
                        <p class="text-sm text-gray-500">Try searching with another resume title.</p>
                    </div>

                <?php else: ?>

                    <!-- Empty state -->
                    <div class="bg-white border border-gray-200 rounded-2xl p-10 md:p-16 text-center">

                        <div class="w-20 h-20 rounded-3xl bg-[#e8f0fe] text-[#1967d2] flex items-center justify-center text-3xl font-bold mx-auto mb-6">
                            CV
                        </div>

                        <h3 class="text-xl font-bold mb-3">
                            Your first resume starts here
                        </h3>

                        <p class="text-gray-500 text-sm max-w-md mx-auto mb-7">
                            Create a professional resume, organize your experience and prepare for your next job opportunity.
                        </p>

                        <a href="create-resume.php"
                            class="inline-flex items-center gap-2 bg-[#0b57d0] hover:bg-[#0842a0] text-white px-7 py-3 rounded-full text-sm font-semibold transition">
                            <span class="text-lg">+</span>
                            Create Your First Resume
                        </a>

                    </div>

                <?php endif; ?>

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
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('mobile-open');
        }

        // Search resumes.
        const searchInput = document.getElementById('resumeSearch');
        const resumeCards = document.querySelectorAll('.searchable-item');
        const noResults = document.getElementById('noSearchResults');

        if (searchInput) {
            searchInput.addEventListener('input', function() {

                const searchTerm = this.value.toLowerCase().trim();
                let visibleCount = 0;

                resumeCards.forEach(function(card) {

                    const title = card.dataset.title || '';
                    const matches = title.includes(searchTerm);

                    card.style.display = matches ? '' : 'none';

                    if (matches) {
                        visibleCount++;
                    }
                });

                if (noResults) {
                    noResults.classList.toggle(
                        'hidden',
                        visibleCount > 0 || searchTerm === ''
                    );
                }

            });
        }
    </script>

</body>

</html>