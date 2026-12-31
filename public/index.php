<?php

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Confidence\Application as ConfidenceApplication;

require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(ConfidenceApplication::class);

$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

$response->send();

$kernel->terminate($request, $response);
