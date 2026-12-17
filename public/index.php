<?php

declare(strict_types=1);

use App\App;
use App\Config;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
Config::load($root);

(new App($root))->handle();
