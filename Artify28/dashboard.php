<?php
// Start session only once
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Handle logout
if (isset($_GET['logout'])) {

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();

    header('Location: login.php');
    exit;
}

$dashboardPages = [
    'portfolio' => [
        'title'   => 'Portfolio',
        'content' => 'phpfiles/main content/portfolio.php',
        'css'     => 'assets/design/portfolio.css',
    ],
    'commission' => [
        'title'   => 'Commission',
        'content' => 'phpfiles/main content/commission.php',
        'css'     => 'assets/design/commission.css',
    ],
];

$activePage = $_GET['page'] ?? 'portfolio';

if (!isset($dashboardPages[$activePage])) {
    $activePage = 'portfolio';
}

$pageConfig = $dashboardPages[$activePage];
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <?php include_once 'phpfiles/header/header_dashboard.php'; ?>

    <link rel="stylesheet" href="<?= htmlspecialchars($pageConfig['css'], ENT_QUOTES, 'UTF-8') ?>">

    <title><?= htmlspecialchars($pageConfig['title'], ENT_QUOTES, 'UTF-8') ?> | Artyify</title>

</head>

<body>

    <!-- Dashboard Navbar -->
    <?php include_once 'phpfiles/navigation/navbar_dashboard.php'; ?>

    <!-- Dashboard Sidebar -->
    <?php include_once 'phpfiles/navigation/sidebar_dashboard.php'; ?>

    <!-- Dashboard Main Content -->
    <main class="dashboard-content <?= htmlspecialchars($activePage, ENT_QUOTES, 'UTF-8') ?>">

        <?php include $pageConfig['content']; ?>

    </main>

</body>
</html>