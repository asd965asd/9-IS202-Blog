<?php
require __DIR__ . '/config/db.php';

$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    header('Location: login.php');
    exit;
}

// Информация о пользователе
$stmtUser = $pdo->prepare('
    SELECT id, name, email, role, created_at
    FROM users
    WHERE id = :id
    LIMIT 1
');
$stmtUser->execute(['id' => $userId]);
$user = $stmtUser->fetch();

if (!$user) {
    // Если пользователь исчез (удалён), разлогиниваем
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

// Статистика пользователя
$stmtStats = $pdo->prepare('
    SELECT
        (SELECT COUNT(*) FROM posts WHERE user_id = :id)               AS posts_count,
        (SELECT COUNT(*) FROM comments WHERE user_id = :id)            AS comments_count,
        (SELECT COALESCE(SUM(likes), 0) FROM posts WHERE user_id = :id)    AS likes_on_posts,
        (SELECT COALESCE(SUM(likes), 0) FROM comments WHERE user_id = :id) AS likes_on_comments
');
$stmtStats->execute(['id' => $userId]);
$stats = $stmtStats->fetch() ?: [
    'posts_count' => 0,
    'comments_count' => 0,
    'likes_on_posts' => 0,
    'likes_on_comments' => 0,
];

// Последние посты пользователя
$stmtPosts = $pdo->prepare('
    SELECT id, title, created_at, likes
    FROM posts
    WHERE user_id = :id
    ORDER BY created_at DESC
    LIMIT 5
');
$stmtPosts->execute(['id' => $userId]);
$userPosts = $stmtPosts->fetchAll();

$pageTitle = 'Профиль';

require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <h1 class="card-title">Профиль</h1>

    <div class="profile-main">
        <div class="profile-avatar">
            <div class="profile-avatar-circle">
                <?php echo mb_strtoupper(mb_substr($user['name'], 0, 1, 'UTF-8'), 'UTF-8'); ?>
            </div>
        </div>

        <div class="profile-info">
            <h2 class="profile-name">
                <?php echo htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8'); ?>
            </h2>
            <p class="profile-email">
                <?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?>
            </p>
            <p class="profile-role">
                <?php echo $user['role'] === 'admin'
                    ? 'Администратор'
                    : 'Пользователь'; ?>
            </p>
            <p class="profile-created">
                На сайте с
                <?php echo htmlspecialchars(date('d.m.Y', strtotime($user['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
            </p>
        </div>
    </div>

    <div class="profile-stats">
        <div class="profile-stat">
            <div class="profile-stat-label">Постов</div>
            <div class="profile-stat-value">
                <?php echo (int)$stats['posts_count']; ?>
            </div>
        </div>
        <div class="profile-stat">
            <div class="profile-stat-label">Комментариев</div>
            <div class="profile-stat-value">
                <?php echo (int)$stats['comments_count']; ?>
            </div>
        </div>
        <div class="profile-stat">
            <div class="profile-stat-label">Лайков на постах</div>
            <div class="profile-stat-value">
                <?php echo (int)$stats['likes_on_posts']; ?>
            </div>
        </div>
        <div class="profile-stat">
            <div class="profile-stat-label">Лайков на комментариях</div>
            <div class="profile-stat-value">
                <?php echo (int)$stats['likes_on_comments']; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($userPosts): ?>
    <div class="card">
        <h2 class="card-title" style="font-size:18px;">Мои последние посты</h2>
        <ul class="profile-posts">
            <?php foreach ($userPosts as $post): ?>
                <li class="profile-post-item">
                    <a href="post.php?id=<?php echo (int)$post['id']; ?>">
                        <?php echo htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                    <span class="profile-post-meta">
                        <?php echo htmlspecialchars(date('d.m.Y', strtotime($post['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
                        • ❤️ <?php echo (int)$post['likes']; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php
require __DIR__ . '/includes/footer.php';

