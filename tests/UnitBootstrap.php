<?php

declare(strict_types=1);

/*
 * This file is part of wsc_swplugin_cookieorestbida.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

$autoload = getenv('WSC_AUTOLOAD') ?: '/var/www/html/vendor/autoload.php';
$loader = require $autoload;

$loader->addPsr4('WSC\\WSCPluginSWCookieOrestBida\\', dirname(__DIR__) . '/src/');
$loader->addPsr4('WSC\\WSCPluginSWCookieOrestBida\\Tests\\', __DIR__);
