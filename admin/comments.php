<?php
require __DIR__ . '/../config/db.php';

if (($_SESSION['role'] ?? null) !== 'admin') {
    http_response_code(403);
    header('Location: ../index.php');
    exit;
}

$pageTitle = 'Админ: Комментарии';
$success = null;

// Удаление комментария (спам и т.п.)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $deleteId = (int)$_POST['delete_id'];
    if ($deleteId > 0) {
        $stmtDel = $pdo->prepare('DELETE FROM comments WHERE id = :id');
        $stmtDel->execute(['id' => $deleteId]);
        $success = 'Комментарий удалён.';
    }
}

// Последние комментарии
$stmt = $pdo->query('
    SELECT c.id,
           c.content,
           c.created_at,
           c.likes,
           u.name AS user_name,
           p.title AS post_title,
           p.id AS post_id
    FROM comments c
    JOIN users u ON u.id = c.user_id
    JOIN posts p ON p.id = c.post_id
    ORDER BY c.created_at DESC
    LIMIT 50
');
$comments = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <h1 class="card-title">Последние комментарии</h1>

    <?php if ($success): ?>
        <div class="success">
            <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <p style="font-size:13px;color:#6b7280;">
        Здесь можно просмотреть последние комментарии и удалить спам.
    </p>

    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            <thead>
            <tr>
                <th style="border-bottom:1px solid #e5e7eb;text-align:left;padding:6px;">ID</th>
                <th style="border-bottom:1px solid #e5e7eb;text-align:left;padding:6px;">Пользователь</th>
                <th style="border-bottom:1px solid #e5e7eb;text-align:left;padding:6px;">Пост</th>
                <th style="border-bottom:1px solid #e5e7eb;text-align:left;padding:6px;">Текст</th>
                <th style="border-bottom:1px solid #e5e7eb;text-align:left;padding:6px;">Дата</th>
                <th style="border-bottom:1px solid #e5e7eb;text-align:left;padding:6px;">Лайки</th>
                <th style="border-bottom:1px solid #e5e7eb;text-align:left;padding:6px;">Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$comments): ?>
                <tr>
                    <td colspan="7" style="padding:6px;">Комментариев пока нет.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($comments as $comment): ?>
                    <tr>
                        <td style="padding:6px;"><?php echo (int)$comment['id']; ?></td>
                        <td style="padding:6px;">
                            <?php echo htmlspecialchars($comment['user_name'], ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                        <td style="padding:6px;max-width:180px;">
                            <a href="../post.php?id=<?php echo (int)$comment['post_id']; ?>" target="_blank">
                                <?php echo htmlspecialchars($comment['post_title'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        </td>
                        <td style="padding:6px;max-width:260px;">
                            <?php
                            $text = strip_tags($comment['content']);
                            if (mb_strlen($text) > 120) {
                                $text = mb_substr($text, 0, 120) . '...';
                            }
                            echo htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
                            ?>
                        </td>
                        <td style="padding:6px;">
                            <?php echo htmlspecialchars(date('d.m.Y H:i', strtotime($comment['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                        <td style="padding:6px;"><?php echo (int)$comment['likes']; ?></td>
                        <td style="padding:6px;">
                            <form method="post" action="comments.php" onsubmit="return confirm('Удалить комментарий?');">
                                <input type="hidden" name="delete_id" value="<?php echo (int)$comment['id']; ?>">
                                <button type="submit" class="btn btn-danger">Удалить</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require __DIR__ . '/../includes/footer.php';

