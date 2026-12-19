<?php
$root = '/theme/virgol';
$files = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    if ($f->isFile() && substr($f->getFilename(), -4) === '.php') { $files[] = $f->getPathname(); }
}
sort($files);
$bad = 0; $errors = [];
foreach ($files as $file) {
    $code = file_get_contents($file);
    try {
        token_get_all($code, TOKEN_PARSE);
    } catch (Throwable $e) {
        $bad++;
        $errors[] = str_replace($root . '/', '', $file) . ': ' . $e->getMessage() . ' (line ' . $e->getLine() . ')';
    }
}
echo "PHP files parsed: " . count($files) . "\n";
echo "Parse failures: $bad\n";
foreach ($errors as $e) echo "  FAIL $e\n";
// Also confirm every class file declares the matching namespace + class.
$mismatch = 0; $classes = 0;
foreach ($files as $file) {
    $code = file_get_contents($file);
    if (preg_match('/namespace\s+([^;]+);/', $code, $ns) && preg_match('/^(?:final\s+|abstract\s+)?class\s+(\w+)/m', $code, $cl)) {
        $classes++;
        $expected = trim($ns[1]) . '\\' . $cl[1];
        if (strpos($code, 'namespace ' . trim($ns[1])) === false) { $mismatch++; echo "  NS MISMATCH $file\n"; }
        $rel = str_replace($root . '/inc/', '', $file);
        $expectedPath = str_replace('\\', '/', substr($expected, strlen('Virgol\\'))) . '.php';
        if (strpos($file, '/inc/') !== false && $expectedPath !== $rel) {
            $mismatch++; echo "  PATH MISMATCH $file => expected …/$expectedPath\n";
        }
    }
}
echo "Namespaced classes checked: $classes, mismatches: $mismatch\n";
echo ($bad === 0 && $mismatch === 0) ? "LINT OK\n" : "LINT FAILED\n";
