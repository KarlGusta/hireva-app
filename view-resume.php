
<?php

require_once __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();

if (!$user) {
    header('Location: login.php');
    exit;
}

$resumeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$resumeId) {
    header('Location: resumes.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT id, title, content, created_at, updated_at
     FROM resumes
     WHERE id = ? AND user_id = ?
     LIMIT 1"
);

$stmt->execute([$resumeId, $user['id']]);

$resume = $stmt->fetch();

if (!$resume) {
    http_response_code(404);
    exit('Resume not found.');
}

$data = json_decode($resume['content'] ?? '', true);

if (!is_array($data)) {
    $data = [];
}

function resume_value(array $data, string $key): string
{
    return htmlspecialchars((string) ($data[$key] ?? ''), ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= resume_value(['title' => $resume['title']], 'title') ?> | Hireva</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        @media print {
            body {
                background: white !important;
            }

            .no-print {
                display: none !important;
            }

            .resume-paper {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                max-width: 100% !important;
            }

            @page {
                margin: 15mm;
            }
        }
    </style>
</head>

<body class="bg-[#F3F1F8] min-h-screen">

<header class="no-print bg-white border-b border-gray-100">
    <div class="max-w-6xl mx-auto px-5 py-5 flex justify-between items-center">

        <a href="dashboard.php" class="text-2xl font-extrabold text-[#172033]">
            Hireva<span class="text-[#6741D9]">.</span>
        </a>

        <div class="flex gap-3">

            <a href="dashboard.php"
               class="px-4 py-2 rounded-lg border border-gray-200 text-sm font-semibold">
                Dashboard
            </a>

            <button onclick="window.print()"
                    class="px-5 py-2 rounded-lg bg-[#6741D9] text-white text-sm font-bold">
                Download PDF / Print
            </button>

        </div>

    </div>
</header>

<main class="max-w-5xl mx-auto px-5 py-10">

    <div class="no-print mb-6">
        <h1 class="text-2xl font-extrabold text-[#172033]">
            Resume Preview
        </h1>

        <p class="text-gray-500 text-sm mt-1">
            Review your resume before downloading or printing it.
        </p>
    </div>

    <article class="resume-paper bg-white max-w-4xl mx-auto shadow-xl border border-gray-100 p-8 md:p-14">

        <!-- Header -->
        <header class="border-b-2 border-[#6741D9] pb-6 mb-7">

            <h1 class="text-3xl md:text-4xl font-extrabold text-[#172033] mb-2">
                <?= resume_value($data, 'full_name') ?>
            </h1>

            <?php if (!empty($data['professional_title'])): ?>
                <p class="text-lg font-semibold text-[#6741D9] mb-4">
                    <?= resume_value($data, 'professional_title') ?>
                </p>
            <?php endif; ?>

            <div class="flex flex-wrap gap-x-5 gap-y-2 text-sm text-gray-600">

                <?php if (!empty($data['email'])): ?>
                    <span><?= resume_value($data, 'email') ?></span>
                <?php endif; ?>

                <?php if (!empty($data['phone'])): ?>
                    <span><?= resume_value($data, 'phone') ?></span>
                <?php endif; ?>

                <?php if (!empty($data['location'])): ?>
                    <span><?= resume_value($data, 'location') ?></span>
                <?php endif; ?>

            </div>

        </header>

        <!-- Summary -->
        <?php if (!empty($data['summary'])): ?>

            <section class="mb-8">

                <h2 class="text-sm font-extrabold uppercase tracking-widest text-[#6741D9] mb-3">
                    Professional Summary
                </h2>

                <p class="text-gray-700 text-sm leading-7 whitespace-pre-line">
                    <?= resume_value($data, 'summary') ?>
                </p>

            </section>

        <?php endif; ?>

        <!-- Experience -->
        <?php if (!empty($data['experience'])): ?>

            <section class="mb-8">

                <h2 class="text-sm font-extrabold uppercase tracking-widest text-[#6741D9] mb-3">
                    Work Experience
                </h2>

                <div class="text-gray-700 text-sm leading-7 whitespace-pre-line">
                    <?= resume_value($data, 'experience') ?>
                </div>

            </section>

        <?php endif; ?>

        <!-- Education -->
        <?php if (!empty($data['education'])): ?>

            <section class="mb-8">

                <h2 class="text-sm font-extrabold uppercase tracking-widest text-[#6741D9] mb-3">
                    Education
                </h2>

                <div class="text-gray-700 text-sm leading-7 whitespace-pre-line">
                    <?= resume_value($data, 'education') ?>
                </div>

            </section>

        <?php endif; ?>

        <!-- Skills -->
        <?php if (!empty($data['skills'])): ?>

            <section class="mb-8">

                <h2 class="text-sm font-extrabold uppercase tracking-widest text-[#6741D9] mb-3">
                    Skills
                </h2>

                <div class="text-gray-700 text-sm leading-7 whitespace-pre-line">
                    <?= resume_value($data, 'skills') ?>
                </div>

            </section>

        <?php endif; ?>

        <footer class="border-t border-gray-200 pt-4 mt-10 text-xs text-gray-400">
            Resume created with Hireva
        </footer>

    </article>

    <div class="no-print max-w-4xl mx-auto mt-6 flex flex-wrap gap-3">

        <a href="create-resume.php"
           class="px-5 py-3 bg-white border border-gray-200 rounded-xl text-sm font-semibold">
            Create Another Resume
        </a>

        <a href="resumes.php"
           class="px-5 py-3 bg-white border border-gray-200 rounded-xl text-sm font-semibold">
            My Resumes
        </a>

    </div>

</main>

</body>
</html>
