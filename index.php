
<?php
$page_title = "Hireva | Know Before You Apply";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <meta name="description" content="Build, improve and score your resume with Hireva. Create ATS-friendly resumes and apply with confidence.">

    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: '#6741D9',
                        ink: '#172033',
                        soft: '#F8F7FC'
                    }
                }
            }
        }
    </script>

    <style>
        html { scroll-behavior: smooth; }
        body { font-family: Inter, ui-sans-serif, system-ui, sans-serif; }
    </style>
</head>

<body class="bg-white text-ink">

<!-- Navigation -->
<header class="sticky top-0 z-50 bg-white/95 backdrop-blur border-b border-gray-100">
    <nav class="max-w-7xl mx-auto px-6 h-20 flex items-center justify-between">

        <a href="index.php" class="text-2xl font-extrabold tracking-tight">
            Hireva<span class="text-brand">.</span>
        </a>

        <div class="hidden lg:flex items-center gap-8 text-sm font-medium text-gray-600">
            <a href="#blog" class="hover:text-brand">Blog</a>
            <a href="#resources" class="hover:text-brand">Resources</a>
            <a href="#tools" class="hover:text-brand">Free Tools</a>
        </div>

        <div class="hidden lg:flex items-center gap-5">
            <a href="login.php" class="text-sm font-semibold hover:text-brand">Login</a>
            <a href="resume/checker.php"
               class="bg-brand text-white px-5 py-3 rounded-lg text-sm font-semibold hover:bg-purple-800 transition">
                Check My Resume
            </a>
        </div>

        <button id="menuButton" class="lg:hidden text-2xl" aria-label="Toggle navigation">
            ☰
        </button>
    </nav>

    <div id="mobileMenu" class="hidden lg:hidden px-6 pb-5 space-y-4 border-t border-gray-100">
        <a href="#blog" class="block">Blog</a>
        <a href="#resources" class="block">Resources</a>
        <a href="#tools" class="block">Free Tools</a>
        <a href="login.php" class="block">Login</a>
        <a href="resume/checker.php" class="block text-brand font-semibold">Check My Resume</a>
    </div>
</header>

<!-- Hero -->
<section class="bg-soft overflow-hidden">
    <div class="max-w-7xl mx-auto px-6 py-20 lg:py-28 grid lg:grid-cols-2 gap-16 items-center">

        <div>
            <div class="inline-flex items-center gap-2 bg-purple-100 text-brand px-4 py-2 rounded-full text-xs font-bold mb-7">
                <span class="w-2 h-2 bg-brand rounded-full"></span>
                KNOW BEFORE YOU APPLY
            </div>

            <h1 class="text-5xl lg:text-6xl font-extrabold leading-tight tracking-tight mb-7">
                Stop guessing.<br>
                <span class="text-brand">Know before</span><br>
                you apply.
            </h1>

            <p class="text-lg text-gray-600 leading-relaxed mb-8 max-w-xl">
                Build, improve, and score your resume. Create a professional,
                ATS-friendly resume with AI-powered writing, proven templates,
                and tools designed to help you land your next job.
            </p>

            <div class="flex flex-wrap gap-4">
                <a href="register.php"
                   class="bg-brand text-white px-7 py-4 rounded-xl font-bold hover:bg-purple-800 transition">
                    Try Hireva
                </a>

                <a href="resume/checker.php"
                   class="bg-white border border-gray-200 px-7 py-4 rounded-xl font-bold hover:border-brand transition">
                    Check my resume
                </a>
            </div>

            <p class="text-sm text-gray-500 mt-6">
                No design skills required. Results in seconds.
            </p>
        </div>

        <!-- Resume Preview -->
        <div class="relative">

            <div class="absolute -top-8 -right-5 bg-white rounded-2xl shadow-xl p-5 z-10 w-48">
                <p class="text-xs text-gray-500 mb-2">ATS Score</p>
                <p class="text-3xl font-extrabold text-brand">82%</p>
                <p class="text-xs text-green-600 font-semibold">Ready to apply</p>
            </div>

            <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 p-8 lg:p-10">

                <div class="border-b border-gray-200 pb-5 mb-6">
                    <h2 class="text-2xl font-bold">Alex Rivera</h2>
                    <p class="text-brand font-semibold mt-1">Senior Software Engineer</p>
                </div>

                <div class="mb-7">
                    <h3 class="text-xs font-extrabold uppercase tracking-widest mb-3">Summary</h3>
                    <p class="text-sm text-gray-600 leading-relaxed">
                        Software engineer focused on scalable systems,
                        clean architecture, and measurable product impact.
                    </p>
                </div>

                <div class="mb-7">
                    <h3 class="text-xs font-extrabold uppercase tracking-widest mb-3">Experience</h3>
                    <p class="font-bold text-sm">Senior Software Engineer · Nova Labs</p>
                    <p class="text-xs text-gray-500 mb-3">2022 — Present</p>

                    <ul class="text-sm text-gray-600 space-y-2">
                        <li>• Cut API latency 40% by redesigning caching and query paths.</li>
                        <li>• Led migration to TypeScript across a 12-person product team.</li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-xs font-extrabold uppercase tracking-widest mb-3">Skills</h3>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach (['TypeScript', 'React', 'Node.js', 'PostgreSQL', 'AWS', 'Docker'] as $skill): ?>
                            <span class="bg-purple-50 text-brand px-3 py-1.5 rounded-md text-xs font-semibold">
                                <?= htmlspecialchars($skill) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>

            <div class="absolute -bottom-8 -left-5 bg-white rounded-2xl shadow-xl p-5 w-52">
                <p class="text-xs text-gray-500 mb-3">Resume analysis</p>
                <div class="flex items-center justify-between">
                    <span class="text-3xl font-extrabold">82%</span>
                    <span class="text-xs text-green-600 font-bold">Strong</span>
                </div>
                <div class="h-2 bg-gray-100 rounded-full mt-3 overflow-hidden">
                    <div class="h-full bg-brand rounded-full" style="width:82%"></div>
                </div>
                <p class="text-xs text-gray-500 mt-3">24 keywords matched</p>
            </div>

        </div>
    </div>
</section>

<!-- Trust -->
<section class="py-12 border-b border-gray-100">
    <div class="max-w-6xl mx-auto px-6 text-center">
        <p class="text-xs uppercase tracking-widest text-gray-400 font-bold mb-8">Built for modern job seekers</p>
        <div class="flex flex-wrap justify-center gap-12 text-xl font-extrabold text-gray-400">
            <span>Hacker News</span>
            <span>Product Hunt</span>
            <span>X</span>
            <span>Reddit</span>
        </div>
    </div>
</section>

<!-- Build Score Target -->
<section id="resources" class="py-24">
    <div class="max-w-7xl mx-auto px-6">

        <div class="max-w-2xl mx-auto text-center mb-16">
            <p class="text-brand text-sm font-bold uppercase tracking-widest mb-3">Everything starts here</p>
            <h2 class="text-4xl font-extrabold mb-5">A resume that's ready before you apply.</h2>
            <p class="text-gray-600 leading-relaxed">
                Build, improve, and target your resume with tools designed
                to help you present your experience clearly.
            </p>
        </div>

        <div class="grid md:grid-cols-3 gap-8">

            <?php
            $features = [
                ['Build', "Create a professional resume with ATS-friendly templates and AI-powered writing tools."],
                ['Score', "Know exactly where your resume stands with actionable feedback on content and formatting."],
                ['Target', "Paste a job description and discover the skills and keywords your resume needs."]
            ];
            foreach ($features as $feature):
            ?>
                <div class="border border-gray-100 rounded-2xl p-8 hover:shadow-xl transition">
                    <div class="w-12 h-12 bg-purple-100 text-brand rounded-xl flex items-center justify-center text-xl font-bold mb-6">
                        <?= substr($feature[0], 0, 1) ?>
                    </div>
                    <h3 class="text-xl font-bold mb-4"><?= $feature[0] ?></h3>
                    <p class="text-gray-600 text-sm leading-relaxed mb-6">
                        <?= $feature[1] ?>
                    </p>
                    <a href="register.php" class="text-brand font-bold text-sm">Learn more →</a>
                </div>
            <?php endforeach; ?>

        </div>
    </div>
</section>

<!-- Targeted Resume -->
<section class="bg-soft py-24">
    <div class="max-w-7xl mx-auto px-6 grid lg:grid-cols-2 gap-16 items-center">

        <div>
            <p class="text-brand font-bold text-sm uppercase tracking-widest mb-4">Target every application</p>
            <h2 class="text-4xl font-extrabold leading-tight mb-6">
                Stop sending the same resume everywhere.
            </h2>
            <p class="text-gray-600 text-lg leading-relaxed mb-8">
                Your experience doesn't change. The job does.
                Hireva helps you adapt your resume to each opportunity without starting from scratch.
            </p>

            <a href="resume/checker.php" class="inline-block bg-brand text-white px-7 py-4 rounded-xl font-bold">
                Improve my resume
            </a>
        </div>

        <div class="bg-white p-8 rounded-2xl shadow-lg">
            <?php
            $steps = [
                ['Your Resume', 'Upload your existing resume'],
                ['Job Description', 'Add the job you want'],
                ['Hireva Analysis', 'Find matches and missing skills'],
                ['Targeted Resume', 'Improve your application']
            ];
            foreach ($steps as $index => $step):
            ?>
                <div class="flex gap-5 items-center">
                    <div class="w-12 h-12 rounded-full bg-purple-100 text-brand flex items-center justify-center font-bold">
                        <?= $index + 1 ?>
                    </div>
                    <div class="py-4">
                        <h3 class="font-bold"><?= $step[0] ?></h3>
                        <p class="text-sm text-gray-500"><?= $step[1] ?></p>
                    </div>
                </div>
                <?php if ($index !== 3): ?>
                    <div class="ml-6 h-6 border-l-2 border-dashed border-purple-200"></div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

    </div>
</section>

<!-- ATS Checker -->
<section class="py-24">
    <div class="max-w-7xl mx-auto px-6">
        <div class="grid lg:grid-cols-2 gap-16 items-center">

            <div>
                <h2 class="text-4xl font-extrabold mb-6">
                    Know how strong your resume is before you apply.
                </h2>
                <p class="text-gray-600 leading-relaxed mb-8">
                    Upload your resume and see what's working, what's missing,
                    and what needs improvement.
                </p>

                <a href="resume/checker.php" class="bg-brand text-white px-7 py-4 rounded-xl font-bold inline-block">
                    Check my resume
                </a>
            </div>

            <div class="bg-soft p-8 rounded-2xl">
                <div class="bg-white p-6 rounded-xl mb-4">
                    <p class="text-gray-500 text-sm mb-3">Resume Score</p>
                    <div class="flex justify-between items-center">
                        <span class="text-5xl font-extrabold">82%</span>
                        <span class="text-green-600 font-bold text-sm">Good progress</span>
                    </div>
                    <div class="h-3 bg-gray-100 rounded-full mt-5">
                        <div class="h-full bg-brand rounded-full" style="width:82%"></div>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <?php foreach ([['24','Keywords matched'],['5','Missing keywords'],['7','Improvements']] as $item): ?>
                        <div class="bg-white p-4 rounded-xl">
                            <p class="text-2xl font-extrabold"><?= $item[0] ?></p>
                            <p class="text-xs text-gray-500 mt-2"><?= $item[1] ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Templates -->
<section class="bg-soft py-24">
    <div class="max-w-7xl mx-auto px-6">
        <div class="text-center max-w-2xl mx-auto mb-14">
            <h2 class="text-4xl font-extrabold mb-5">ATS-friendly resume templates</h2>
            <p class="text-gray-600">Create a resume that looks professional and is easy for hiring systems to understand.</p>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-5">
            <?php
            $templates = [
                ['Simple','Clean and straightforward.'],
                ['Modern','Polished for modern professionals.'],
                ['Compact','Fit extensive experience into less space.'],
                ['Creative','Distinctive professional presentation.'],
                ['Professional','Traditional corporate formatting.']
            ];
            foreach ($templates as $template):
            ?>
                <div class="bg-white border border-gray-100 rounded-2xl p-5 hover:shadow-lg transition">
                    <div class="bg-gray-50 border border-gray-200 rounded-lg h-44 p-4 mb-5">
                        <div class="w-12 h-2 bg-brand rounded mb-3"></div>
                        <div class="w-24 h-2 bg-gray-300 rounded mb-5"></div>
                        <div class="w-full h-1.5 bg-gray-200 rounded mb-2"></div>
                        <div class="w-4/5 h-1.5 bg-gray-200 rounded mb-2"></div>
                        <div class="w-full h-1.5 bg-gray-200 rounded mb-5"></div>
                        <div class="w-20 h-2 bg-gray-300 rounded mb-3"></div>
                        <div class="w-full h-1.5 bg-gray-200 rounded mb-2"></div>
                        <div class="w-3/4 h-1.5 bg-gray-200 rounded"></div>
                    </div>
                    <h3 class="font-bold"><?= $template[0] ?></h3>
                    <p class="text-xs text-gray-500 mt-2 mb-5"><?= $template[1] ?></p>
                    <a href="register.php" class="text-brand text-sm font-bold">Customize →</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Free Tools -->
<section id="tools" class="py-24">
    <div class="max-w-7xl mx-auto px-6">
        <div class="max-w-2xl mb-14">
            <h2 class="text-4xl font-extrabold mb-5">AI tools that help you write better.</h2>
            <p class="text-gray-600">From summaries to bullet points, get stronger content without starting from a blank page.</p>
        </div>

        <div class="grid md:grid-cols-3 lg:grid-cols-5 gap-5">
            <?php
            $tools = [
                'AI Resume Writer',
                'AI Resume Editor',
                'Summary Generator',
                'Bullet Generator',
                'Keyword Targeting'
            ];
            foreach ($tools as $tool):
            ?>
                <a href="register.php" class="border border-gray-100 rounded-2xl p-6 hover:shadow-lg hover:border-purple-200 transition">
                    <div class="text-brand text-2xl font-bold mb-5">✦</div>
                    <h3 class="font-bold mb-3"><?= $tool ?></h3>
                    <p class="text-sm text-gray-500">Create stronger resume content with Hireva.</p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Testimonials -->
<section class="bg-soft py-24">
    <div class="max-w-7xl mx-auto px-6">
        <h2 class="text-4xl font-extrabold text-center mb-14">What users say</h2>

        <div class="grid md:grid-cols-3 gap-6">
            <?php
            $reviews = [
                "Hireva made it much easier to understand what was missing from my resume and what I should change before applying.",
                "Instead of guessing whether my resume matched the job, I could see exactly what needed to be improved.",
                "The AI suggestions helped me turn basic responsibilities into much stronger resume bullets."
            ];
            foreach ($reviews as $review):
            ?>
                <div class="bg-white p-8 rounded-2xl shadow-sm">
                    <div class="text-brand text-3xl mb-4">“</div>
                    <p class="text-gray-600 leading-relaxed"><?= $review ?></p>
                    <p class="font-bold text-sm mt-6">Hireva User</p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Pricing -->
<section id="pricing" class="py-24">
    <div class="max-w-7xl mx-auto px-6">
        <div class="text-center mb-14">
            <h2 class="text-4xl font-extrabold mb-4">Simple, transparent pricing</h2>
            <p class="text-gray-600">Choose the plan that fits your job search. Cancel anytime.</p>
        </div>

        <div class="grid md:grid-cols-3 gap-7">

            <?php
            $plans = [
                [
                    'Hireva Pro','$49','/month',
                    'For job seekers actively tailoring resumes.',
                    ['Resume upload and job matching','ATS compatibility score','Missing keyword detection','Actionable improvement guidance','Full analyzer workflow'],
                    'Start Pro'
                ],
                [
                    'Hireva Yearly','$580','/year',
                    'For longer job searches and career changes.',
                    ['Resume upload and job matching','ATS compatibility score','Missing keyword detection','Actionable improvement guidance','Full analyzer workflow'],
                    'Choose Yearly'
                ],
                [
                    'Free Tools','$0','',
                    'For quick improvements to your application.',
                    ['Resume keyword scanner','Bullet improver','Summary generator','Cover letter tools','ATS format preview'],
                    'Browse Free Tools'
                ]
            ];

            foreach ($plans as $index => $plan):
            ?>
                <div class="border <?= $index === 1 ? 'border-brand shadow-xl' : 'border-gray-200' ?> rounded-2xl p-8 relative">
                    <?php if ($index === 1): ?>
                        <span class="absolute -top-3 right-6 bg-brand text-white text-xs px-4 py-2 rounded-full font-bold">BEST VALUE</span>
                    <?php endif; ?>

                    <h3 class="text-xl font-bold"><?= $plan[0] ?></h3>
                    <div class="mt-5 mb-5">
                        <span class="text-5xl font-extrabold"><?= $plan[1] ?></span>
                        <span class="text-gray-500"><?= $plan[2] ?></span>
                    </div>

                    <p class="text-sm text-gray-500 mb-8"><?= $plan[3] ?></p>

                    <div class="space-y-4 mb-9">
                        <?php foreach ($plan[4] as $item): ?>
                            <p class="text-sm flex gap-3">
                                <span class="text-green-600 font-bold">✓</span>
                                <?= $item ?>
                            </p>
                        <?php endforeach; ?>
                    </div>

                    <a href="register.php" class="block text-center py-4 rounded-xl font-bold <?= $index === 1 ? 'bg-brand text-white' : 'bg-purple-50 text-brand' ?>">
                        <?= $plan[5] ?>
                    </a>
                </div>
            <?php endforeach; ?>

        </div>
    </div>
</section>

<!-- FAQ -->
<section class="bg-soft py-24">
    <div class="max-w-3xl mx-auto px-6">
        <h2 class="text-4xl font-extrabold text-center mb-12">Frequently asked questions</h2>

        <?php
        $faqs = [
            'What is Hireva?' => 'Hireva is a resume building and optimization platform that helps job seekers create, improve and tailor their resumes.',
            'Can Hireva improve my existing resume?' => 'Yes. You will be able to upload your resume, review its weaknesses and receive suggestions for improvement.',
            'Can Hireva tailor my resume to a job?' => 'Yes. Add a job description to identify relevant keywords and skills to address.',
            'Is Hireva an ATS checker?' => 'Hireva will analyze resume formatting, content and keyword relevance to help improve compatibility with applicant tracking systems.',
            'Can I create a resume from scratch?' => 'Yes. Hireva will provide structured sections and professional templates.',
            'Can Hireva write my cover letter?' => 'Yes. The platform will help you create targeted cover letters.',
            'Can Hireva help me prepare for interviews?' => 'Yes. Interview preparation tools will help you practice for upcoming interviews.'
        ];
        foreach ($faqs as $question => $answer):
        ?>
            <details class="bg-white border border-gray-100 rounded-xl p-6 mb-3 group">
                <summary class="font-bold cursor-pointer list-none flex justify-between items-center gap-4">
                    <?= $question ?>
                    <span class="text-brand text-xl group-open:rotate-45 transition">+</span>
                </summary>
                <p class="text-gray-600 text-sm leading-relaxed mt-4"><?= $answer ?></p>
            </details>
        <?php endforeach; ?>
    </div>
</section>

<!-- CTA -->
<section class="bg-brand py-20">
    <div class="max-w-4xl mx-auto px-6 text-center text-white">
        <h2 class="text-4xl lg:text-5xl font-extrabold mb-6">
            Build the resume that gets you hired.
        </h2>
        <p class="text-purple-100 text-lg mb-9">
            Create a stronger resume, tailor it to the jobs you want,
            and apply with confidence.
        </p>
        <div class="flex justify-center flex-wrap gap-4">
            <a href="register.php" class="bg-white text-brand px-7 py-4 rounded-xl font-bold">
                Try Hireva
            </a>
            <a href="resume/checker.php" class="border border-white/40 px-7 py-4 rounded-xl font-bold">
                Check my resume
            </a>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="bg-[#111827] text-gray-300 pt-16 pb-8">
    <div class="max-w-7xl mx-auto px-6">

        <div class="grid grid-cols-2 md:grid-cols-5 gap-10 pb-14">

            <div class="col-span-2">
                <h2 class="text-2xl font-extrabold text-white mb-4">Hireva<span class="text-purple-400">.</span></h2>
                <p class="text-sm leading-relaxed max-w-xs">
                    Make sure your resume matches the job before you apply.
                    Built for serious job seekers.
                </p>
            </div>

            <div>
                <h3 class="text-white font-bold mb-5">Product</h3>
                <ul class="space-y-3 text-sm">
                    <li><a href="#pricing" class="hover:text-white">Pricing</a></li>
                    <li><a href="#resources" class="hover:text-white">Why Hireva</a></li>
                    <li><a href="#tools" class="hover:text-white">Free Tools</a></li>
                    <li><a href="#resources" class="hover:text-white">FAQ</a></li>
                </ul>
            </div>

            <div>
                <h3 class="text-white font-bold mb-5">Resources</h3>
                <ul class="space-y-3 text-sm">
                    <li><a href="blog/" class="hover:text-white">Blog</a></li>
                    <li><a href="resources/" class="hover:text-white">All Resources</a></li>
                    <li><a href="examples.php" class="hover:text-white">Resume Examples</a></li>
                    <li><a href="tools/" class="hover:text-white">Free Tools</a></li>
                </ul>
            </div>

            <div>
                <h3 class="text-white font-bold mb-5">Company</h3>
                <ul class="space-y-3 text-sm">
                    <li><a href="contact.php" class="hover:text-white">Contact</a></li>
                    <li><a href="privacy.php" class="hover:text-white">Privacy</a></li>
                    <li><a href="terms.php" class="hover:text-white">Terms</a></li>
                    <li><a href="support.php" class="hover:text-white">Support</a></li>
                </ul>
            </div>

        </div>

        <div class="border-t border-gray-700 pt-7 flex flex-col md:flex-row justify-between gap-4 text-xs text-gray-400">
            <p>© <?= date('Y') ?> Hireva. Built for job seekers who want to apply with confidence.</p>
            <p>Built by SassyPack</p>
        </div>

    </div>
</footer>

<script>
    const menuButton = document.getElementById('menuButton');
    const mobileMenu = document.getElementById('mobileMenu');

    menuButton.addEventListener('click', () => {
        mobileMenu.classList.toggle('hidden');
    });
</script>

</body>
</html>
