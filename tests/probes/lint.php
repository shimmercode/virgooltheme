<?php
$dir = '/wp/wp-content/themes/virgol';
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
$n = 0; $bad = array();
foreach ($it as $f) {
    if ($f->isDir() || 'php' !== strtolower($f->getExtension())) { continue; }
    $n++;
    $code = file_get_contents($f->getPathname());
    try { token_get_all($code, TOKEN_PARSE); }
    catch (\ParseError $e) {
        $bad[] = str_replace($dir, '', $f->getPathname()) . ': ' . $e->getMessage() . ' (line ' . $e->getLine() . ')';
    }
}
echo "php files parsed: $n\n";
echo "parse errors: " . count($bad) . "\n";
foreach ($bad as $b) { echo "  $b\n"; }
