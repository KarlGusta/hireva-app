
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
    "SELECT *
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

$error = '';

$title = $resume['title'];

$fields = [
    'full_name',
    'email',
    'phone',
    'location',
    'professional_title',
    'summary',
    'experience',
    'education',
    'skills'
];

foreach ($fields as $field) {
    $$field = $data[$field] ?? '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');

    foreach ($fields as $field) {
        $$field = trim($_POST[$field] ?? '');
    }

    if ($title === '') {
        $error = 'Please enter a resume title.';
    } elseif ($full_name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid name and email address.';
    } else {

        $content = [];

        foreach ($fields as $field) {
            $content[$field] = $$field;
        }

        try {

            $stmt = $pdo->prepare(
                "UPDATE resumes
                 SET title = ?, content = ?
                 WHERE id = ? AND user_id = ?"
            );

            $stmt->execute([
                $title,
                json_encode($content, JSON_UNESCAPED_UNICODE),
                $resumeId,
                $user['id']
            ]);

            header('Location: view-resume.php?id=' . $resumeId);
            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $error = 'Unable to update your resume. Please try again.';
        }
    }
}

function edit_value(string $field): string
{
    global $title;

    if ($field === 'title') {
        return htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    }

    return htmlspecialchars(
        (string) ($GLOBALS[$field] ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Resume | Hireva</title>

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

<header class="bg-white border-b border-gray-100">
    <div class="max-w-5xl mx-auto px-5 py-5 flex justify-between items-center">

        <a href="dashboard.php" class="text-2xl font-extrabold">
            Hireva<span class="text-brand">.</span>
        </a>

        <a href="resumes.php" class="text-sm font-semibold text-gray-600 hover:text-brand">
            Back to My Resumes
        </a>

    </div>
</header>

<main class="max-w-4xl mx-auto px-5 py-10">

    <div class="mb-8">
        <p class="text-sm font-semibold text-brand mb-2">
            RESUME BUILDER
        </p>

        <h1 class="text-3xl font-extrabold mb-3">
            Edit your resume
        </h1>

        <p class="text-gray-500">
            Update your information and save your changes.
        </p>
    </div>

    <?php if ($error): ?>
        <div class="bg-red-50 border border-red-100 text-red-700 rounded-xl p-4 mb-6">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="edit-resume.php?id=<?= (int) $resumeId ?>" class="space-y-8">

        <section class="bg-white border border-gray-100 rounded-2xl p-7">

            <h2 class="text-xl font-bold mb-6">
                Resume information
            </h2>

            <label class="block text-sm font-semibold mb-2">
                Resume title
            </label>

            <input
                type="text"
                name="title"
                value="<?= edit_value('title') ?>"
                maxlength="190"
                required
                class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none"
            >

        </section>

        <section class="bg-white border border-gray-100 rounded-2xl p-7">

            <h2 class="text-xl font-bold mb-6">
                Personal information
            </h2>

            <div class="grid md:grid-cols-2 gap-5">

                <div>
                    <label class="block text-sm font-semibold mb-2">Full name</label>
                    <input type="text" name="full_name" value="<?= edit_value('full_name') ?>" required maxlength="150"
                           class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2">Email address</label>
                    <input type="email" name="email" value="<?= edit_value('email') ?>" required maxlength="190"
                           class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2">Phone number</label>
                    <input type="text" name="phone" value="<?= edit_value('phone') ?>" maxlength="50"
                           class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2">Location</label>
                    <input type="text" name="location" value="<?= edit_value('location') ?>" maxlength="150"
                           class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none">
                </div>

            </div>

        </section>

        <section class="bg-white border border-gray-100 rounded-2xl p-7">

            <h2 class="text-xl font-bold mb-6">
                Professional profile
            </h2>

            <label class="block text-sm font-semibold mb-2">
                Professional title
            </label>

            <input type="text" name="professional_title" value="<?= edit_value('professional_title') ?>" maxlength="190"
                   class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none mb-5">

            <label class="block text-sm font-semibold mb-2">
                Professional summary
            </label>

            <textarea name="summary" rows="5"
                      class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none"><?= edit_value('summary') ?></textarea>

        </section>

        <section class="bg-white border border-gray-100 rounded-2xl p-7">

            <h2 class="text-xl font-bold mb-6">
                Work experience
            </h2>

            <textarea name="experience" rows="8"
                      class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none"><?= edit_value('experience') ?></textarea>

        </section>

        <section class="bg-white border border-gray-100 rounded-2xl p-7">

            <h2 class="text-xl font-bold mb-6">
                Education
            </h2>

            <textarea name="education" rows="5"
                      class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none"><?= edit_value('education') ?></textarea>

        </section>

        <section class="bg-white border border-gray-100 rounded-2xl p-7">

            <h2 class="text-xl font-bold mb-6">
                Skills
            </h2>

            <textarea name="skills" rows="4"
                      class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none"><?= edit_value('skills') ?></textarea>

        </section>

        <div class="flex flex-col sm:flex-row gap-4">

            <button type="submit"
                    class="flex-1 bg-brand text-white py-4 rounded-xl font-bold hover:bg-purple-800 transition">
                Save Changes
            </button>

            <a href="view-resume.php?id=<?= (int) $resumeId ?>"
               class="px-8 py-4 rounded-xl border border-gray-200 bg-white text-center font-semibold">
                Cancel
            </a>

        </div>

    </form>

</main>

</body>
</html>
