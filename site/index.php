<?php
define('SITE', __DIR__);
// Auf dem Server liegt der Kern als core/ und modules/ neben dieser Datei, lokal im Repository daneben.
require is_file(__DIR__.'/core/app.php') ? __DIR__.'/core/app.php' : dirname(__DIR__).'/achter-cms/core/app.php';
