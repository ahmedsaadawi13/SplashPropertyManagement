<?php
// FILE: /app/core/Response.php

class Response {
    public static function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    public static function redirect($url, $statusCode = 302) {
        $baseUrl = rtrim($_ENV['BASE_URL'] ?? '', '/');
        $fullUrl = $baseUrl . '/' . ltrim($url, '/');

        http_response_code($statusCode);
        header("Location: $fullUrl");
        exit;
    }

    public static function back() {
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        header("Location: $referer");
        exit;
    }

    public static function notFound() {
        http_response_code(404);
        $view = new View();
        $view->render('errors.404', [], 'error');
        exit;
    }

    public static function forbidden() {
        http_response_code(403);
        $view = new View();
        $view->render('errors.403', [], 'error');
        exit;
    }

    public static function serverError($message = 'Internal Server Error') {
        http_response_code(500);
        $view = new View();
        $view->render('errors.500', ['message' => $message], 'error');
        exit;
    }

    public static function download($filePath, $fileName = null) {
        if (!file_exists($filePath)) {
            self::notFound();
        }

        $fileName = $fileName ?? basename($filePath);

        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: must-revalidate');
        header('Pragma: public');

        readfile($filePath);
        exit;
    }

    public static function file($filePath, $mimeType = null) {
        if (!file_exists($filePath)) {
            self::notFound();
        }

        if (!$mimeType) {
            $mimeType = mime_content_type($filePath);
        }

        header('Content-Type: ' . $mimeType);
        header('Content-Length: ' . filesize($filePath));

        readfile($filePath);
        exit;
    }

    public static function setHeader($key, $value) {
        header("$key: $value");
    }

    public static function setStatusCode($code) {
        http_response_code($code);
    }
}
