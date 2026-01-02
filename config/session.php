<?php
class Session {
    public function __construct() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function start() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function set($key, $value) {
        $_SESSION[$key] = $value;
    }

    public function get($key) {
        return isset($_SESSION[$key]) ? $_SESSION[$key] : null;
    }

    public function destroy() {
        session_destroy();
    }

    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['username']);
    }

    public function isAdmin() {
        return $this->isLoggedIn() && $_SESSION['role'] === 'admin';
    }

    public function isOperator() {
        return $this->isLoggedIn() && $_SESSION['role'] === 'operator';
    }

    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            require_once __DIR__ . '/app.php';
            $base = AppConfig::baseUrl();
            header('Location: ' . $base . '/index.php');
            exit();
        }
    }

    public function requireAdmin() {
        $this->requireLogin();
        if (!$this->isAdmin()) {
            require_once __DIR__ . '/app.php';
            $base = AppConfig::baseUrl();
            header('Location: ' . $base . '/dashboard.php');
            exit();
        }
    }
}
