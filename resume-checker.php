
<?php

require_once __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();

if (!$user) {
    header('Location: login.php');
    exit;
}

$error = '';

// Fetch the user's resumes.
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

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>ATS Resume Checker | Hireva</title>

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

    <aside class="hidden lg:flex w-64 bg-white border-r border-gray-100 flex-col">

        <div class="p-7">
            <a href="dashboard.php" class="text-2xl font-extrabold">
                Hireva<span class="text-brand">.</span>
            </a>
        </div>

        <nav class="px-4 space-y-2 flex-1">

            <a href="dashboard.php" class="block px-4 py-3 rounded-xl text-gray-600 hover:bg-gray-50">
                Dashboard
            </a>

            <a href="resumes.php" class="block px-4 py-3 rounded-xl text-gray-600 hover:bg-gray-50">
                My Resumes
            </a>

            <a href="resume-checker.php" class="block px-4 py-3 rounded-xl bg-purple-50 text-brand font-semibold">
                Resume Checker
            </a>

            <a href="analysis-history.php" class="block px-4 py-3 rounded-xl text-gray-600 hover:bg-gray-50">
                Analysis History
            </a>

            <a href="subscription.php" class="block px-4 py-3 rounded-xl text-gray-600 hover:bg-gray-50">
                Subscription
            </a>

        </nav>

        <div class="p-5 border-t border-gray-100">
            <a href="logout.php" class="block px-4 py-3 rounded-xl text-red-600 hover:bg-red-50 font-semibold">
                Sign out
            </a>
        </div>

    </aside>

    <main class="flex-1 min-w-0">

        <header class="bg-white border-b border-gray-100 px-6 lg:px-10 py-5">
            <h1 class="text-xl font-bold">ATS Resume Checker</h1>
        </header>

        <div class="max-w-4xl mx-auto p-6 lg:p-10">

            <div class="mb-8">
                <p class="text-sm font-semibold text-brand mb-2">
                    RESUME ANALYSIS
                </p>

                <h2 class="text-3xl font-extrabold mb-3">
                    Check your resume against a job description
                </h2>

                <p class="text-gray-500">
                    Compare your resume with a target job and discover keyword gaps and areas for improvement.
                </p>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-100 text-red-700 rounded-xl p-4 mb-6">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="resume-checker.php" class="space-y-7">

                <section class="bg-white border border-gray-100 rounded-2xl p-7">

                    <h3 class="text-xl font-bold mb-5">
                        1. Select your resume
                    </h3>

                    <?php if (count($resumes) > 0): ?>

                        <label class="block text-sm font-semibold mb-2">
                            Choose a saved resume
                        </label>

                        <select name="resume_id" required
                                class="w-full border border-gray-200 rounded-xl px-4 py-3 bg-white focus:border-brand outline-none">

                            <option value="">Select a resume</option>

                            <?php foreach ($resumes as $resume): ?>

                                <option value="<?= (int) $resume['id'] ?>"
                                    <?= (isset($_POST['resume_id']) && (int) $_POST['resume_id'] === (int) $resume['id']) ? 'selected' : '' ?>>

                                    <?= htmlspecialchars($resume['title']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    <?php else: ?>

                        <p class="text-gray-500 text-sm mb-4">
                            You haven't created a resume yet.
                        </p>

                        <a href="create-resume.php"
                           class="inline-block bg-brand text-white px-5 py-3 rounded-xl font-bold">
                            Create Resume
                        </a>

                    <?php endif; ?>

                </section>

                <section class="bg-white border border-gray-100 rounded-2xl p-7">

                    <h3 class="text-xl font-bold mb-5">
                        2. Enter job details
                    </h3>

                    <div class="mb-5">

                        <label class="block text-sm font-semibold mb-2">
                            Job title
                        </label>

                        <input
                            type="text"
                            name="job_title"
                            value="<?= htmlspecialchars($_POST['job_title'] ?? '') ?>"
                            maxlength="190"
                            required
                            placeholder="e.g. Software Developer"
                            class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none"
                        >

                    </div>

                    <div>

                        <label class="block text-sm font-semibold mb-2">
                            Job description
                        </label>

                        <textarea
                            name="job_description"
                            rows="12"
                            maxlength="50000"
                            required
                            placeholder="Paste the complete job description here..."
                            class="w-full border border-gray-200 rounded-xl px-4 py-3 focus:border-brand outline-none"
                        ><?= htmlspecialchars($_POST['job_description'] ?? '') ?></textarea>

                        <p class="text-xs text-gray-400 mt-2">
                            Maximum 50,000 characters.
                        </p>

                    </div>

                </section>

                <?php if (count($resumes) > 0): ?>

                    <button
                        type="submit"
                        class="w-full bg-brand text-white py-4 rounded-xl font-bold hover:bg-purple-800 transition">
                        Analyze My Resume
                    </button>

                <?php endif; ?>

            </form>

        </div>

    </main>

</div>

</body>
</html>
