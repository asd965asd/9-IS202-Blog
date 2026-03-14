<?php
require __DIR__ . '/config/db.php';

header('Content-Type: application/json; charset=utf-8');

$userId = $_SESSION['user_id'] ?? null;
if (!$userId) {
    echo json_encode([
        'success' => false,
        'error' => 'Чтобы поставить лайк, войдите в систему.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'error' => 'Некорректный метод запроса.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true) ?: [];

$type = $data['type'] ?? '';
$id = isset($data['id']) ? (int)$data['id'] : 0;

if (!in_array($type, ['post', 'comment'], true) || $id <= 0) {
    echo json_encode([
        'success' => false,
        'error' => 'Некорректные данные для лайка.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if ($type === 'post') {
        $update = $pdo->prepare('UPDATE posts SET likes = likes + 1 WHERE id = :id');
        $update->execute(['id' => $id]);

        $select = $pdo->prepare('SELECT likes FROM posts WHERE id = :id');
        $select->execute(['id' => $id]);
        $row = $select->fetch();
    } else {
        $update = $pdo->prepare('UPDATE comments SET likes = likes + 1 WHERE id = :id');
        $update->execute(['id' => $id]);

        $select = $pdo->prepare('SELECT likes FROM comments WHERE id = :id');
        $select->execute(['id' => $id]);
        $row = $select->fetch();
    }

    if (!$row) {
        echo json_encode([
            'success' => false,
            'error' => 'Объект для лайка не найден.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'success' => true,
        'likes' => (int)$row['likes'],
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Ошибка при сохранении лайка.'
    ], JSON_UNESCAPED_UNICODE);
}

