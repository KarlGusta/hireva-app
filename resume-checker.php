
<?php

require_once __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();

if (!$user) {
    header('Location: login.php');
    exit;
}

$error = '';

$stmt = $pdo->prepare(
    "SELECT id, title FROM resumes
     WHERE user_id = ?
     ORDER BY updated_at DESC"
);

$stmt->execute([$user['id']]);
$resumes = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $resumeId = filter_input(INPUT_POST, 'resume_id', FILTER_VALIDATE_INT);
    $jobTitle = trim($_POST['job_title'] ?? '');
    $jobDescription = trim($_POST['job_description'] ?? '');

    if (!$resumeId) {
        $error = 'Please select a resume.';
    } elseif ($jobTitle === '') {
        $error = 'Please enter the job title.';
    } elseif (strlen($jobTitle) > 190) {
        $error = 'The job title is too long.';
    } elseif ($jobDescription === '') {
        $error = 'Please paste the job description.';
    } elseif (strlen($jobDescription) > 50000) {
        $error = 'The job description is too long.';
    } else {

        // Verify resume ownership.
        $stmt = $pdo->prepare(
            "SELECT id, title, content
             FROM resumes
             WHERE id = ? AND user_id = ?
             LIMIT 1"
        );

        $stmt->execute([$resumeId, $user['id']]);
        $resume = $stmt->fetch();

        if (!$resume) {
            $error = 'Selected resume could not be found.';
        } else {

            $resumeData = json_decode($resume['content'] ?? '', true);

            if (!is_array($resumeData)) {
                $resumeData = [];
            }

            // Combine resume information.
            $resumeText = implode(' ', [
                $resumeData['full_name'] ?? '',
                $resumeData['professional_title'] ?? '',
                $resumeData['summary'] ?? '',
                $resumeData['experience'] ?? '',
                $resumeData['education'] ?? '',
                $resumeData['skills'] ?? ''
            ]);

            // Extract meaningful keywords.
            $stopWords = [
                'the', 'and', 'for', 'with', 'you', 'your',
                'our', 'are', 'was', 'were', 'this', 'that',
                'from', 'have', 'has', 'had', 'will', 'would',
                'can', 'could', 'should', 'must', 'may',
                'job', 'role', 'work', 'working', 'experience',
                'years', 'year', 'ability', 'skills', 'skill',
                'candidate', 'applicant', 'team', 'company',
                'position', 'responsibilities', 'responsibility',
                'required', 'preferred', 'including', 'such',
                'their', 'they', 'them', 'who', 'what', 'when',
                'where', 'how', 'all', 'any', 'not', 'but',
                'also', 'other', 'more', 'than', 'into',
                'within', 'across', 'under', 'over', 'about',
                'per', 'etc', 'able', 'strong', 'good'
            ];

            $extractKeywords = function (string $text) use ($stopWords): array {

                $text = strtolower($text);

                preg_match_all('/[a-z][a-z0-9+#.-]{1,}/', $text, $matches);

                $keywords = [];

                foreach ($matches[0] as $word) {

                    $word = trim($word, '.-');

                    if (strlen($word) < 3 || in_array($word, $stopWords, true)) {
                        continue;
                    }

                    $keywords[] = $word;
                }

                return array_values(array_unique($keywords));
            };

            $jobKeywords = $extractKeywords($jobDescription);
            $resumeKeywords = $extractKeywords($resumeText);

            $matchedKeywords = array_values(
                array_intersect($jobKeywords, $resumeKeywords)
            );

            $missingKeywords = array_values(
                array_diff($jobKeywords, $resumeKeywords)
            );

            $totalKeywords = count($jobKeywords);

            $score = $totalKeywords > 0
                ? (int) round((count($matchedKeywords) / $totalKeywords) * 100)
                : 0;

            $tips = [];

            if ($score < 40) {
                $tips[] = 'Your resume has limited keyword overlap with this job description. Review the required skills and experience.';
            } elseif ($score < 70) {
                $tips[] = 'Your resume has some relevant keywords. Consider improving the sections that match the job requirements.';
            } else {
                $tips[] = 'Your resume has strong keyword overlap with this job description. Review the missing terms for any relevant skills you can honestly add.';
            }

            if (!empty($missingKeywords)) {
                $tips[] = 'Review the missing keywords and include relevant ones where they accurately reflect your experience.';
            }

            if (empty($resumeData['summary'])) {
                $tips[] = 'Add a professional summary highlighting your relevant qualifications.';
            }

            if (empty($resumeData['experience'])) {
                $tips[] = 'Add your relevant employment history and achievements.';
            }

            if (empty($resumeData['skills'])) {
                $tips[] = 'Add a dedicated skills section.';
            }

            try {

                $stmt = $pdo->prepare(
                    "INSERT INTO resume_analyses
                    (
                        user_id,
                        resume_id,
                        job_title,
                        job_description,
                        overall_score,
                        matched_keywords,
                        missing_keywords,
                        improvement_tips
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $user['id'],
                    $resumeId,
                    $jobTitle,
                    $jobDescription,
                    $score,
                    json_encode($matchedKeywords),
                    json_encode($missingKeywords),
                    json_encode($tips)
                ]);

                $analysisId = $pdo->lastInsertId();

                header('Location: analysis-result.php?id=' . $analysisId);
                exit;

            } catch (PDOException $e) {

                error_log($e->getMessage());

                $error = 'Unable to save your analysis. Please try again.';
            }
        }
    }
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>ATS Resume Checker | Hireva</title>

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

        .sidebar-text {
            transition: opacity 0.15s ease;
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
            box-shadow: 0 1px 4px rgba(0,0,0,0.08);
        }

        .content-card {
            background: white;
            border: 1px solid #e8eaed;
            border-radius: 18px;
            padding: 28px;
        }

        .field {
            width: 100%;
            border: 1px solid #dadce0;
            border-radius: 12px;
            padding: 13px 15px;
            background: white;
            color: #202124;
            outline: none;
            transition: 0.2s ease;
        }

        .field:focus {
            border-color: #4285f4;
            box-shadow: 0 0 0 2px rgba(66, 133, 244, 0.12);
        }

        .primary-button {
            background: #c2e7ff;
            color: #001d35;
            border-radius: 25px;
            padding: 15px 24px;
            font-weight: 700;
            transition: 0.2s ease;
        }

        .primary-button:hover {
            background: #a8d8f5;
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
                box-shadow: 4px 0 20px rgba(0,0,0,0.08);
            }

            .app-sidebar.mobile-open {
                left: 0;
            }

            .mobile-overlay.show {
                display: block;
                position: fixed;
                inset: 0;
                z-index: 40;
                background: rgba(0,0,0,0.35);
            }

            .content-card {
                padding: 22px;
            }
        }

        @media (max-width: 640px) {
            .content-card {
                padding: 18px;
                border-radius: 15px;
            }

            .page-content {
                padding: 20px 15px;
            }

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

            <a href="resume-checker.php" class="sidebar-link active">
                <span class="sidebar-icon">✓</span>
                <span class="sidebar-text">Resume Checker</span>
            </a>

            <a href="analysis-history.php" class="sidebar-link">
                <span class="sidebar-icon">◷</span>
                <span class="sidebar-text">Analysis History</span>
            </a>

            <a href="subscription.php" class="sidebar-link">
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
                    aria-label="Search this page"
                >
            </div>

            <a href="subscription.php"
               class="hidden sm:inline-flex items-center gap-2 text-sm font-semibold text-gray-600 hover:text-blue-700">
                <span>◇</span>
                Upgrade
            </a>

            <div class="w-9 h-9 rounded-full bg-[#d3e3fd] text-[#174ea6] flex items-center justify-center font-bold text-sm">
                <?= e(strtoupper(substr($user['name'] ?? 'U', 0, 1))) ?>
            </div>

        </header>

        <!-- Page content -->
        <div class="page-content max-w-6xl mx-auto p-6 lg:p-10">

            <div class="mb-8 searchable-section">

                <div class="flex items-center gap-2 text-sm font-semibold text-blue-700 mb-3">
                    <span>WORKSPACE</span>
                    <span class="text-gray-300">/</span>
                    <span>RESUME CHECKER</span>
                </div>

                <h1 class="text-3xl lg:text-4xl font-bold tracking-tight text-[#202124] mb-3">
                    ATS Resume Checker
                </h1>

                <p class="text-gray-500 max-w-2xl leading-relaxed">
                    Find out how well your resume matches a job description. Identify missing keywords and discover areas where your application can improve.
                </p>

            </div>

            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl p-4 mb-6 searchable-section">
                    <div class="flex items-start gap-3">
                        <span class="font-bold">!</span>
                        <p><?= e($error) ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="resume-checker.php" class="space-y-6">

                <!-- Resume selection -->
                <section class="content-card searchable-section">

                    <div class="flex items-start gap-4 mb-6">

                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold">
                            1
                        </div>

                        <div>
                            <h2 class="text-xl font-bold text-[#202124]">
                                Select your resume
                            </h2>

                            <p class="text-sm text-gray-500 mt-1">
                                Choose the resume you want to compare with the job description.
                            </p>
                        </div>

                    </div>

                    <?php if (count($resumes) > 0): ?>

                        <label for="resume_id" class="block text-sm font-semibold text-gray-700 mb-2">
                            Saved resume
                        </label>

                        <select
                            name="resume_id"
                            id="resume_id"
                            required
                            class="field"
                        >

                            <option value="">Select a resume</option>

                            <?php foreach ($resumes as $resume): ?>

                                <option
                                    value="<?= (int) $resume['id'] ?>"
                                    <?= (isset($_POST['resume_id']) && (int) $_POST['resume_id'] === (int) $resume['id']) ? 'selected' : '' ?>
                                >
                                    <?= e($resume['title']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                        <p class="text-xs text-gray-400 mt-2">
                            Only resumes belonging to your account are available.
                        </p>

                    <?php else: ?>

                        <div class="bg-gray-50 rounded-xl p-6 text-center">

                            <div class="text-3xl mb-3 text-gray-400">▤</div>

                            <h3 class="font-bold text-gray-800 mb-2">
                                No resumes available
                            </h3>

                            <p class="text-sm text-gray-500 mb-5">
                                Create a resume before running an ATS analysis.
                            </p>

                            <a href="create-resume.php"
                               class="inline-flex items-center justify-center bg-[#c2e7ff] text-[#001d35] px-6 py-3 rounded-full font-bold text-sm hover:bg-[#a8d8f5]">
                                Create Resume
                            </a>

                        </div>

                    <?php endif; ?>

                </section>

                <!-- Job details -->
                <section class="content-card searchable-section">

                    <div class="flex items-start gap-4 mb-6">

                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center font-bold">
                            2
                        </div>

                        <div>
                            <h2 class="text-xl font-bold text-[#202124]">
                                Enter job details
                            </h2>

                            <p class="text-sm text-gray-500 mt-1">
                                Add the position and paste its job description.
                            </p>
                        </div>

                    </div>

                    <div class="mb-6">

                        <label for="job_title" class="block text-sm font-semibold text-gray-700 mb-2">
                            Job title
                        </label>

                        <input
                            type="text"
                            name="job_title"
                            id="job_title"
                            value="<?= e($_POST['job_title'] ?? '') ?>"
                            maxlength="190"
                            required
                            placeholder="e.g. Software Developer"
                            class="field"
                        >

                    </div>

                    <div>

                        <div class="flex items-center justify-between gap-3 mb-2">

                            <label for="job_description" class="block text-sm font-semibold text-gray-700">
                                Job description
                            </label>

                            <span class="text-xs text-gray-400">
                                Required
                            </span>

                        </div>

                        <textarea
                            name="job_description"
                            id="job_description"
                            rows="13"
                            maxlength="50000"
                            required
                            placeholder="Paste the complete job description here..."
                            class="field resize-y leading-relaxed"
                        ><?= e($_POST['job_description'] ?? '') ?></textarea>

                        <div class="flex justify-between items-center mt-2">
                            <p class="text-xs text-gray-400">
                                Include the responsibilities, qualifications and required skills.
                            </p>

                            <p class="text-xs text-gray-400 whitespace-nowrap" id="characterCount">
                                0 / 50,000
                            </p>
                        </div>

                    </div>

                </section>

                <!-- Analysis information -->
                <section class="bg-blue-50 border border-blue-100 rounded-2xl p-5 searchable-section">

                    <div class="flex items-start gap-3">

                        <div class="text-blue-700 text-lg font-bold">i</div>

                        <div>
                            <h3 class="font-bold text-[#174ea6] mb-1">
                                What will be analyzed?
                            </h3>

                            <p class="text-sm text-blue-900 leading-relaxed">
                                Hireva compares keywords in your saved resume with the job description. You will receive a match score, matched keywords, missing keywords and improvement suggestions.
                            </p>

                            <p class="text-xs text-blue-800 mt-2">
                                The score measures keyword overlap only. It does not guarantee ATS ranking or interview selection.
                            </p>
                        </div>

                    </div>

                </section>

                <?php if (count($resumes) > 0): ?>

                    <div class="searchable-section">

                        <button
                            type="submit"
                            class="primary-button w-full flex items-center justify-center gap-3"
                        >
                            <span>Analyze My Resume</span>
                            <span class="text-xl">→</span>
                        </button>

                        <p class="text-center text-xs text-gray-400 mt-3">
                            Your analysis will be saved in your analysis history.
                        </p>

                    </div>

                <?php endif; ?>

            </form>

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
    class="fixed bottom-6 right-6 z-50 w-14 h-14 rounded-full bg-blue-600 hover:bg-blue-700 text-white shadow-lg flex items-center justify-center transition-all duration-200 hover:scale-110 no-print"
>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        width="25"
        height="25"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
    >
        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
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

    // Job description character counter.
    const jobDescription = document.getElementById('job_description');
    const characterCount = document.getElementById('characterCount');

    function updateCharacterCount() {
        if (jobDescription && characterCount) {
            characterCount.textContent =
                jobDescription.value.length.toLocaleString() + ' / 50,000';
        }
    }

    if (jobDescription) {
        jobDescription.addEventListener('input', updateCharacterCount);
        updateCharacterCount();
    }

    // Search page sections.
    const pageSearch = document.getElementById('pageSearch');

    if (pageSearch) {
        pageSearch.addEventListener('input', function () {
            const searchTerm = this.value.toLowerCase();

            document.querySelectorAll('.searchable-section').forEach(section => {
                section.style.display = section.innerText.toLowerCase().includes(searchTerm)
                    ? ''
                    : 'none';
            });
        });
    }
</script>

</body>
</html>
