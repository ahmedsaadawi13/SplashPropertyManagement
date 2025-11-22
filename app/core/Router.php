<?php
// FILE: /app/core/Router.php

class Router {
    protected $routes = [];
    protected $namedRoutes = [];

    public function get($path, $handler, $name = null) {
        $this->addRoute('GET', $path, $handler, $name);
    }

    public function post($path, $handler, $name = null) {
        $this->addRoute('POST', $path, $handler, $name);
    }

    public function put($path, $handler, $name = null) {
        $this->addRoute('PUT', $path, $handler, $name);
    }

    public function delete($path, $handler, $name = null) {
        $this->addRoute('DELETE', $path, $handler, $name);
    }

    public function any($path, $handler, $name = null) {
        $this->addRoute('ANY', $path, $handler, $name);
    }

    protected function addRoute($method, $path, $handler, $name = null) {
        $route = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler,
            'pattern' => $this->convertToRegex($path)
        ];

        $this->routes[] = $route;

        if ($name) {
            $this->namedRoutes[$name] = $path;
        }
    }

    protected function convertToRegex($path) {
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    public function dispatch() {
        $requestMethod = Request::method();
        $requestUri = Request::uri();

        foreach ($this->routes as $route) {
            if ($route['method'] !== 'ANY' && $route['method'] !== $requestMethod) {
                continue;
            }

            if (preg_match($route['pattern'], $requestUri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                return $this->executeHandler($route['handler'], $params);
            }
        }

        Response::notFound();
    }

    protected function executeHandler($handler, $params = []) {
        if (is_callable($handler)) {
            return call_user_func_array($handler, $params);
        }

        if (is_string($handler)) {
            list($controller, $method) = explode('@', $handler);

            $controllerPath = dirname(__DIR__) . '/controllers/' . $controller . '.php';

            if (!file_exists($controllerPath)) {
                throw new Exception("Controller $controller not found");
            }

            require_once $controllerPath;

            $controllerInstance = new $controller();

            if (!method_exists($controllerInstance, $method)) {
                throw new Exception("Method $method not found in controller $controller");
            }

            return call_user_func_array([$controllerInstance, $method], array_values($params));
        }
    }

    public function route($name, $params = []) {
        if (!isset($this->namedRoutes[$name])) {
            return '#';
        }

        $path = $this->namedRoutes[$name];

        foreach ($params as $key => $value) {
            $path = str_replace('{' . $key . '}', $value, $path);
        }

        return View::url($path);
    }
}
