<?php
// FILE: /app/core/View.php

class View {
    protected $layout = 'default';
    protected $data = [];

    public function render($view, $data = [], $layout = null) {
        $this->data = $data;

        if ($layout !== null) {
            $this->layout = $layout;
        }

        extract($this->data);

        $viewPath = dirname(__DIR__) . '/views/' . str_replace('.', '/', $view) . '.php';

        if (!file_exists($viewPath)) {
            throw new Exception("View $view not found at $viewPath");
        }

        if ($this->layout) {
            $layoutPath = dirname(__DIR__) . '/views/layouts/' . $this->layout . '.php';
            if (file_exists($layoutPath)) {
                $content = $this->getViewContent($viewPath, $this->data);
                require $layoutPath;
                return;
            }
        }

        require $viewPath;
    }

    protected function getViewContent($viewPath, $data) {
        extract($data);
        ob_start();
        require $viewPath;
        return ob_get_clean();
    }

    public function partial($partial, $data = []) {
        $partialPath = dirname(__DIR__) . '/views/partials/' . $partial . '.php';

        if (file_exists($partialPath)) {
            extract($data);
            require $partialPath;
        }
    }

    public static function escape($value) {
        if (is_null($value)) {
            return '';
        }
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    public static function asset($path) {
        $baseUrl = rtrim($_ENV['BASE_URL'] ?? '', '/');
        return $baseUrl . '/' . ltrim($path, '/');
    }

    public static function url($path = '') {
        $baseUrl = rtrim($_ENV['BASE_URL'] ?? '', '/');
        return $baseUrl . '/' . ltrim($path, '/');
    }
}
