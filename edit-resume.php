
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

$templates = [
    'professional' => [
        'name' => 'Professional',
        'description' => 'Traditional, polished and ATS-friendly.',
        'color' => '#2563EB'
    ],
    'modern' => [
        'name' => 'Modern',
        'description' => 'Contemporary layout with clean blue accents.',
        'color' => '#0D9488'
    ],
    'minimal' => [
        'name' => 'Minimal',
        'description' => 'Simple black-and-white design.',
        'color' => '#374151'
    ],
    'executive' => [
        'name' => 'Executive',
        'description' => 'Refined design for senior professionals.',
        'color' => '#1F2937'
    ],
    'creative' => [
        'name' => 'Creative',
        'description' => 'Distinctive styling with readable sections.',
        'color' => '#7C3AED'
    ]
];

$selectedTemplate = $resume['template'] ?? 'professional';

if (!array_key_exists($selectedTemplate, $templates)) {
    $selectedTemplate = 'professional';
}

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

    $selectedTemplate = $_POST['template'] ?? 'professional';

    foreach ($fields as $field) {
        $$field = trim($_POST[$field] ?? '');
    }

    if (!array_key_exists($selectedTemplate, $templates)) {
        $error = 'Please select a valid resume template.';
    } elseif ($title === '') {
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
                 SET title = ?, template = ?, content = ?
                 WHERE id = ? AND user_id = ?"
            );

            $stmt->execute([
                $title,
                $selectedTemplate,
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

function edit_escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Resume | Hireva</title>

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
        }

        button, input, textarea, select {
            font-family: 'Space Grotesk', sans-serif;
        }

        .topbar {
            height: 72px;
            background: #f6f8fc;
        }

        .sidebar {
            width: 260px;
            flex-shrink: 0;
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
            justify-content: center;
            gap: 10px;
            transition: background 0.2s;
        }

        .primary-button:hover {
            background: #a8d8f5;
        }

        .form-input {
            width: 100%;
            border: 1px solid #dadce0;
            border-radius: 10px;
            padding: 13px 15px;
            background: white;
            outline: none;
            font-size: 14px;
            transition: border 0.2s, box-shadow 0.2s;
        }

        .form-input:focus {
            border-color: #4285f4;
            box-shadow: 0 0 0 2px rgba(66, 133, 244, 0.12);
        }

        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #3c4043;
        }

        .template-card {
            transition: all 0.2s ease;
        }

        .template-card:has(input:checked) {
            border-color: #4285f4;
            background: #f1f6ff;
            box-shadow: 0 0 0 2px rgba(66, 133, 244, 0.12);
        }

        .template-card:hover {
            border-color: #8ab4f8;
        }

        .template-card input {
            accent-color: #4285f4;
        }

        @media (max-width: 767px) {

            .sidebar {
                width: 72px;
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

    <div class="search-box flex items-center gap-3 px-5 flex-1 max-w-2xl ml-3">

        <svg width="21" height="21" viewBox="0 0 24 24"
             fill="none" stroke="#5f6368" stroke-width="2">

            <circle cx="11" cy="11" r="7"/>
            <path d="m20 20-4-4"/>

        </svg>

        <input type="text"
               id="pageSearch"
               placeholder="Search this page"
               class="bg-transparent outline-none border-none w-full text-sm text-slate-700 placeholder:text-slate-500">

    </div>

    <div class="ml-auto flex items-center gap-2">

        <a href="subscription.php"
           class="hidden sm:block text-sm text-slate-600 hover:bg-slate-200 rounded-full px-4 py-2">
            Subscription
        </a>

        <div class="w-10 h-10 rounded-full bg-blue-600 text-white flex items-center justify-center font-semibold">
            <?= strtoupper(substr($user['name'], 0, 1)) ?>
        </div>

    </div>

</header>


<div class="flex min-h-screen">

    <!-- Sidebar -->

    <aside id="sidebar" class="sidebar bg-[#f6f8fc] pt-5">

        <div class="px-3 mb-7">

            <a href="create-resume.php" class="primary-button shadow-sm">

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

            <a href="dashboard.php" class="nav-link">

                <svg width="21" height="21" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="1.8">

                    <rect x="3" y="3" width="8" height="8" rx="1"/>
                    <rect x="13" y="3" width="8" height="5" rx="1"/>
                    <rect x="13" y="10" width="8" height="11" rx="1"/>
                    <rect x="3" y="13" width="8" height="8" rx="1"/>

                </svg>

                <span class="nav-label">Dashboard</span>

            </a>

            <a href="resumes.php" class="nav-link active">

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

        <div class="max-w-5xl mx-auto">

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">

                <div>

                    <p class="text-sm text-slate-500">
                        My Resumes / Edit
                    </p>

                    <h1 class="text-3xl font-semibold text-slate-800 mt-1">
                        Edit your resume
                    </h1>

                    <p class="text-slate-500 mt-2 text-sm">
                        Update your information and customize your resume design.
                    </p>

                </div>

                <a href="resumes.php"
                   class="text-sm font-semibold text-slate-600 hover:text-blue-600">
                    Back to My Resumes
                </a>

            </div>


            <?php if ($error): ?>

                <div class="bg-red-50 border border-red-100 text-red-700 rounded-xl p-4 mb-6">
                    <?= edit_escape($error) ?>
                </div>

            <?php endif; ?>


            <form method="POST"
                  action="edit-resume.php?id=<?= (int) $resumeId ?>"
                  class="space-y-6">


                <!-- Resume information -->

                <section class="content-card p-6 md:p-8 searchable-section">

                    <div class="mb-6">

                        <h2 class="text-lg font-semibold">
                            Resume information
                        </h2>

                        <p class="text-sm text-slate-500 mt-1">
                            Give your resume a recognizable name.
                        </p>

                    </div>

                    <label class="form-label">
                        Resume title
                    </label>

                    <input
                        type="text"
                        name="title"
                        value="<?= edit_value('title') ?>"
                        maxlength="190"
                        required
                        class="form-input"
                    >

                </section>


                <!-- Template selection -->

                <section class="content-card p-6 md:p-8 searchable-section">

                    <div class="mb-6">

                        <h2 class="text-lg font-semibold">
                            Resume design
                        </h2>

                        <p class="text-sm text-slate-500 mt-1">
                            Choose how your resume should look.
                        </p>

                    </div>

                    <div class="grid sm:grid-cols-2 gap-4">

                        <?php foreach ($templates as $key => $template): ?>

                            <label class="template-card border border-slate-200 rounded-xl p-4 cursor-pointer">

                                <div class="flex justify-between items-center mb-4">

                                    <span class="font-semibold text-sm">
                                        <?= edit_escape($template['name']) ?>
                                    </span>

                                    <input
                                        type="radio"
                                        name="template"
                                        value="<?= edit_escape($key) ?>"
                                        <?= $selectedTemplate === $key ? 'checked' : '' ?>
                                    >

                                </div>

                                <div class="bg-white border border-slate-200 rounded-lg p-3 h-32 overflow-hidden">

                                    <div class="flex items-center gap-2 mb-3">

                                        <div class="w-8 h-8 rounded-full"
                                             style="background: <?= edit_escape($template['color']) ?>;">
                                        </div>

                                        <div class="flex-1">

                                            <div class="h-2 rounded w-2/3 mb-1"
                                                 style="background: <?= edit_escape($template['color']) ?>;">
                                            </div>

                                            <div class="h-1.5 bg-gray-200 rounded w-1/2"></div>

                                        </div>

                                    </div>

                                    <div class="space-y-2">

                                        <div class="h-1.5 rounded w-1/3"
                                             style="background: <?= edit_escape($template['color']) ?>;">
                                        </div>

                                        <div class="h-1 bg-gray-200 rounded w-full"></div>
                                        <div class="h-1 bg-gray-200 rounded w-5/6"></div>

                                        <div class="h-1.5 rounded w-1/3 mt-3"
                                             style="background: <?= edit_escape($template['color']) ?>;">
                                        </div>

                                        <div class="h-1 bg-gray-200 rounded w-full"></div>
                                        <div class="h-1 bg-gray-200 rounded w-4/5"></div>

                                    </div>

                                </div>

                                <p class="text-xs text-slate-500 mt-3">
                                    <?= edit_escape($template['description']) ?>
                                </p>

                            </label>

                        <?php endforeach; ?>

                    </div>

                </section>


                <!-- Personal information -->

                <section class="content-card p-6 md:p-8 searchable-section">

                    <div class="mb-6">

                        <h2 class="text-lg font-semibold">
                            Personal information
                        </h2>

                        <p class="text-sm text-slate-500 mt-1">
                            Add your contact details.
                        </p>

                    </div>

                    <div class="grid md:grid-cols-2 gap-5">

                        <div>

                            <label class="form-label">Full name</label>

                            <input type="text"
                                   name="full_name"
                                   value="<?= edit_value('full_name') ?>"
                                   required
                                   maxlength="150"
                                   class="form-input">

                        </div>

                        <div>

                            <label class="form-label">Email address</label>

                            <input type="email"
                                   name="email"
                                   value="<?= edit_value('email') ?>"
                                   required
                                   maxlength="190"
                                   class="form-input">

                        </div>

                        <div>

                            <label class="form-label">Phone number</label>

                            <input type="text"
                                   name="phone"
                                   value="<?= edit_value('phone') ?>"
                                   maxlength="50"
                                   class="form-input">

                        </div>

                        <div>

                            <label class="form-label">Location</label>

                            <input type="text"
                                   name="location"
                                   value="<?= edit_value('location') ?>"
                                   maxlength="150"
                                   class="form-input">

                        </div>

                    </div>

                </section>


                <!-- Professional profile -->

                <section class="content-card p-6 md:p-8 searchable-section">

                    <div class="mb-6">

                        <h2 class="text-lg font-semibold">
                            Professional profile
                        </h2>

                        <p class="text-sm text-slate-500 mt-1">
                            Introduce your professional background.
                        </p>

                    </div>

                    <label class="form-label">
                        Professional title
                    </label>

                    <input
                        type="text"
                        name="professional_title"
                        value="<?= edit_value('professional_title') ?>"
                        maxlength="190"
                        class="form-input mb-5"
                    >

                    <label class="form-label">
                        Professional summary
                    </label>

                    <textarea
                        name="summary"
                        rows="5"
                        class="form-input"
                    ><?= edit_value('summary') ?></textarea>

                </section>


                <!-- Work experience -->

                <section class="content-card p-6 md:p-8 searchable-section">

                    <h2 class="text-lg font-semibold mb-2">
                        Work experience
                    </h2>

                    <p class="text-sm text-slate-500 mb-5">
                        Include your previous roles, responsibilities and achievements.
                    </p>

                    <textarea
                        name="experience"
                        rows="8"
                        class="form-input"
                    ><?= edit_value('experience') ?></textarea>

                </section>


                <!-- Education -->

                <section class="content-card p-6 md:p-8 searchable-section">

                    <h2 class="text-lg font-semibold mb-2">
                        Education
                    </h2>

                    <p class="text-sm text-slate-500 mb-5">
                        Add your qualifications and academic background.
                    </p>

                    <textarea
                        name="education"
                        rows="5"
                        class="form-input"
                    ><?= edit_value('education') ?></textarea>

                </section>


                <!-- Skills -->

                <section class="content-card p-6 md:p-8 searchable-section">

                    <h2 class="text-lg font-semibold mb-2">
                        Skills
                    </h2>

                    <p class="text-sm text-slate-500 mb-5">
                        List your professional and technical skills.
                    </p>

                    <textarea
                        name="skills"
                        rows="4"
                        class="form-input"
                    ><?= edit_value('skills') ?></textarea>

                </section>


                <!-- Save actions -->

                <div class="content-card p-5 flex flex-col sm:flex-row gap-4 items-center justify-between">

                    <p class="text-sm text-slate-500">
                        Make sure your information is correct before saving.
                    </p>

                    <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto">

                        <a href="view-resume.php?id=<?= (int) $resumeId ?>"
                           class="px-6 py-3 rounded-full border border-slate-200 bg-white text-center text-sm font-semibold hover:bg-slate-50">
                            Cancel
                        </a>

                        <button type="submit" class="primary-button">
                            Save Changes
                        </button>

                    </div>

                </div>

            </form>


            <footer class="text-center text-xs text-slate-400 mt-10 pb-5">
                Hireva · Your career workspace
            </footer>

        </div>

    </main>

</div>


<script>

function toggleSidebar() {

    document.getElementById('sidebar').classList.toggle('collapsed');

}


// Search the visible form sections.
document.getElementById('pageSearch').addEventListener('input', function () {

    const query = this.value.toLowerCase().trim();

    document.querySelectorAll('.searchable-section').forEach(function (section) {

        const matches = section.textContent.toLowerCase().includes(query);

        section.style.display = matches || query === '' ? '' : 'none';

    });

});

</script>

</body>
</html>
