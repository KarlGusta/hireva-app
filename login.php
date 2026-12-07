
<?php

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $result = login_user($email, $password);

    if ($result['success']) {
        header('Location: dashboard.php');
        exit;
    }

    $error = $result['message'];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Hireva</title>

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
            Welcome back
        </h1>

        <p class="text-gray-500">
            Sign in to continue working on your career.
        </p>

    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">

        <?php if ($error): ?>
            <div class="bg-red-50 border border-red-100 text-red-700 text-sm rounded-lg p-4 mb-6">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="space-y-5">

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
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                    class="w-full border border-gray-200 rounded-xl px-4 py-3 outline-none focus:border-brand focus:ring-2 focus:ring-purple-100"
                >
            </div>

            <button
                type="submit"
                class="w-full bg-brand text-white py-4 rounded-xl font-bold hover:bg-purple-800 transition"
            >
                Login
            </button>

        </form>

        <p class="text-center text-sm text-gray-500 mt-7">
            Don't have an account?
            <a href="register.php" class="text-brand font-bold hover:underline">
                Create account
            </a>
        </p>

    </div>

    <p class="text-center text-xs text-gray-400 mt-7">
        © <?= date('Y') ?> Hireva. All rights reserved.
    </p>

</div>

</body>
</html>
