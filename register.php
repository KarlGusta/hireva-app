
<?php

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($password !== $confirmPassword) {
        $error = 'Your passwords do not match.';
    } else {
        $result = register_user($name, $email, $password);

        if ($result['success']) {
            header('Location: dashboard.php');
            exit;
        }

        $error = $result['message'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | Hireva</title>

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

<body class="bg-[#F8F7FC] min-h-screen flex items-center justify-center px-5 py-12">

<div class="w-full max-w-md">

    <div class="text-center mb-8">
        <a href="index.php" class="text-3xl font-extrabold text-ink">
            Hireva<span class="text-brand">.</span>
        </a>

        <h1 class="text-3xl font-extrabold mt-8 mb-3">
            Create your account
        </h1>

        <p class="text-gray-500">
            Start building a resume that gets you noticed.
        </p>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">

        <?php if ($error): ?>
            <div class="bg-red-50 border border-red-100 text-red-700 text-sm rounded-lg p-4 mb-6">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" class="space-y-5">

            <div>
                <label for="name" class="block text-sm font-semibold mb-2">
                    Full name
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?= htmlspecialchars($name) ?>"
                    placeholder="Enter your full name"
                    maxlength="150"
                    autocomplete="name"
                    required
                    class="w-full border border-gray-200 rounded-xl px-4 py-3 outline-none focus:border-brand focus:ring-2 focus:ring-purple-100"
                >
            </div>

            <div>
                <label for="email" class="block text-sm font-semibold mb-2">
                    Email address
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($email) ?>"
                    placeholder="you@example.com"
                    maxlength="190"
                    autocomplete="email"
                    required
                    class="w-full border border-gray-200 rounded-xl px-4 py-3 outline-none focus:border-brand focus:ring-2 focus:ring-purple-100"
                >
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold mb-2">
                    Password
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="At least 8 characters"
                    minlength="8"
                    autocomplete="new-password"
                    required
                    class="w-full border border-gray-200 rounded-xl px-4 py-3 outline-none focus:border-brand focus:ring-2 focus:ring-purple-100"
                >
            </div>

            <div>
                <label for="confirm_password" class="block text-sm font-semibold mb-2">
                    Confirm password
                </label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Enter your password again"
                    minlength="8"
                    autocomplete="new-password"
                    required
                    class="w-full border border-gray-200 rounded-xl px-4 py-3 outline-none focus:border-brand focus:ring-2 focus:ring-purple-100"
                >
            </div>

            <button
                type="submit"
                class="w-full bg-brand text-white py-4 rounded-xl font-bold hover:bg-purple-800 transition"
            >
                Create Account
            </button>

        </form>

        <p class="text-center text-sm text-gray-500 mt-7">
            Already have an account?
            <a href="login.php" class="text-brand font-bold hover:underline">
                Log in
            </a>
        </p>

    </div>

    <p class="text-center text-xs text-gray-400 mt-7">
        © <?= date('Y') ?> Hireva. All rights reserved.
    </p>

</div>

</body>
</html>
