
<?php

require_once __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();

if (!$user) {
    header('Location: login.php');
    exit;
}

$error = '';
$title = 'My Resume';
$fullName = $user['name'];
$email = $user['email'];
$phone = '';
$location = '';
$professionalTitle = '';
$summary = '';
$experience = '';
$education = '';
$skills = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? 'My Resume');
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $professionalTitle = trim($_POST['professional_title'] ?? '');
    $summary = trim($_POST['summary'] ?? '');
    $experience = trim($_POST['experience'] ?? '');
    $education = trim($_POST['education'] ?? '');
    $skills = trim($_POST['skills'] ?? '');

    if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid name and email address.';
    } elseif ($title === '') {
        $error = 'Please enter a resume title.';
    } else {

        $content = [
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'location' => $location,
            'professional_title' => $professionalTitle,
            'summary' => $summary,
            'experience' => $experience,
            'education' => $education,
            'skills' => $skills
        ];

        try {

            $stmt = $pdo->prepare(
                "INSERT INTO resumes (user_id, title, template, content)
                 VALUES (?, ?, 'simple', ?)"
            );

            $stmt->execute([
                $user['id'],
                $title,
                json_encode($content, JSON_UNESCAPED_UNICODE)
            ]);

            $resumeId = $pdo->lastInsertId();

            header('Location: view-resume.php?id=' . $resumeId);
            exit;

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $error = 'Unable to save your resume. Please try again.';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Resume | Hireva</title>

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

        <a href="dashboard.php" class="text-sm font-semibold text-gray-600 hover:text-brand">
            Back to Dashboard
        </a>

    </div>
</header>

<main class="max-w-4xl mx-auto px-5 py-10">

    <div class="mb-8">
        <p class="text-sm font-semibold text-brand mb-2">
            RESUME BUILDER
        </p>

        <h1 class="text-3xl font-extrabold mb-3">
            Create your professional resume
        </h1>

        <p class="text-gray-500">
            Add your details below to build your resume. You can improve and update it later.
        </p>
    </div>

    <?php if ($error): ?>
        <div class="bg-red-50 border border-red-100 text-red-700 rounded-xl p-4 mb-6">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="create-resume.php" class="space-y-8">

        <!-- Resume information -->
        <section class="bg-white border border-gray-100 rounded-2xl p-7">

            <h2 class="text-xl font-bold mb-6">
                Resume information
            </h2>

            <div>
                <label class="block text-sm font-semibold mb-2">
                    Resume title
                </label>

                <input
                    type="text"
                    name="title"
                    value="<?= htmlspecialchars($title) ?>"
                    maxlength="190"
                    required
                    placeholder="e.g. Software Developer Resume"
                    class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none"
                >
            </div>

        </section>

        <!-- Personal details -->
        <section class="bg-white border border-gray-100 rounded-2xl p-7">

            <h2 class="text-xl font-bold mb-2">
                Personal information
            </h2>

            <p class="text-sm text-gray-500 mb-6">
                Enter the contact information you want employers to see.
            </p>

            <div class="grid md:grid-cols-2 gap-5">

                <div>
                    <label class="block text-sm font-semibold mb-2">
                        Full name
                    </label>

                    <input
                        type="text"
                        name="full_name"
                        value="<?= htmlspecialchars($fullName) ?>"
                        required
                        maxlength="150"
                        class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none"
                    >
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2">
                        Email address
                    </label>

                    <input
                        type="email"
                        name="email"
                        value="<?= htmlspecialchars($email) ?>"
                        required
                        maxlength="190"
                        class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none"
                    >
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2">
                        Phone number
                    </label>

                    <input
                        type="text"
                        name="phone"
                        value="<?= htmlspecialchars($phone) ?>"
                        maxlength="50"
                        placeholder="Your phone number"
                        class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none"
                    >
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2">
                        Location
                    </label>

                    <input
                        type="text"
                        name="location"
                        value="<?= htmlspecialchars($location) ?>"
                        maxlength="150"
                        placeholder="City, Country"
                        class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none"
                    >
                </div>

            </div>

        </section>

        <!-- Professional summary -->
        <section class="bg-white border border-gray-100 rounded-2xl p-7">

            <h2 class="text-xl font-bold mb-2">
                Professional profile
            </h2>

            <p class="text-sm text-gray-500 mb-6">
                Introduce yourself and highlight your professional strengths.
            </p>

            <div>
                <label class="block text-sm font-semibold mb-2">
                    Professional title
                </label>

                <input
                    type="text"
                    name="professional_title"
                    value="<?= htmlspecialchars($professionalTitle) ?>"
                    maxlength="190"
                    placeholder="e.g. Software Engineer"
                    class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none mb-5"
                >
            </div>

            <div>
                <label class="block text-sm font-semibold mb-2">
                    Professional summary
                </label>

                <textarea
                    name="summary"
                    rows="5"
                    placeholder="Write a short summary of your experience, skills and career achievements..."
                    class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none"
                ><?= htmlspecialchars($summary) ?></textarea>
            </div>

        </section>

        <!-- Work experience -->
        <section class="bg-white border border-gray-100 rounded-2xl p-7">

            <h2 class="text-xl font-bold mb-2">
                Work experience
            </h2>

            <p class="text-sm text-gray-500 mb-6">
                Include your previous jobs, responsibilities and achievements.
            </p>

            <label class="block text-sm font-semibold mb-2">
                Employment history
            </label>

            <textarea
                name="experience"
                rows="8"
                placeholder="Job Title | Company Name | Dates

Describe your responsibilities and achievements.

Job Title | Previous Company | Dates

Describe your responsibilities and achievements."
                class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none"
            ><?= htmlspecialchars($experience) ?></textarea>

        </section>

        <!-- Education -->
        <section class="bg-white border border-gray-100 rounded-2xl p-7">

            <h2 class="text-xl font-bold mb-2">
                Education
            </h2>

            <p class="text-sm text-gray-500 mb-6">
                Add your academic qualifications and relevant training.
            </p>

            <label class="block text-sm font-semibold mb-2">
                Education history
            </label>

            <textarea
                name="education"
                rows="5"
                placeholder="Qualification | Institution | Year

Add relevant education and training."
                class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none"
            ><?= htmlspecialchars($education) ?></textarea>

        </section>

        <!-- Skills -->
        <section class="bg-white border border-gray-100 rounded-2xl p-7">

            <h2 class="text-xl font-bold mb-2">
                Skills
            </h2>

            <p class="text-sm text-gray-500 mb-6">
                List your technical, professional and transferable skills.
            </p>

            <textarea
                name="skills"
                rows="4"
                placeholder="e.g. Project Management, JavaScript, Communication, Data Analysis"
                class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none"
            ><?= htmlspecialchars($skills) ?></textarea>

        </section>

        <!-- Submit -->
        <div class="flex flex-col sm:flex-row gap-4">

            <button
                type="submit"
                class="flex-1 bg-brand text-white py-4 rounded-xl font-bold hover:bg-purple-800 transition"
            >
                Save and Preview Resume
            </button>

            <a
                href="dashboard.php"
                class="px-8 py-4 rounded-xl border border-gray-200 bg-white text-center font-semibold hover:bg-gray-50"
            >
                Cancel
            </a>

        </div>

    </form>

</main>

</body>
</html>
