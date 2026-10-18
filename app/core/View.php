<?php
// FILE: /app/core/View.php

class View
{
    private static $old = null;

    public function render($view, $data = array(), $layout = 'default')
    {
        $viewFile = $this->resolve($view);
        $content = $this->capture($viewFile, $data);
        if (!$layout) {
            echo $content;
            return;
        }
        $layoutFile = APP_PATH . '/views/layouts/' . $layout . '.php';
        $this->capture($layoutFile, array_merge($data, array('content' => $content)), true);
    }

    public static function partial($name, $data = array())
    {
        $view = new self();
        echo $view->capture($view->resolve('partials/' . $name), $data);
    }

    protected function resolve($view)
    {
        $view = str_replace('.', '/', $view);
        if (!preg_match('#^[a-z0-9_/]+$#', $view)) {
            throw new InvalidArgumentException('Invalid view name');
        }
        $file = APP_PATH . '/views/' . $view . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("View $view not found");
        }
        return $file;
    }

    protected function capture($__file, $__data, $__echo = false)
    {
        extract($__data, EXTR_SKIP);
        if ($__echo) {
            require $__file;
            return '';
        }
        ob_start();
        require $__file;
        return ob_get_clean();
    }

    public static function escape($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    public static function url($path = '')
    {
        return rtrim(env('BASE_URL', ''), '/') . '/' . ltrim($path, '/');
    }

    public static function asset($path)
    {
        return self::url($path);
    }

    public static function money($amount, $currency = null)
    {
        return MoneyHelper::format($amount, $currency ?: Auth::currency());
    }

    public static function date($date)
    {
        return DateTimeHelper::formatDate($date);
    }

    public static function datetime($datetime)
    {
        return DateTimeHelper::toLocal($datetime);
    }

    public static function label($value)
    {
        return ucwords(str_replace('_', ' ', (string) $value));
    }

    public static function badge($status)
    {
        return '<span class="badge badge-' . self::escape(preg_replace('/[^a-z_]/', '', (string) $status)) . '">' . self::escape(self::label($status)) . '</span>';
    }

    public static function options($options, $selected = null, $placeholder = null)
    {
        $html = $placeholder !== null ? '<option value="">' . self::escape($placeholder) . '</option>' : '';
        foreach ($options as $value => $label) {
            $isSel = $selected !== null && (string) $selected === (string) $value ? ' selected' : '';
            $html .= '<option value="' . self::escape($value) . '"' . $isSel . '>' . self::escape($label) . '</option>';
        }
        return $html;
    }

    // Previously submitted value after a failed validation, otherwise $default.
    public static function old($key, $default = '')
    {
        if (self::$old === null) {
            $flashed = Session::flash('old_input');
            self::$old = is_array($flashed) ? $flashed : array();
        }
        return array_key_exists($key, self::$old) ? self::$old[$key] : $default;
    }
}
