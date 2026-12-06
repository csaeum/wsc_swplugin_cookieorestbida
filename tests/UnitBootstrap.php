<?php

declare(strict_types=1);

// Unit-Tests brauchen nur den Autoloader eines Shopware-Projekts (kein Kernel, keine Datenbank).
$autoload = getenv('WSC_AUTOLOAD') ?: '/var/www/html/vendor/autoload.php';
$loader = require $autoload;

$loader->addPsr4('WSC\\WSCPluginSWCookieOrestBida\\', dirname(__DIR__) . '/src/');
$loader->addPsr4('WSC\\WSCPluginSWCookieOrestBida\\Tests\\', __DIR__);
