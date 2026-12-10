<?php

declare(strict_types=1);

use Slim\App;
require dirname(__DIR__) . '/vendor/autoload.php';
/** @var callable $createApp */
$createApp = require dirname(__DIR__) . '/config/app.php';
/** @var App $app */

$app = $createApp();

$app->run();