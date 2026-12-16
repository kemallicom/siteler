<?php
declare(strict_types=1);
// Uygulama klasörünü bul: public/ uygulamanın içindeyse bir üst klasör,
// public_html gibi ayrı bir web klasörüne kopyalandıysa üst klasörlerdeki licom-app.
$root = dirname(__DIR__);
for ($d = __DIR__; !is_file($root . '/app/bootstrap.php') && dirname($d) !== $d; $d = dirname($d)) {
    $root = dirname($d) . '/licom-app';
}
require $root . '/app/bootstrap.php';
App::run();
