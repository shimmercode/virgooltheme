<?php
// Minimal gettext .mo writer (no external tools available in the sandbox).
function mo_build(array $entries): string {
    ksort($entries, SORT_STRING);
    $keys = array_keys($entries);
    $count = count($keys);
    $origTableOffset = 28;
    $transTableOffset = $origTableOffset + $count * 8;
    $dataOffset = $transTableOffset + $count * 8;
    $origTable = '';
    $transTable = '';
    $data = '';
    foreach ($keys as $key) {
        $origTable .= pack('VV', strlen($key), $dataOffset + strlen($data));
        $data .= $key . "\0";
    }
    foreach ($keys as $key) {
        $value = $entries[$key];
        $transTable .= pack('VV', strlen($value), $dataOffset + strlen($data));
        $data .= $value . "\0";
    }
    return pack('V7', 0x950412de, 0, $count, $origTableOffset, $transTableOffset, 0, 0) . $origTable . $transTable . $data;
}

$entries = array(
    '' => "Project-Id-Version: VIRGOL Test\nLanguage: fa_IR\nMIME-Version: 1.0\nContent-Type: text/plain; charset=UTF-8\nPlural-Forms: nplurals=2; plural=(n > 1);\n",
    'text direction' . "\x04" . 'ltr' => 'rtl',
    'Search' => 'جستجو',
);

if ( ! is_dir('/wp/wp-content/languages') ) { mkdir('/wp/wp-content/languages', 0755, true); }
$bytes = mo_build($entries);
file_put_contents('/wp/wp-content/languages/fa_IR.mo', $bytes);

require '/wp/wp-load.php';
update_option('WPLANG', 'fa_IR');
echo "mo bytes: " . strlen($bytes) . "\n";
echo "WPLANG stored: " . var_export(get_option('WPLANG'), true) . "\n";
echo "determine_locale: " . determine_locale() . "\n";
echo "is_rtl: " . var_export(is_rtl(), true) . "\n";
echo "translated 'Search': " . __('Search', 'default') . "\n";
