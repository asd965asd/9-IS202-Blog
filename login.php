<?php
require __DIR__ . '/config/db.php';

$pageTitle = 'Вход';
$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '') {
        $errors[] = 'Введите email.';
    }

    if ($password === '') {
        $errors[] = 'Введите пароль.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Неверный email или пароль.';
        } else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['user_name'] = $user['name'];

            header('Location: index.php');
            exit;
        }
    }
}

$registered = isset($_GET['registered']);

require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <h1 class="card-title">Вход в систему</h1>

    <?php if ($registered): ?>
        <div class="success">
            Регистрация прошла успешно. Теперь вы можете войти.
        </div>
    <?php endif; ?>

    <?php if ($errors): ?>
        <div class="error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="login.php" novalidate>
        <div>
            <label for="email">Логин / Email</label><br>
            <input type="email" id="email" name="email"
                   value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required>
        </div>
        <div>
            <label for="password">Пароль</label><br>
            <input type="password" id="password" name="password" required>
        </div>
        <div>
            <button type="submit" class="btn btn-primary">Войти</button>
        </div>
    </form>
</div>

<?php
require __DIR__ . '/includes/footer.php';
