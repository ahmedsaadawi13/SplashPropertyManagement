<?php
// FILE: /app/core/Response.php

class Response
{
    public static function json($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data);
        exit;
    }

    public static function apiError($message, $code)
    {
        self::json(array('status' => 'error', 'message' => $message, 'code' => $code), $code);
    }

    // Only internal paths are accepted, so user-controlled values can never cause an open redirect.
    public static function redirect($path, $statusCode = 302)
    {
        $path = '/' . ltrim((string) $path, '/');
        if (strpos($path, '//') === 0) {
            $path = '/';
        }
        header('Location: ' . View::url($path), true, $statusCode);
        exit;
    }

    public static function notFound()
    {
        self::errorPage(404, 'Page not found', 'The page you are looking for does not exist.');
    }

    public static function forbidden($message = 'You do not have permission to access this page.')
    {
        self::errorPage(403, 'Access denied', $message);
    }

    public static function errorPage($code, $title, $message)
    {
        http_response_code($code);
        if (Request::wantsJson()) {
            self::apiError($message, $code);
        }
        $view = new View();
        $view->render('errors/error', array('code' => $code, 'title' => $title, 'message' => $message), 'error');
        exit;
    }

    // Streams a stored file. $inline only for safe image types; everything else downloads.
    public static function sendFile($fullPath, $downloadName, $mimeType)
    {
        if (!is_file($fullPath)) {
            self::notFound();
        }
        $inline = in_array($mimeType, array('image/jpeg', 'image/png', 'image/gif', 'image/webp'), true);
        $safeName = preg_replace('/[^A-Za-z0-9._ -]/', '_', $downloadName);
        header('Content-Type: ' . ($inline ? $mimeType : 'application/octet-stream'));
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $safeName . '"');
        header('Content-Length: ' . filesize($fullPath));
        header('Cache-Control: private, no-store');
        readfile($fullPath);
        exit;
    }

    public static function csv($filename, $headers, $rows)
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"');
        $out = fopen('php://output', 'w');
        self::csvLine($out, $headers);
        foreach ($rows as $row) {
            // Prefix values that spreadsheet apps would treat as formulas (CSV injection).
            $clean = array();
            foreach ($row as $value) {
                $value = (string) $value;
                if ($value !== '' && strpos('=+-@', $value[0]) !== false && !is_numeric($value)) {
                    $value = "'" . $value;
                }
                $clean[] = $value;
            }
            self::csvLine($out, $clean);
        }
        fclose($out);
        exit;
    }

    // PHP 8.4 deprecates the implicit escape character; an empty escape is only accepted from 7.4.
    private static function csvLine($handle, $fields)
    {
        if (PHP_VERSION_ID >= 70400) {
            fputcsv($handle, $fields, ',', '"', '');
        } else {
            fputcsv($handle, $fields);
        }
    }
}
