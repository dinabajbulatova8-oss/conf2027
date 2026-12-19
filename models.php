<?php
require_once 'config.php';

// ООП: Класс User
class User {
    const PATTERNS = [
        'login'    => '/^[a-zA-Z0-9]{6,}$/',
        'password' => '/^.{8,}$/',
        'fio'      => '/^[а-яА-ЯёЁ\s]+$/u',
        'phone'    => '/^8\(\d{3}\)\d{3}-\d{2}-\d{2}$/',
        'email'    => '/^[a-zA-Z0-9_.+-]+@[a-zA-Z0-9-]+\.[a-zA-Z0-9-.]+$/',
    ];
    const MESSAGES = [
        'login'    => 'Латиница и цифры, минимум 6 символов',
        'password' => 'Минимум 8 символов',
        'fio'      => 'Только кириллица и пробелы',
        'phone'    => 'Формат: 8(XXX)XXX-XX-XX',
        'email'    => 'Некорректный email',
    ];

    public static function validate($data) {
        $errors = [];
        foreach (self::PATTERNS as $field => $pattern) {
            if (!preg_match($pattern, $data[$field] ?? '')) {
                $errors[$field] = self::MESSAGES[$field];
            }
        }
        return $errors;
    }

    public static function register($data) {
        $db = getDB();
        $hash = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users (login,password,fio,phone,email,role) VALUES (?,?,?,?,?,?)");
        return $stmt->execute([$data['login'], $hash, $data['fio'], $data['phone'], $data['email'], 'user']);
    }

    public static function login($login, $password) {
        if ($login === 'Conf2027' && $password === 'Demo77') {
            return ['id'=>0, 'login'=>'Conf2027', 'fio'=>'Администратор', 'role'=>'admin'];
        }
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE login=?");
        $stmt->execute([$login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return null;
    }
}

// ООП: Класс Booking
class Booking {
    public static function create($data, $userId) {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO bookings (user_id,room_id,start_date,payment_method,status) VALUES (?,?,?,?,?)");
        return $stmt->execute([$userId, $data['room_id'], $data['start_date'], $data['payment_method'], 'Новая']);
    }

    public static function getByUser($userId) {
        $db = getDB();
        return $db->query("SELECT b.*, r.name as room_name FROM bookings b JOIN rooms r ON b.room_id=r.id WHERE b.user_id=$userId ORDER BY b.id DESC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function updateStatus($id, $status) {
        $db = getDB();
        $stmt = $db->prepare("UPDATE bookings SET status=? WHERE id=?");
        return $stmt->execute([$status, $id]);
    }

    public static function getAll($status = null) {
        $db = getDB();
        $sql = "SELECT b.*, r.name as room_name, u.fio as user_fio, u.phone as user_phone FROM bookings b JOIN rooms r ON b.room_id=r.id JOIN users u ON b.user_id=u.id";
        if ($status && $status !== 'all') $sql .= " WHERE b.status='$status'";
        return $db->query($sql . " ORDER BY b.id DESC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getById($id) {
        $db = getDB();
        $stmt = $db->prepare("SELECT b.*, r.name as room_name FROM bookings b JOIN rooms r ON b.room_id=r.id WHERE b.id=?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// ООП: Класс Review
class Review {
    public static function create($data, $userId, $bookingId) {
        $db = getDB();
        $b = $db->query("SELECT status,user_id FROM bookings WHERE id=$bookingId")->fetch();
        if (!$b || $b['status'] !== 'Завершено') return false;
        if ($b['user_id'] != $userId) return false;
        $stmt = $db->prepare("INSERT INTO reviews (booking_id,user_id,text,rating) VALUES (?,?,?,?)");
        return $stmt->execute([$bookingId, $userId, $data['text'], $data['rating']]);
    }

    public static function getByBooking($bookingId) {
        $db = getDB();
        return $db->query("SELECT * FROM reviews WHERE booking_id=$bookingId")->fetch(PDO::FETCH_ASSOC);
    }
}