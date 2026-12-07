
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
$template = 'professional';

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$templates = [
    'professional' => 'Professional',
    'modern' => 'Modern',
    'minimal' => 'Minimal',
    'executive' => 'Executive',
    'creative' => 'Creative'
];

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

    $submittedTemplate = $_POST['template'] ?? 'professional';

    if (array_key_exists($submittedTemplate, $templates)) {
        $template = $submittedTemplate;
    } else {
        $template = 'professional';
    }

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
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([
                $user['id'],
                $title,
                $template,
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

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            background: #f6f8fc;
            color: #202124;
            font-family: 'Space Grotesk', sans-serif;
        }

        input, textarea, button {
            font-family: inherit;
        }

        .topbar {
            height: 72px;
        }

        .sidebar {
            width: 260px;
            min-width: 260px;
            transition: width 0.2s ease;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 20px;
            margin: 3px 12px 3px 0;
            border-radius: 0 25px 25px 0;
            color: #5f6368;
            font-size: 14px;
            font-weight: 500;
            transition: 0.2s;
        }

        .sidebar-link:hover {
            background: #e9eef6;
            color: #202124;
        }

        .sidebar-link.active {
            background: #d3e3fd;
            color: #001d35;
            font-weight: 600;
        }

        .sidebar-icon {
            width: 21px;
            text-align: center;
            font-size: 17px;
            flex-shrink: 0;
        }

        .sidebar.collapsed {
            width: 82px;
            min-width: 82px;
        }

        .sidebar.collapsed .sidebar-label,
        .sidebar.collapsed .create-label {
            display: none;
        }

        .sidebar.collapsed .sidebar-link {
            justify-content: center;
            padding: 13px 5px;
            margin-right: 8px;
        }

        .sidebar.collapsed .create-button {
            justify-content: center;
            padding: 13px 5px;
        }

        .search-box {
            background: #e9eef6;
            border-radius: 30px;
            height: 46px;
            max-width: 650px;
        }

        .section-card {
            background: white;
            border: 1px solid #e8eaed;
            border-radius: 16px;
            padding: 26px;
        }

        .form-input {
            width: 100%;
            border: 1px solid #dadce0;
            border-radius: 10px;
            padding: 13px 15px;
            font-size: 14px;
            color: #202124;
            background: white;
            transition: 0.2s;
        }

        .form-input:focus {
            outline: none;
            border-color: #1a73e8;
            box-shadow: 0 0 0 2px rgba(26, 115, 232, 0.12);
        }

        .form-input::placeholder {
            color: #9aa0a6;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #3c4043;
        }

        .section-number {
            width: 36px;
            height: 36px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e8f0fe;
            color: #1967d2;
            font-weight: 700;
            font-size: 13px;
            flex-shrink: 0;
        }

        .template-option {
            position: relative;
            display: block;
            cursor: pointer;
        }

        .template-option input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .template-card {
            height: 100%;
            border: 2px solid #e5e7eb;
            border-radius: 14px;
            padding: 12px;
            background: white;
            transition: 0.2s;
        }

        .template-option:hover .template-card {
            border-color: #93c5fd;
            background: #f8fbff;
        }

        .template-option input:checked + .template-card {
            border-color: #1a73e8;
            background: #f1f6ff;
            box-shadow: 0 0 0 2px rgba(26, 115, 232, 0.08);
        }

        .template-option input:focus-visible + .template-card {
            outline: 3px solid #93c5fd;
            outline-offset: 3px;
        }

        .template-preview {
            height: 175px;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 14px;
            overflow: hidden;
            margin-bottom: 13px;
        }

        .preview-name {
            font-size: 11px;
            font-weight: 700;
            color: #202124;
            margin-bottom: 4px;
        }

        .preview-title {
            font-size: 6px;
            color: #64748b;
            margin-bottom: 8px;
        }

        .preview-line {
            height: 3px;
            background: #e5e7eb;
            border-radius: 5px;
            margin-bottom: 5px;
        }

        .preview-heading {
            font-size: 6px;
            font-weight: 700;
            margin: 9px 0 5px;
            color: #174ea6;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .preview-short {
            width: 65%;
        }

        .preview-medium {
            width: 85%;
        }

        .preview-long {
            width: 100%;
        }

        .preview-professional {
            border-top: 4px solid #174ea6;
        }

        .preview-modern .preview-name {
            color: #174ea6;
            font-size: 13px;
        }

        .preview-modern .preview-heading {
            border-bottom: 1px solid #bfdbfe;
            padding-bottom: 3px;
        }

        .preview-minimal {
            padding: 18px;
        }

        .preview-minimal .preview-name {
            font-size: 13px;
            letter-spacing: 1px;
        }

        .preview-minimal .preview-heading {
            color: #333;
        }

        .preview-executive {
            border-top: 6px solid #172033;
            padding-top: 18px;
        }

        .preview-executive .preview-name {
            font-size: 13px;
        }

        .preview-executive .preview-heading {
            color: #172033;
        }

        .preview-creative {
            border-left: 6px solid #6741d9;
        }

        .preview-creative .preview-name,
        .preview-creative .preview-heading {
            color: #6741d9;
        }

        .selected-indicator {
            display: none;
            color: #1967d2;
            font-size: 11px;
            font-weight: 700;
        }

        .template-option input:checked + .template-card .selected-indicator {
            display: inline-block;
        }

        .primary-button {
            background: #c2e7ff;
            color: #001d35;
            transition: 0.2s;
        }

        .primary-button:hover {
            background: #a8d8f5;
        }

        @media (max-width: 1023px) {
            .sidebar {
                position: fixed;
                z-index: 50;
                top: 72px;
                bottom: 0;
                left: 0;
                transform: translateX(-100%);
                transition: transform 0.2s ease;
                box-shadow: 5px 0 20px rgba(0,0,0,0.08);
            }

            .sidebar.mobile-open {
                transform: translateX(0);
            }

            .sidebar.collapsed {
                width: 260px;
            }

            .sidebar.collapsed .sidebar-label,
            .sidebar.collapsed .create-label {
                display: inline;
            }

            .sidebar.collapsed .sidebar-link {
                justify-content: flex-start;
                padding: 12px 20px;
            }

            .sidebar.collapsed .create-button {
                justify-content: flex-start;
                padding: 13px 20px;
            }
        }

        @media (max-width: 640px) {
            .section-card {
                padding: 19px;
            }

            .template-preview {
                height: 150px;
            }
        }
    </style>
</head>

<body class="min-h-screen">

<div class="min-h-screen flex">

    <!-- Sidebar -->
    <aside id="sidebar" class="sidebar bg-[#f6f8fc] flex flex-col shrink-0">

        <div class="h-[72px] flex items-center px-7">
            <a href="dashboard.php" class="text-2xl font-bold tracking-tight">
                Hireva<span class="text-blue-600">.</span>
            </a>
        </div>

        <div class="px-3 mb-7">
            <a href="create-resume.php"
               class="create-button flex items-center gap-3 primary-button rounded-2xl px-5 py-4 font-semibold text-sm">
                <span class="text-xl">+</span>
                <span class="create-label">Create Resume</span>
            </a>
        </div>

        <nav class="flex-1 space-y-1">

            <a href="dashboard.php" class="sidebar-link">
                <span class="sidebar-icon">▦</span>
                <span class="sidebar-label">Dashboard</span>
            </a>

            <a href="resumes.php" class="sidebar-link">
                <span class="sidebar-icon">▤</span>
                <span class="sidebar-label">My Resumes</span>
            </a>

            <a href="resume-checker.php" class="sidebar-link">
                <span class="sidebar-icon">✓</span>
                <span class="sidebar-label">Resume Checker</span>
            </a>

            <a href="analysis-history.php" class="sidebar-link">
                <span class="sidebar-icon">◷</span>
                <span class="sidebar-label">Analysis History</span>
            </a>

            <a href="subscription.php" class="sidebar-link">
                <span class="sidebar-icon">◇</span>
                <span class="sidebar-label">Subscription</span>
            </a>

        </nav>

        <div class="pb-6">
            <a href="logout.php" class="sidebar-link">
                <span class="sidebar-icon">↪</span>
                <span class="sidebar-label">Sign out</span>
            </a>
        </div>

    </aside>

    <!-- Main content -->
    <main class="flex-1 min-w-0">

        <!-- Top navigation -->
        <header class="topbar bg-[#f6f8fc] flex items-center gap-4 px-4 md:px-7 sticky top-0 z-30">

            <button onclick="toggleSidebar()"
                    class="w-11 h-11 rounded-full hover:bg-gray-200 flex items-center justify-center text-xl"
                    aria-label="Toggle navigation">
                ☰
            </button>

            <a href="dashboard.php" class="text-xl font-bold lg:hidden">
                Hireva<span class="text-blue-600">.</span>
            </a>

            <div class="flex-1">
                <div class="search-box flex items-center px-5">
                    <span class="text-gray-500 text-lg mr-3">⌕</span>
                    <input
                        type="search"
                        id="pageSearch"
                        placeholder="Search this page..."
                        class="bg-transparent outline-none border-0 w-full text-sm"
                    >
                </div>
            </div>

            <a href="subscription.php"
               class="hidden sm:block text-sm font-semibold text-gray-600 hover:text-blue-600">
                Subscription
            </a>

            <div class="w-10 h-10 rounded-full bg-[#d3e3fd] text-[#174ea6] flex items-center justify-center font-bold shrink-0">
                <?= e(strtoupper(substr($user['name'] ?? 'U', 0, 1))) ?>
            </div>

        </header>

        <!-- Workspace -->
        <div class="max-w-5xl mx-auto px-5 md:px-8 pb-12">

            <!-- Page heading -->
            <div class="mb-8">

                <p class="text-xs text-gray-500 mb-3">
                    Workspace / My Resumes / Create Resume
                </p>

                <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">

                    <div>
                        <h1 class="text-3xl font-bold tracking-tight mb-2">
                            Create your resume
                        </h1>

                        <p class="text-sm text-gray-500">
                            Build a professional resume that presents your experience and skills clearly.
                        </p>
                    </div>

                    <div class="bg-white border border-gray-200 rounded-xl px-4 py-3">
                        <p class="text-xs text-gray-500 mb-1">Document status</p>
                        <p class="text-sm font-semibold text-gray-700">
                            New resume
                        </p>
                    </div>

                </div>

            </div>

            <!-- Progress indicator -->
            <div class="bg-white border border-gray-200 rounded-2xl p-5 mb-7">

                <div class="flex flex-wrap items-center gap-x-7 gap-y-3">

                    <div class="flex items-center gap-2 text-xs font-semibold text-blue-700">
                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                        Personal details
                    </div>

                    <div class="flex items-center gap-2 text-xs font-semibold text-blue-700">
                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                        Professional profile
                    </div>

                    <div class="flex items-center gap-2 text-xs font-semibold text-blue-700">
                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                        Experience
                    </div>

                    <div class="flex items-center gap-2 text-xs font-semibold text-blue-700">
                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                        Education and skills
                    </div>

                </div>

            </div>

            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-100 text-red-700 rounded-xl p-4 mb-6 text-sm">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="create-resume.php" class="space-y-6" id="resumeForm">

                <!-- Resume information -->
                <section class="section-card searchable-section">

                    <div class="flex items-center gap-4 mb-6">
                        <div class="section-number">01</div>

                        <div>
                            <h2 class="text-lg font-bold">Resume information</h2>
                            <p class="text-xs text-gray-500 mt-1">
                                Give your document a name.
                            </p>
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Resume title</label>

                        <input
                            type="text"
                            name="title"
                            value="<?= e($title) ?>"
                            maxlength="190"
                            required
                            placeholder="e.g. Software Developer Resume"
                            class="form-input"
                        >
                    </div>

                </section>

                <!-- Template selection -->
                <section class="section-card searchable-section">

                    <div class="flex items-center gap-4 mb-6">
                        <div class="section-number">02</div>

                        <div>
                            <h2 class="text-lg font-bold">Choose your resume style</h2>
                            <p class="text-xs text-gray-500 mt-1">
                                Select a design that suits your profession and personal preference.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">

                        <!-- Professional -->
                        <label class="template-option">
                            <input type="radio" name="template" value="professional"
                                <?= $template === 'professional' ? 'checked' : '' ?>>

                            <div class="template-card">
                                <div class="template-preview preview-professional">
                                    <div class="preview-name">JOHN DOE</div>
                                    <div class="preview-title">Professional Title</div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-line preview-medium"></div>
                                    <div class="preview-heading">Professional Summary</div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-line preview-short"></div>
                                    <div class="preview-heading">Experience</div>
                                    <div class="preview-line preview-medium"></div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-heading">Education</div>
                                    <div class="preview-line preview-medium"></div>
                                </div>

                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-bold">Professional</span>
                                    <span class="selected-indicator">Selected</span>
                                </div>

                                <p class="text-xs text-gray-500 mt-1">Traditional and formal</p>
                            </div>
                        </label>

                        <!-- Modern -->
                        <label class="template-option">
                            <input type="radio" name="template" value="modern"
                                <?= $template === 'modern' ? 'checked' : '' ?>>

                            <div class="template-card">
                                <div class="template-preview preview-modern">
                                    <div class="preview-name">JOHN DOE</div>
                                    <div class="preview-title">Professional Title</div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-heading">Profile</div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-line preview-medium"></div>
                                    <div class="preview-heading">Experience</div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-line preview-medium"></div>
                                    <div class="preview-heading">Education</div>
                                    <div class="preview-line preview-medium"></div>
                                    <div class="preview-heading">Skills</div>
                                    <div class="preview-line preview-long"></div>
                                </div>

                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-bold">Modern</span>
                                    <span class="selected-indicator">Selected</span>
                                </div>

                                <p class="text-xs text-gray-500 mt-1">Contemporary blue accents</p>
                            </div>
                        </label>

                        <!-- Minimal -->
                        <label class="template-option">
                            <input type="radio" name="template" value="minimal"
                                <?= $template === 'minimal' ? 'checked' : '' ?>>

                            <div class="template-card">
                                <div class="template-preview preview-minimal">
                                    <div class="preview-name">JOHN DOE</div>
                                    <div class="preview-title">Professional Title</div>
                                    <div class="preview-line preview-medium"></div>
                                    <div class="preview-heading">Summary</div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-line preview-short"></div>
                                    <div class="preview-heading">Experience</div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-heading">Education</div>
                                    <div class="preview-line preview-medium"></div>
                                    <div class="preview-heading">Skills</div>
                                    <div class="preview-line preview-medium"></div>
                                </div>

                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-bold">Minimal</span>
                                    <span class="selected-indicator">Selected</span>
                                </div>

                                <p class="text-xs text-gray-500 mt-1">Simple black and white</p>
                            </div>
                        </label>

                        <!-- Executive -->
                        <label class="template-option">
                            <input type="radio" name="template" value="executive"
                                <?= $template === 'executive' ? 'checked' : '' ?>>

                            <div class="template-card">
                                <div class="template-preview preview-executive">
                                    <div class="preview-name">JOHN DOE</div>
                                    <div class="preview-title">SENIOR PROFESSIONAL</div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-heading">Executive Profile</div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-line preview-medium"></div>
                                    <div class="preview-heading">Career History</div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-heading">Education</div>
                                    <div class="preview-line preview-medium"></div>
                                    <div class="preview-heading">Core Skills</div>
                                    <div class="preview-line preview-long"></div>
                                </div>

                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-bold">Executive</span>
                                    <span class="selected-indicator">Selected</span>
                                </div>

                                <p class="text-xs text-gray-500 mt-1">Refined and authoritative</p>
                            </div>
                        </label>

                        <!-- Creative -->
                        <label class="template-option">
                            <input type="radio" name="template" value="creative"
                                <?= $template === 'creative' ? 'checked' : '' ?>>

                            <div class="template-card">
                                <div class="template-preview preview-creative">
                                    <div class="preview-name">JOHN DOE</div>
                                    <div class="preview-title">Creative Professional</div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-heading">About Me</div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-line preview-medium"></div>
                                    <div class="preview-heading">Experience</div>
                                    <div class="preview-line preview-long"></div>
                                    <div class="preview-line preview-short"></div>
                                    <div class="preview-heading">Education</div>
                                    <div class="preview-line preview-medium"></div>
                                    <div class="preview-heading">Skills</div>
                                    <div class="preview-line preview-long"></div>
                                </div>

                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-bold">Creative</span>
                                    <span class="selected-indicator">Selected</span>
                                </div>

                                <p class="text-xs text-gray-500 mt-1">Distinctive purple accents</p>
                            </div>
                        </label>

                    </div>

                    <p class="text-xs text-gray-500 mt-5">
                        You can change your selection when editing your resume. The design will also be used for your Word download.
                    </p>

                </section>

                <!-- Personal information -->
                <section class="section-card searchable-section">

                    <div class="flex items-center gap-4 mb-6">
                        <div class="section-number">03</div>

                        <div>
                            <h2 class="text-lg font-bold">Personal information</h2>
                            <p class="text-xs text-gray-500 mt-1">Add your contact details.</p>
                        </div>
                    </div>

                    <div class="grid md:grid-cols-2 gap-5">

                        <div>
                            <label class="form-label">Full name *</label>
                            <input type="text" name="full_name" value="<?= e($fullName) ?>"
                                required maxlength="150" placeholder="Your full name" class="form-input">
                        </div>

                        <div>
                            <label class="form-label">Email address *</label>
                            <input type="email" name="email" value="<?= e($email) ?>"
                                required maxlength="190" placeholder="name@example.com" class="form-input">
                        </div>

                        <div>
                            <label class="form-label">Phone number</label>
                            <input type="text" name="phone" value="<?= e($phone) ?>"
                                maxlength="50" placeholder="Your phone number" class="form-input">
                        </div>

                        <div>
                            <label class="form-label">Location</label>
                            <input type="text" name="location" value="<?= e($location) ?>"
                                maxlength="150" placeholder="City, Country" class="form-input">
                        </div>

                    </div>

                </section>

                <!-- Professional profile -->
                <section class="section-card searchable-section">

                    <div class="flex items-center gap-4 mb-6">
                        <div class="section-number">04</div>

                        <div>
                            <h2 class="text-lg font-bold">Professional profile</h2>
                            <p class="text-xs text-gray-500 mt-1">
                                Tell employers what you bring to the role.
                            </p>
                        </div>
                    </div>

                    <div class="space-y-5">

                        <div>
                            <label class="form-label">Professional title</label>
                            <input type="text" name="professional_title"
                                value="<?= e($professionalTitle) ?>"
                                maxlength="190" placeholder="e.g. Software Engineer" class="form-input">
                        </div>

                        <div>
                            <label class="form-label">Professional summary</label>
                            <textarea name="summary" rows="5"
                                placeholder="Write a short summary of your experience, skills and career achievements..."
                                class="form-input resize-y"><?= e($summary) ?></textarea>

                            <p class="text-xs text-gray-400 mt-2">
                                Tip: Focus on your experience, strengths and measurable achievements.
                            </p>
                        </div>

                    </div>

                </section>

                <!-- Work experience -->
                <section class="section-card searchable-section">

                    <div class="flex items-center gap-4 mb-6">
                        <div class="section-number">05</div>

                        <div>
                            <h2 class="text-lg font-bold">Work experience</h2>
                            <p class="text-xs text-gray-500 mt-1">
                                Include your employment history and achievements.
                            </p>
                        </div>
                    </div>

                    <label class="form-label">Employment history</label>

                    <textarea name="experience" rows="9"
                        placeholder="Job Title | Company Name | Dates

Describe your responsibilities and achievements.

Job Title | Previous Company | Dates

Describe your responsibilities and achievements."
                        class="form-input resize-y"><?= e($experience) ?></textarea>

                    <p class="text-xs text-gray-400 mt-2">
                        Start with your most recent position.
                    </p>

                </section>

                <!-- Education -->
                <section class="section-card searchable-section">

                    <div class="flex items-center gap-4 mb-6">
                        <div class="section-number">06</div>

                        <div>
                            <h2 class="text-lg font-bold">Education</h2>
                            <p class="text-xs text-gray-500 mt-1">
                                Add your academic qualifications and training.
                            </p>
                        </div>
                    </div>

                    <label class="form-label">Education history</label>

                    <textarea name="education" rows="5"
                        placeholder="Qualification | Institution | Year

Add relevant education and training."
                        class="form-input resize-y"><?= e($education) ?></textarea>

                </section>

                <!-- Skills -->
                <section class="section-card searchable-section">

                    <div class="flex items-center gap-4 mb-6">
                        <div class="section-number">07</div>

                        <div>
                            <h2 class="text-lg font-bold">Skills</h2>
                            <p class="text-xs text-gray-500 mt-1">
                                Highlight the skills relevant to your career.
                            </p>
                        </div>
                    </div>

                    <label class="form-label">Your skills</label>

                    <textarea name="skills" rows="4"
                        placeholder="e.g. Project Management, JavaScript, Communication, Data Analysis"
                        class="form-input resize-y"><?= e($skills) ?></textarea>

                    <p class="text-xs text-gray-400 mt-2">
                        Separate your skills using commas or line breaks.
                    </p>

                </section>

                <!-- Submit actions -->
                <div class="bg-white border border-gray-200 rounded-2xl p-5 md:p-6">

                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-5">

                        <div>
                            <h3 class="font-bold text-sm">Ready to create your resume?</h3>
                            <p class="text-xs text-gray-500 mt-1">
                                Your selected design will be saved with your resume.
                            </p>
                        </div>

                        <div class="flex flex-col sm:flex-row gap-3">

                            <a href="dashboard.php"
                               class="px-6 py-3 rounded-full border border-gray-200 bg-white text-gray-700 text-center text-sm font-semibold hover:bg-gray-50">
                                Cancel
                            </a>

                            <button type="submit"
                                class="px-7 py-3 rounded-full primary-button text-sm font-semibold">
                                Save and Preview Resume
                            </button>

                        </div>

                    </div>

                </div>

            </form>

        </div>

    </main>

</div>

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');

        if (window.innerWidth <= 1023) {
            sidebar.classList.toggle('mobile-open');
        } else {
            sidebar.classList.toggle('collapsed');
        }
    }

    // Search within the current page.
    const pageSearch = document.getElementById('pageSearch');

    pageSearch.addEventListener('input', function () {
        const searchTerm = this.value.toLowerCase().trim();
        const sections = document.querySelectorAll('.searchable-section');

        sections.forEach(function (section) {
            const matches = section.textContent.toLowerCase().includes(searchTerm);
            section.style.display = matches ? '' : 'none';
        });
    });
</script>

</body>
</html>
