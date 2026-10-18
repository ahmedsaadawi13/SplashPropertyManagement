<?php
// FILE: /app/core/Router.php

class Router
{
    protected $routes = array();

    public function get($path, $handler)
    {
        $this->add('GET', $path, $handler);
    }

    public function post($path, $handler)
    {
        $this->add('POST', $path, $handler);
    }

    protected function add($method, $path, $handler)
    {
        // Route params are numeric ids unless declared as {name:slug}.
        $pattern = preg_replace_callback('/\{([a-z_]+)(?::slug)?\}/', function ($m) {
            return strpos($m[0], ':slug') !== false ? '(?P<' . $m[1] . '>[a-z0-9_-]+)' : '(?P<' . $m[1] . '>[0-9]+)';
        }, $path);
        $this->routes[] = array('method' => $method, 'pattern' => '#^' . $pattern . '$#', 'handler' => $handler);
    }

    public function dispatch($method, $uri)
    {
        $pathMatched = false;
        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $uri, $matches)) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $method) {
                continue;
            }
            $params = array();
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[] = $value;
                }
            }
            return $this->execute($route['handler'], $params);
        }

        if ($pathMatched) {
            Response::errorPage(405, 'Method not allowed', 'This action is not available with ' . $method . '.');
        }
        Response::notFound();
    }

    protected function execute($handler, $params)
    {
        if (is_callable($handler)) {
            return call_user_func_array($handler, $params);
        }
        list($class, $method) = explode('@', $handler);
        $controller = new $class();
        return call_user_func_array(array($controller, $method), $params);
    }
}
