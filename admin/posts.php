<?php
require __DIR__ . '/../config/db.php';

if (($_SESSION['role'] ?? null) !== 'admin') {
    http_response_code(403);
    header('Location: ../index.php');
    exit;
}

$pageTitle = 'Админ: Посты';
$errors = [];
$success = null;

// Обработка форм: создание, обновление, удаление
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = $_POST['form_action'] ?? '';

    if ($formAction === 'create' || $formAction === 'update') {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $postId = isset($_POST['id']) ? (int)$_POST['id'] : 0;

        if ($title === '') {
            $errors[] = 'Введите заголовок.';
        }
        if ($content === '') {
            $errors[] = 'Введите текст поста.';
        }

        $imagePath = null;
        $uploadDir = __DIR__ . '/../uploads';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        if (!empty($_FILES['image']['name']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $tmpName = $_FILES['image']['tmp_name'];
            $originalName = $_FILES['image']['name'];
            $size = (int)$_FILES['image']['size'];

            $allowedExt = ['jpg', 'jpeg', 'png', 'gif'];
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

            if (!in_array($ext, $allowedExt, true)) {
                $errors[] = 'Допустимые форматы изображения: jpg, jpeg, png, gif.';
            }

            if ($size > 2 * 1024 * 1024) { // 2 МБ
                $errors[] = 'Размер изображения не должен превышать 2 МБ.';
            }

            if (!$errors) {
                $newName = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $destPath = $uploadDir . '/' . $newName;
                if (move_uploaded_file($tmpName, $destPath)) {
                    $imagePath = 'uploads/' . $newName;
                } else {
                    $errors[] = 'Не удалось сохранить файл изображения.';
                }
            }
        }

        if (!$errors) {
            if ($formAction === 'create') {
                $stmt = $pdo->prepare('
                    INSERT INTO posts (user_id, title, content, image_path)
                    VALUES (:user_id, :title, :content, :image_path)
                ');
                $stmt->execute([
                    'user_id' => $_SESSION['user_id'],
                    'title' => $title,
                    'content' => $content,
                    'image_path' => $imagePath,
                ]);
                $success = 'Пост успешно создан.';
            } elseif ($formAction === 'update' && $postId > 0) {
                // Получаем старый путь к изображению
                $old = $pdo->prepare('SELECT image_path FROM posts WHERE id = :id');
                $old->execute(['id' => $postId]);
                $oldPost = $old->fetch();

                if ($imagePath === null && $oldPost) {
                    $imagePath = $oldPost['image_path'];
                } elseif ($imagePath !== null && $oldPost && $oldPost['image_path']) {
                    $oldFile = __DIR__ . '/../' . $oldPost['image_path'];
                    if (is_file($oldFile)) {
                        @unlink($oldFile);
                    }
                }

                $stmt = $pdo->prepare('
                    UPDATE posts
                    SET title = :title,
                        content = :content,
                        image_path = :image_path,
                        updated_at = NOW()
                    WHERE id = :id
                ');
                $stmt->execute([
                    'title' => $title,
                    'content' => $content,
                    'image_path' => $imagePath,
                    'id' => $postId,
                ]);
                $success = 'Пост успешно обновлён.';
            }
        }
    } elseif ($formAction === 'delete') {
        $postId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($postId > 0) {
            // Удаляем картинку, если есть
            $old = $pdo->prepare('SELECT image_path FROM posts WHERE id = :id');
            $old->execute(['id' => $postId]);
            $oldPost = $old->fetch();

            if ($oldPost && $oldPost['image_path']) {
                $oldFile = __DIR__ . '/../' . $oldPost['image_path'];
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }

            // Комментарии удалятся каскадно (ON DELETE CASCADE)
            $del = $pdo->prepare('DELETE FROM posts WHERE id = :id');
            $del->execute(['id' => $postId]);
            $success = 'Пост и его комментарии удалены.';
        }
    }
}

// Для формы редактирования
$editPost = null;
if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'edit') {
    $editId = (int)$_GET['id'];
    if ($editId > 0) {
        $stmtEdit = $pdo->prepare('SELECT * FROM posts WHERE id = :id');
        $stmtEdit->execute(['id' => $editId]);
        $editPost = $stmtEdit->fetch();
        if (!$editPost) {
            $errors[] = 'Пост для редактирования не найден.';
        }
    }
}

// Список всех постов
$stmt = $pdo->query('
    SELECT p.id,
           p.title,
           p.created_at,
           p.updated_at,
           p.likes,
           u.name AS author_name
    FROM posts p
    JOIN users u ON u.id = p.user_id
    ORDER BY p.created_at DESC
');
$posts = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <h1 class="card-title">Управление постами</h1>

    <?php if ($errors): ?>
        <div class="error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="success">
            <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <h2 style="font-size:18px;margin-top:16px;">Список постов</h2>
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            <thead>
            <tr>
                <th style="border-bottom:1px solid #e5e7eb;text-align:left;padding:6px;">ID</th>
                <th style="border-bottom:1px solid #e5e7eb;text-align:left;padding:6px;">Заголовок</th>
                <th style="border-bottom:1px solid #e5e7eb;text-align:left;padding:6px;">Автор</th>
                <th style="border-bottom:1px solid #e5e7eb;text-align:left;padding:6px;">Создан</th>
                <th style="border-bottom:1px solid #e5e7eb;text-align:left;padding:6px;">Обновлён</th>
                <th style="border-bottom:1px solid #e5e7eb;text-align:left;padding:6px;">Лайки</th>
                <th style="border-bottom:1px solid #e5e7eb;text-align:left;padding:6px;">Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$posts): ?>
                <tr>
                    <td colspan="7" style="padding:6px;">Постов пока нет.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <tr>
                        <td style="padding:6px;"><?php echo (int)$post['id']; ?></td>
                        <td style="padding:6px;max-width:220px;">
                            <?php echo htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                        <td style="padding:6px;">
                            <?php echo htmlspecialchars($post['author_name'], ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                        <td style="padding:6px;">
                            <?php echo htmlspecialchars(date('d.m.Y H:i', strtotime($post['created_at'])), ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                        <td style="padding:6px;">
                            <?php if ($post['updated_at']): ?>
                                <?php echo htmlspecialchars(date('d.m.Y H:i', strtotime($post['updated_at'])), ENT_QUOTES, 'UTF-8'); ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td style="padding:6px;"><?php echo (int)$post['likes']; ?></td>
                        <td style="padding:6px;white-space:nowrap;">
                            <a class="btn btn-ghost" href="posts.php?action=edit&id=<?php echo (int)$post['id']; ?>">Редактировать</a>
                            <form action="posts.php" method="post" style="display:inline;" onsubmit="return confirm('Удалить пост и все его комментарии?');">
                                <input type="hidden" name="form_action" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int)$post['id']; ?>">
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

<div class="card" style="margin-top:16px;">
    <h2 class="card-title" style="font-size:18px;">
        <?php echo $editPost ? 'Редактировать пост' : 'Добавить пост'; ?>
    </h2>

    <form action="posts.php<?php echo $editPost ? '?action=edit&id=' . (int)$editPost['id'] : ''; ?>" method="post" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="form_action" value="<?php echo $editPost ? 'update' : 'create'; ?>">
        <?php if ($editPost): ?>
            <input type="hidden" name="id" value="<?php echo (int)$editPost['id']; ?>">
        <?php endif; ?>

        <div>
            <label for="title">Заголовок</label><br>
            <input type="text" id="title" name="title"
                   value="<?php echo htmlspecialchars($editPost['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
        </div>
        <div>
            <label for="content">Текст</label><br>
            <textarea id="content" name="content" required><?php
                echo htmlspecialchars($editPost['content'] ?? '', ENT_QUOTES, 'UTF-8');
                ?></textarea>
        </div>
        <div>
            <label for="image">Картинка (jpg, png, gif, до 2 МБ)</label><br>
            <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.gif">
            <?php if (!empty($editPost['image_path'])): ?>
                <div style="margin-top:6px;">
                    <span style="font-size:13px;color:#6b7280;">Текущая картинка:</span><br>
                    <img src="../<?php echo htmlspecialchars($editPost['image_path'], ENT_QUOTES, 'UTF-8'); ?>"
                         alt="Текущая картинка" style="max-width:200px;max-height:150px;border-radius:4px;">
                </div>
            <?php endif; ?>
        </div>
        <div>
            <button type="submit" class="btn btn-primary">
                <?php echo $editPost ? 'Сохранить' : 'Создать'; ?>
            </button>
        </div>
    </form>
</div>

<?php
require __DIR__ . '/../includes/footer.php';

