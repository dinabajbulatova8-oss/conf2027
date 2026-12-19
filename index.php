<?php
require_once 'models.php';

$page = $_GET['page'] ?? 'home';
$errors = [];
$success = '';

// Обработка форм
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        $data = $_POST;
        $errors = User::validate($data);
        if (empty($errors)) {
            try {
                User::register($data);
                header('Location: ?page=login&ok=1');
                exit;
            } catch (Exception $e) {
                $errors['login'] = 'Логин уже занят';
            }
        }
    }

    if ($action === 'login') {
        $user = User::login($_POST['login'], $_POST['password']);
        if ($user) {
            $_SESSION['user'] = $user;
            header('Location: ?page=' . ($user['role'] === 'admin' ? 'admin' : 'bookings'));
            exit;
        } else {
            $errors['login'] = 'Неверный логин или пароль';
        }
    }

    if ($action === 'logout') {
        session_destroy();
        header('Location: ?page=login');
        exit;
    }

    if ($action === 'booking' && isset($_SESSION['user'])) {
        Booking::create($_POST, $_SESSION['user']['id']);
        header('Location: ?page=bookings&ok=1');
        exit;
    }

    if ($action === 'review' && isset($_SESSION['user'])) {
        Review::create($_POST, $_SESSION['user']['id'], $_POST['booking_id']);
        header('Location: ?page=bookings&ok=1');
        exit;
    }

    if ($action === 'status' && isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin') {
        Booking::updateStatus($_POST['booking_id'], $_POST['status']);
        header('Location: ?page=admin&ok=1');
        exit;
    }
}

if (isset($_GET['ok'])) $success = 'Операция выполнена успешно!';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Конференции.РФ</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="?page=home">Конференции.РФ</a>
        <?php if (isset($_SESSION['user'])): ?>
            <div class="text-white d-flex align-items-center gap-2">
                <span class="d-none d-sm-inline"><?= htmlspecialchars($_SESSION['user']['fio']) ?></span>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="logout">
                    <button class="btn btn-sm btn-outline-light">Выйти</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</nav>

<div class="container">
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <?php if ($page === 'home' || $page === 'login'): ?>
        <div class="row justify-content-center">
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h3 class="text-center mb-4">Вход</h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="login">
                            <div class="mb-3">
                                <label class="form-label">Логин</label>
                                <input type="text" name="login" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Пароль</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <?php if (!empty($errors['login'])): ?>
                                <div class="alert alert-danger py-2"><?= $errors['login'] ?></div>
                            <?php endif; ?>
                            <button class="btn btn-primary w-100">Войти</button>
                        </form>
                        <div class="text-center mt-3">
                            <a href="?page=register">Еще не зарегистрированы? Регистрация</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($page === 'register'): ?>
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-5">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h3 class="text-center mb-4">Регистрация</h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="register">
                            <?php foreach ([
                                'login' => ['Логин (латиница/цифры, от 6 символов)', 'text'],
                                'password' => ['Пароль (минимум 8 символов)', 'password'],
                                'fio' => ['ФИО (кириллица)', 'text'],
                                'phone' => ['Телефон 8(XXX)XXX-XX-XX', 'text'],
                                'email' => ['Email', 'email'],
                            ] as $name => [$label, $type]): ?>
                                <div class="mb-3">
                                    <label class="form-label"><?= $label ?></label>
                                    <input type="<?= $type ?>" name="<?= $name ?>"
                                           class="form-control <?= !empty($errors[$name]) ? 'is-invalid' : '' ?>"
                                           value="<?= htmlspecialchars($_POST[$name] ?? '') ?>" required>
                                    <?php if (!empty($errors[$name])): ?>
                                        <div class="invalid-feedback"><?= $errors[$name] ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                            <button class="btn btn-primary w-100">Создать пользователя</button>
                        </form>
                        <div class="text-center mt-3">
                            <a href="?page=login">Уже зарегистрированы? Войти</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($page === 'bookings' && isset($_SESSION['user'])): ?>
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <h2>Мои заявки</h2>
            <a href="?page=new_booking" class="btn btn-success">+ Новая заявка</a>
        </div>
        <div class="row">
            <?php foreach (Booking::getByUser($_SESSION['user']['id']) as $b): ?>
                <div class="col-12 col-md-6 mb-3">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($b['room_name']) ?></h5>
                            <p class="mb-1">📅 <?= htmlspecialchars($b['start_date']) ?></p>
                            <p class="mb-2">💳 <?= htmlspecialchars($b['payment_method']) ?></p>
                            <span class="badge bg-<?= $b['status']==='Завершено'?'success':($b['status']==='Новая'?'warning':'info') ?> mb-2"><?= $b['status'] ?></span>
                            <?php
                                $review = Review::getByBooking($b['id']);
                                if ($b['status'] === 'Завершено' && !$review):
                            ?>
                                <hr>
                                <form method="POST">
                                    <input type="hidden" name="action" value="review">
                                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                    <select name="rating" class="form-select form-select-sm mb-2" required>
                                        <option value="5">⭐⭐⭐⭐⭐ Отлично</option>
                                        <option value="4">⭐⭐⭐⭐ Хорошо</option>
                                        <option value="3">⭐⭐⭐ Нормально</option>
                                    </select>
                                    <textarea name="text" class="form-control form-control-sm mb-2" placeholder="Отзыв..." required></textarea>
                                    <button class="btn btn-sm btn-primary w-100">Оставить отзыв</button>
                                </form>
                            <?php elseif ($review): ?>
                                <hr>
                                <small class="text-muted">💬 <?= htmlspecialchars($review['text']) ?> (<?= $review['rating'] ?>/5)</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php elseif ($page === 'new_booking' && isset($_SESSION['user'])): ?>
        <div class="row justify-content-center">
            <div class="col-12 col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h3 class="mb-4">Новая заявка</h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="booking">
                            <div class="mb-3">
                                <label class="form-label">Помещение</label>
                                <select name="room_id" class="form-select" required>
                                    <?php foreach (getDB()->query("SELECT * FROM rooms") as $r): ?>
                                        <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['name']) ?> (<?= htmlspecialchars($r['type']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Дата начала</label>
                                <input type="date" name="start_date" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Способ оплаты</label>
                                <select name="payment_method" class="form-select" required>
                                    <option value="Очное">При очном посещении</option>
                                    <option value="СБП">Перевод по системе СБП</option>
                                </select>
                            </div>
                            <button class="btn btn-primary w-100">Отправить заявку</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($page === 'admin' && isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin'): ?>
        <?php $filter = $_GET['status'] ?? 'all'; ?>
        <h2 class="mb-4">Панель администратора</h2>
        <div class="mb-3 d-flex flex-wrap gap-2">
            <a href="?page=admin&status=all" class="btn btn-sm btn-outline-secondary <?= $filter==='all'?'active':'' ?>">Все</a>
            <a href="?page=admin&status=Новая" class="btn btn-sm btn-outline-warning <?= $filter==='Новая'?'active':'' ?>">Новые</a>
            <a href="?page=admin&status=Мероприятие назначено" class="btn btn-sm btn-outline-info">Назначено</a>
            <a href="?page=admin&status=Завершено" class="btn btn-sm btn-outline-success <?= $filter==='Завершено'?'active':'' ?>">Завершено</a>
        </div>
        <div class="row">
            <?php foreach (Booking::getAll($filter) as $b): ?>
                <div class="col-12 col-md-6 mb-3">
                    <div class="card border-primary h-100 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title">Заявка #<?= $b['id'] ?></h5>
                            <p class="mb-1"><strong>Клиент:</strong> <?= htmlspecialchars($b['user_fio']) ?></p>
                            <p class="mb-1"><small class="text-muted"><?= htmlspecialchars($b['user_phone']) ?></small></p>
                            <p class="mb-1"><strong>Помещение:</strong> <?= htmlspecialchars($b['room_name']) ?></p>
                            <p class="mb-1">📅 <?= htmlspecialchars($b['start_date']) ?> · 💳 <?= htmlspecialchars($b['payment_method']) ?></p>
                            <span class="badge bg-<?= $b['status']==='Завершено'?'success':($b['status']==='Новая'?'warning':'info') ?> mb-3"><?= $b['status'] ?></span>
                            <form method="POST" class="d-flex gap-2">
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                <select name="status" class="form-select form-select-sm">
                                    <option value="Новая" <?= $b['status']==='Новая'?'selected':'' ?>>Новая</option>
                                    <option value="Мероприятие назначено" <?= $b['status']==='Мероприятие назначено'?'selected':'' ?>>Мероприятие назначено</option>
                                    <option value="Завершено" <?= $b['status']==='Завершено'?'selected':'' ?>>Завершено</option>
                                </select>
                                <button class="btn btn-sm btn-primary">✓</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php else: ?>
        <div class="alert alert-warning">Доступ запрещён. <a href="?page=login">Войти</a></div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>