<?php
header('Content-Type: application/xml; charset=utf-8');
$base = 'https://' . App::$site['domain'];
$urls = array_keys(App::$site['routes']);
foreach (array_keys(Products::counts()) as $c) $urls[] = "/urunler/$c";
foreach (Products::all() as $p) $urls[] = '/urun/' . $p['slug'];
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n", '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach ($urls as $u) echo '<url><loc>', htmlspecialchars($base . ($u === '/' ? '/' : $u)), "</loc></url>\n";
echo '</urlset>';
