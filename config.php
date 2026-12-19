<?php
session_start();

function getDB() {
    static $db = null;
    if ($db === null) {
        $db = new PDO('sqlite:' . __DIR__ . '/database.sqlite');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec("PRAGMA foreign_keys = ON");
    }
    return $db;
}

function initDB() {
    $db = getDB();
    $db->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            login TEXT UNIQUE,
            password TEXT,
            fio TEXT,
            phone TEXT,
            email TEXT,
            role TEXT DEFAULT 'user'
        );
        CREATE TABLE IF NOT EXISTS rooms (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT,
            type TEXT
        );
        CREATE TABLE IF NOT EXISTS bookings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER,
            room_id INTEGER,
            start_date TEXT,
            payment_method TEXT,
            status TEXT DEFAULT 'Новая',
            FOREIGN KEY(user_id) REFERENCES users(id),
            FOREIGN KEY(room_id) REFERENCES rooms(id)
        );
        CREATE TABLE IF NOT EXISTS reviews (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            booking_id INTEGER UNIQUE,
            user_id INTEGER,
            text TEXT,
            rating INTEGER,
            FOREIGN KEY(booking_id) REFERENCES bookings(id)
        );
    ");
    
    $count = $db->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
    if ($count == 0) {
        $db->exec("INSERT INTO rooms (name, type) VALUES 
            ('Аудитория №101 (50 мест)', 'Аудитория'),
            ('Аудитория №205 (30 мест)', 'Аудитория'),
            ('Коворкинг Точка роста', 'Коворкинг'),
            ('Кинозал Премьер (120 мест)', 'Кинозал')");
    }
}
initDB();