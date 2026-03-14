<?php
require __DIR__ . '/config/db.php';

$pageTitle = 'Главная';

// Пагинация
$perPage = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}
$offset = ($page - 1) * $perPage;

// Общее количество постов
$totalStmt = $pdo->query('SELECT COUNT(*) AS cnt FROM posts');
$totalRow = $totalStmt->fetch();
$totalPosts = $totalRow ? (int)$totalRow['cnt'] : 0;
$totalPages = $totalPosts > 0 ? (int)ceil($totalPosts / $perPage) : 1;

// Список постов с именем автора
$stmt = $pdo->prepare('
    SELECT p.id,
           p.title,
           p.content,
           p.image_path,
           p.created_at,
           p.likes,
           u.name AS author_name
    FROM posts p
    JOIN users u ON u.id = p.user_id
    ORDER BY p.created_at DESC
    LIMIT :limit OFFSET :offset
');
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';

function renderPreview(string $text, int $length = 200): string
{
    $clean = strip_tags($text);
    if (mb_strlen($clean) <= $length) {
        return $clean;
    }
    return mb_substr($clean, 0, $length) . '...';
}
?>

<?php if (!$posts): ?>
    <div class="card">
        <p>Пока нет ни одного поста.</p>
    </div>
<?php endif; ?>

<?php foreach ($posts as $post): ?>
    <article class="card">
        <h2 class="card-title">
            <a href="post.php?id=<?php echo (int)$post['id']; ?>">
                <?php echo htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8'); ?>
            </a>
        </h2>
        <div class="card-meta">
            Автор:
            <?php echo htmlspecialchars($post['author_name'], ENT_QUOTES, 'UTF-8'); ?>
            |
            <?php echo htmlspecialchars(date('d.m.Y H:i', strtotime($post['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
        </div>

        <?php if (!empty($post['image_path'])): ?>
            <div class="card-image">
                <img src="<?php echo htmlspecialchars($post['image_path'], ENT_QUOTES, 'UTF-8'); ?>"
                     alt="Картинка поста">
            </div>
        <?php endif; ?>

        <p>
            <?php echo nl2br(htmlspecialchars(renderPreview($post['content']), ENT_QUOTES, 'UTF-8')); ?>
        </p>

        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;">
            <a href="post.php?id=<?php echo (int)$post['id']; ?>" class="btn btn-ghost">Читать далее</a>

            <button
                type="button"
                class="btn-like"
                data-like
                data-type="post"
                data-id="<?php echo (int)$post['id']; ?>"
            >
                ❤️ <span data-like-count><?php echo (int)$post['likes']; ?></span>
            </button>
        </div>
    </article>
<?php endforeach; ?>

<?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>">Предыдущая</a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i === $page): ?>
                <span class="active"><?php echo $i; ?></span>
            <?php else: ?>
                <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
            <a href="?page=<?php echo $page + 1; ?>">Следующая</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php
require __DIR__ . '/includes/footer.php';

