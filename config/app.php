<?php
class AppConfig {
    public static function baseUrl() {
        $segments = explode('/', trim($_SERVER['SCRIPT_NAME'], '/'));
        $first = $segments[0] ?? '';
        return $first ? ('/' . $first) : '';
    }
}
