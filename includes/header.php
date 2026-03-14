<?php
if (!isset($pageTitle)) {
    $pageTitle = 'Мой блог';
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentUserId = $_SESSION['user_id'] ?? null;
$currentUserRole = $_SESSION['role'] ?? null;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/pracrika/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="/pracrika/index.php" class="logo">Мой блог</a>

        <input type="checkbox" id="nav-toggle" class="nav-toggle">
        <label for="nav-toggle" class="nav-toggle-label">
            <span></span>
        </label>

        <nav class="main-nav">
            <ul>
                <li><a href="/pracrika/index.php">Главная</a></li>
                <?php if ($currentUserId): ?>
                    <li><a href="/pracrika/profile.php">Профиль</a></li>
                    <?php if ($currentUserRole === 'admin'): ?>
                        <li><a href="/pracrika/admin/posts.php">Админка</a></li>
                    <?php endif; ?>
                    <li><a href="/pracrika/logout.php">Выйти</a></li>
                <?php else: ?>
                    <li><a href="/pracrika/register.php">Регистрация</a></li>
                    <li><a href="/pracrika/login.php">Войти</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>
<main class="site-main">
    <div class="container">

