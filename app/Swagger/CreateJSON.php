<?php

require './vendor/autoload.php';

$app = require './bootstrap/app.php';

$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Route;

$openapi = ["openapi" => "3.0.0"];

$openapi["info"] = [
    "title" => "Laravel API",
    "version" => "1.0.0",
    "description" => "API Documentation"
];

$routes = Route::getRoutes();
$paths;

foreach ($routes as $route) {
    if (str_contains($route->uri, 'api/')) {
        $methods = [];
        foreach ($route->methods() as $method) {
            if (strtolower($method) == 'head') continue;
            
            $methods[strtolower($method)] = [
                "responses" => [
                    "200" => ["description" => "OK"]
                ]
            ];
        }
        
        $paths['/'.$route->uri] = $methods;
    }
}

$openapi["paths"] = $paths;

$openapi = json_encode($openapi, JSON_PRETTY_PRINT);

file_put_contents('./public/openapi.json', str_replace('\\', '', $openapi));
