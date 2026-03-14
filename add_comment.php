<?php
require __DIR__ . '/config/db.php';

function isAjaxRequest(): bool
{
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function jsonResponse(array $data): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    if (isAjaxRequest()) {
        jsonResponse([
            'success' => false,
            'error' => 'Чтобы оставить комментарий, войдите в систему.'
        ]);
    } else {
        header('Location: login.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (isAjaxRequest()) {
        jsonResponse(['success' => false, 'error' => 'Некорректный метод запроса.']);
    } else {
        header('Location: index.php');
        exit;
    }
}

// Получаем данные: либо JSON (AJAX), либо обычную форму
$data = null;
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true) ?: [];
} else {
    $data = $_POST;
}

$postId = isset($data['post_id']) ? (int)$data['post_id'] : 0;
$content = trim($data['content'] ?? '');

if ($postId <= 0 || $content === '') {
    if (isAjaxRequest()) {
        jsonResponse(['success' => false, 'error' => 'Заполните текст комментария.']);
    } else {
        header('Location: post.php?id=' . $postId);
        exit;
    }
}

// Проверяем, что пост существует
$postStmt = $pdo->prepare('SELECT id FROM posts WHERE id = :id LIMIT 1');
$postStmt->execute(['id' => $postId]);
if (!$postStmt->fetch()) {
    if (isAjaxRequest()) {
        jsonResponse(['success' => false, 'error' => 'Пост не найден.']);
    } else {
        header('Location: index.php');
        exit;
    }
}

// Добавляем комментарий
$insert = $pdo->prepare('
    INSERT INTO comments (post_id, user_id, content)
    VALUES (:post_id, :user_id, :content)
');
$insert->execute([
    'post_id' => $postId,
    'user_id' => $userId,
    'content' => $content,
]);

$commentId = (int)$pdo->lastInsertId();

// Получаем комментарий с именем автора
$commentStmt = $pdo->prepare('
    SELECT c.id,
           c.content,
           c.created_at,
           c.likes,
           u.name AS author_name
    FROM comments c
    JOIN users u ON u.id = c.user_id
    WHERE c.id = :id
    LIMIT 1
');
$commentStmt->execute(['id' => $commentId]);
$comment = $commentStmt->fetch();

if (isAjaxRequest()) {
    if (!$comment) {
        jsonResponse(['success' => false, 'error' => 'Ошибка при сохранении комментария.']);
    }

    ob_start();
    ?>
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
    <?php
    $html = ob_get_clean();

    jsonResponse([
        'success' => true,
        'comment_html' => $html,
    ]);
} else {
    header('Location: post.php?id=' . $postId . '#comments');
    exit;
}

