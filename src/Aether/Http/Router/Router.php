<?php

/*
 *
 *      █████╗ ███████╗████████╗██╗  ██╗███████╗██████╗         ██████╗ ██╗  ██╗██████╗
 *     ██╔══██╗██╔════╝╚══██╔══╝██║  ██║██╔════╝██╔══██╗        ██╔══██╗██║  ██║██╔══██╗
 *     ███████║█████╗     ██║   ███████║█████╗  ██████╔╝ █████╗ ██████╔╝███████║██████╔╝
 *     ██╔══██║██╔══╝     ██║   ██╔══██║██╔══╝  ██╔══██╗ ╚════╝ ██╔═══╝ ██╔══██║██╔═══╝
 *     ██║  ██║███████╗   ██║   ██║  ██║███████╗██║  ██║        ██║     ██║  ██║██║
 *     ╚═╝  ╚═╝╚══════╝   ╚═╝   ╚═╝  ╚═╝╚══════╝╚═╝  ╚═╝        ╚═╝     ╚═╝  ╚═╝╚═╝
 *
 *                  The divine secure, lightweight PHP framework
 *                   < 1 Mo • Zero dependencies • Pure PHP 8.3+
 *
 *  Built from scratch. No bloat. OOP Embedded.
 *
 *  @author: dawnl3ss (Alex') ©2026 — All rights reserved
 *  Source available • Commercial license required for redistribution
 *  → https://aetherphp.net
 *  → https://github.com/Aether-PHP/Aether-PHP
 *
*/
declare(strict_types=1);

namespace Aether\Http\Router;

use Aether\Exception\RouterControllerException;
use Aether\Http\Router\Route\Route;
use Aether\Middleware\Pipeline;


final class Router {

    /** @var array[] $_routes */
    public $_routes = array(
        "GET" => [],
        "POST" => [],
        "DELETE" => [],
        "PUT" => [],
        "PATCH" => [],
        "OPTIONS" => [],
        "QUERY" => []
    );


    /**
     * @param string $method
     * @param string $route
     * @param $callable
     * @param array $middlewares
     *
     * @return Router
     */
    public function _addRoute(string $method, string $route, $callable, array $middlewares) : Router {
        array_push($this->_routes[$method], new Route($method, $route, $callable, $middlewares));
        return $this;
    }


    /**
     * @return bool
     * @throws RouterControllerException
     */
    public function _run() : bool {
        $req_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? $_SERVER['REQUEST_URI'];
        $req_method = strtoupper($_SERVER['REQUEST_METHOD']);

        # - HEAD is a GET without body (RFC 9110) : the web server drops the body by itself
        $lookup = $req_method === "HEAD" ? "GET" : $req_method;

        foreach ($this->_routes[$lookup] ?? [] as $route){
            $params = $this->_match($route, $req_uri);

            if (!is_null($params)){
                $this->_execute($route, $params);
                return true;
            }
        }

        # - The route may exist with other methods : 405, else 404
        $allowed = $this->_getAllowedMethods($req_uri);

        if ($allowed !== []){
            http_response_code(405);
            header("Allow: " . implode(", ", $allowed));
            return false;
        }

        http_response_code(404);
        return false;
    }


    /**
     * @param Route $route
     * @param string $_uri
     *
     * @return array|null URI params, null if the route does not match
     */
    private function _match(Route $route, string $_uri) : ?array {
        $uri = trim($_uri, '/');
        $path = trim($route->_getRoute(), '/');

        # - Case 1 : URI == route - ex: uri:(/test) route:(/test)
        if ($uri === $path)
            return [];

        # - Case 2 : URI contains params
        $path_to_match = "#^" . preg_replace('#{([\w])+}#', '([^/]+)', $path) . "$#";

        return preg_match_all($path_to_match, $uri, $params) ? $params : null;
    }


    /**
     * @param string $_uri
     *
     * @return string[] methods accepted by this URI
     */
    private function _getAllowedMethods(string $_uri) : array {
        $allowed = [];

        foreach ($this->_routes as $method => $routes){
            foreach ($routes as $route){
                if (is_null($this->_match($route, $_uri)))
                    continue;

                $allowed[] = $method;
                if ($method === "GET") $allowed[] = "HEAD";
                break;
            }
        }

        return $allowed;
    }


    /**
     * @param Route $route
     * @param array|null $_params
     *
     * @return mixed
     * @throws RouterControllerException
     */
    private function _execute(Route $route, ?array $_params = []){
        $matches = [];
        $callable = $route->_getCallable();

        # - Middlewares wrapper
        Pipeline::_run($route->_getMiddlewares(), function () use ($_params, $matches, $callable){

            foreach($_params as $key => $value){
                if ($key != 0)
                    array_push($matches, $value[0]);
            }

            if (is_callable($callable))
                return call_user_func_array($callable, $matches);

            if (is_string($callable))
                $callable = explode('@', $callable);

            if (!class_exists($callable[0]))
                throw new RouterControllerException("Class {$callable[0]} not found");

            $class = new $callable[0];

            if (!method_exists($class, $callable[1]))
                throw new RouterControllerException("Method {$callable[1]} not found in class {$callable[0]}");


            return call_user_func_array([$class, $callable[1]], $matches);
        });
    }
}