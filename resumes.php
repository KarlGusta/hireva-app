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

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Resumes | Hireva</title>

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
                <a href="dashboard.php" class="text-2xl font-extrabold">
                    Hireva<span class="text-brand">.</span>
                </a>
            </div>

            <nav class="px-4 space-y-2 flex-1">

                <a href="dashboard.php"
                    class="block px-4 py-3 rounded-xl text-gray-600 hover:bg-gray-50">
                    Dashboard
                </a>

                <a href="resumes.php"
                    class="block px-4 py-3 rounded-xl bg-purple-50 text-brand font-semibold">
                    My Resumes
                </a>

                <a href="resume-checker.php"
                    class="block px-4 py-3 rounded-xl text-gray-600 hover:bg-gray-50">
                    Resume Checker
                </a>

                <a href="analysis-history.php"
                    class="block px-4 py-3 rounded-xl text-gray-600 hover:bg-gray-50">
                    Analysis History
                </a>

                <a href="subscription.php"
                    class="block px-4 py-3 rounded-xl text-gray-600 hover:bg-gray-50">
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

            <header class="bg-white border-b border-gray-100 px-6 lg:px-10 py-5 flex justify-between items-center">

                <h1 class="text-xl font-bold">
                    My Resumes
                </h1>

                <a href="create-resume.php"
                    class="bg-brand text-white px-5 py-3 rounded-xl text-sm font-bold hover:bg-purple-800 transition">
                    + Create Resume
                </a>

            </header>

            <div class="max-w-7xl mx-auto p-6 lg:p-10">

                <div class="mb-8">
                    <h2 class="text-3xl font-extrabold mb-2">
                        Your resumes
                    </h2>

                    <p class="text-gray-500">
                        Create, manage and download your professional resumes.
                    </p>
                </div>

                <?php if ($success): ?>
                    <div class="bg-green-50 border border-green-100 text-green-700 rounded-xl p-4 mb-6">
                        <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="bg-red-50 border border-red-100 text-red-700 rounded-xl p-4 mb-6">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if (count($resumes) > 0): ?>

                    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-6">

                        <?php foreach ($resumes as $resume): ?>

                            <div class="bg-white border border-gray-100 rounded-2xl p-6 shadow-sm">

                                <div class="w-12 h-12 rounded-xl bg-purple-50 text-brand flex items-center justify-center text-xl font-bold mb-5">
                                    CV
                                </div>

                                <h3 class="text-lg font-bold mb-2">
                                    <?= htmlspecialchars($resume['title']) ?>
                                </h3>

                                <p class="text-sm text-gray-500 mb-1">
                                    Template: <?= htmlspecialchars(ucfirst($resume['template'])) ?>
                                </p>

                                <p class="text-xs text-gray-400 mb-6">
                                    Last updated:
                                    <?= date('d M Y', strtotime($resume['updated_at'])) ?>
                                </p>

                                <div class="flex flex-wrap gap-2">

                                    <a href="view-resume.php?id=<?= (int) $resume['id'] ?>"
                                        class="flex-1 text-center bg-brand text-white px-4 py-2.5 rounded-lg text-sm font-semibold hover:bg-purple-800">
                                        View
                                    </a>

                                    <a href="edit-resume.php?id=<?= (int) $resume['id'] ?>"
                                        class="px-4 py-2.5 rounded-lg border border-gray-200 text-sm font-semibold hover:bg-gray-50">
                                        Edit
                                    </a>

                                    <form method="POST"
                                        action="resumes.php"
                                        onsubmit="return confirm('Are you sure you want to delete this resume?');">

                                        <input type="hidden" name="resume_id"
                                            value="<?= (int) $resume['id'] ?>">

                                        <button
                                            type="submit"
                                            name="delete_resume"
                                            value="1"
                                            class="px-4 py-2.5 rounded-lg border border-red-200 text-red-600 text-sm font-semibold hover:bg-red-50">
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="bg-white border border-gray-100 rounded-2xl p-12 text-center">

                        <div class="w-16 h-16 rounded-2xl bg-purple-50 text-brand flex items-center justify-center text-2xl font-bold mx-auto mb-5">
                            CV
                        </div>

                        <h3 class="text-xl font-bold mb-2">
                            No resumes yet
                        </h3>

                        <p class="text-gray-500 text-sm mb-6">
                            Create your first professional resume to get started.
                        </p>

                        <a href="create-resume.php"
                            class="inline-block bg-brand text-white px-6 py-3 rounded-xl font-bold hover:bg-purple-800">
                            Create Your First Resume
                        </a>

                    </div>

                <?php endif; ?>

            </div>

        </main>

    </div>

</body>

</html>