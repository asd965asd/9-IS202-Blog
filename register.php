<?php
require __DIR__ . '/config/db.php';

$pageTitle = 'Регистрация';
$errors = [];
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if ($name === '') {
        $errors[] = 'Введите имя.';
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Введите корректный email.';
    }

    if (mb_strlen($password) < 6) {
        $errors[] = 'Пароль должен быть не менее 6 символов.';
    }

    if ($password !== $passwordConfirm) {
        $errors[] = 'Пароли не совпадают.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $existingUser = $stmt->fetch();

        if ($existingUser) {
            $errors[] = 'Пользователь с таким email уже зарегистрирован.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $insert = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :password_hash, :role)');
            $insert->execute([
                'name' => $name,
                'email' => $email,
                'password_hash' => $passwordHash,
                'role' => 'user',
            ]);

            header('Location: login.php?registered=1');
            exit;
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <h1 class="card-title">Регистрация</h1>

    <?php if ($errors): ?>
        <div class="error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="register.php" novalidate>
        <div>
            <label for="name">Имя</label><br>
            <input type="text" id="name" name="name"
                   value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" required>
        </div>
        <div>
            <label for="email">Email</label><br>
            <input type="email" id="email" name="email"
                   value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required>
        </div>
        <div>
            <label for="password">Пароль</label><br>
            <input type="password" id="password" name="password" required>
        </div>
        <div>
            <label for="password_confirm">Подтверждение пароля</label><br>
            <input type="password" id="password_confirm" name="password_confirm" required>
        </div>
        <div>
            <button type="submit" class="btn btn-primary">Зарегистрироваться</button>
        </div>
    </form>
</div>

<?php
require __DIR__ . '/includes/footer.php';
