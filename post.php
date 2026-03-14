<?php
require __DIR__ . '/config/db.php';

$postId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($postId <= 0) {
    http_response_code(404);
    $pageTitle = 'Пост не найден';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="card">
        <p>Пост не найден.</p>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Получаем пост с автором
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
    WHERE p.id = :id
    LIMIT 1
');
$stmt->execute(['id' => $postId]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    $pageTitle = 'Пост не найден';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="card">
        <p>Пост не найден.</p>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $post['title'];

// Комментарии к посту
$commentsStmt = $pdo->prepare('
    SELECT c.id,
           c.content,
           c.created_at,
           c.likes,
           u.name AS author_name
    FROM comments c
    JOIN users u ON u.id = c.user_id
    WHERE c.post_id = :post_id
    ORDER BY c.created_at ASC
');
$commentsStmt->execute(['post_id' => $postId]);
$comments = $commentsStmt->fetchAll();

$currentUserId = $_SESSION['user_id'] ?? null;

require __DIR__ . '/includes/header.php';
?>

<article class="card">
    <h1 class="card-title">
        <?php echo htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8'); ?>
    </h1>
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

    <div>
        <?php echo nl2br(htmlspecialchars($post['content'], ENT_QUOTES, 'UTF-8')); ?>
    </div>

    <div style="margin-top:12px;">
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

<section class="card" id="comments">
    <h2 class="card-title" style="font-size:18px;">Комментарии</h2>

    <div id="comments-list">
        <?php if (!$comments): ?>
            <p>Пока нет комментариев. Будьте первым!</p>
        <?php else: ?>
            <?php foreach ($comments as $comment): ?>
                <div class="comment" data-comment-id="<?php echo (int)$comment['id']; ?>">
                    <div class="comment-meta">
                        <?php echo htmlspecialchars($comment['author_name'], ENT_QUOTES, 'UTF-8'); ?>
                        |
                        <?php echo htmlspecialchars(date('d.m.Y H:i', strtotime($comment['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <div class="comment-body">
                        <?php echo nl2br(htmlspecialchars($comment['content'], ENT_QUOTES, 'UTF-8')); ?>
                    </div>
                    <div style="margin-top:4px;">
                        <button
                            type="button"
                            class="btn-like"
                            data-like
                            data-type="comment"
                            data-id="<?php echo (int)$comment['id']; ?>"
                        >
                            ❤️ <span data-like-count><?php echo (int)$comment['likes']; ?></span>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <hr style="margin:16px 0;">

    <?php if ($currentUserId): ?>
        <h3 style="font-size:16px;margin-top:0;">Добавить комментарий</h3>
        <form id="comment-form" data-comment-form action="add_comment.php" method="post" novalidate>
            <input type="hidden" name="post_id" value="<?php echo (int)$post['id']; ?>">
            <div>
                <textarea name="content" id="comment-content" placeholder="Ваш комментарий..." required></textarea>
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Отправить</button>
            </div>
        </form>
        <p id="comment-error" class="error" style="display:none;"></p>
    <?php else: ?>
        <p>Чтобы оставить комментарий, <a href="login.php">войдите</a>.</p>
    <?php endif; ?>
</section>

<script>
    // Локальный JS для AJAX-комментариев
    (function () {
        const form = document.getElementById('comment-form');
        if (!form) return;

        const contentInput = document.getElementById('comment-content');
        const errorEl = document.getElementById('comment-error');
        const commentsList = document.getElementById('comments-list');

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (!contentInput.value.trim()) {
                errorEl.textContent = 'Введите текст комментария.';
                errorEl.style.display = 'block';
                return;
            }
            errorEl.style.display = 'none';

            const postId = form.querySelector('input[name="post_id"]').value;

            try {
                const response = await fetch('add_comment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        post_id: postId,
                        content: contentInput.value
                    })
                });
                const result = await response.json();

                if (result.success) {
                    if (result.comment_html && commentsList) {
                        commentsList.insertAdjacentHTML('beforeend', result.comment_html);
                    }
                    contentInput.value = '';
                } else if (result.error) {
                    errorEl.textContent = result.error;
                    errorEl.style.display = 'block';
                }
            } catch (err) {
                console.error(err);
                errorEl.textContent = 'Ошибка при отправке комментария.';
                errorEl.style.display = 'block';
            }
        });
    })();
</script>

<?php
require __DIR__ . '/includes/footer.php';

