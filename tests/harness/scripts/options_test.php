<?php
require '/wp/wp-load.php';
use Virgol\Options\Options;
use Virgol\Options\Schema;

$options = \Virgol\Core\Bootstrap::instance()->container()->get('options');
$fails = array();
function check($label, $got, $want, &$fails) {
    $ok = ($got === $want);
    printf("%-46s %s (got %s, want %s)\n", $label, $ok ? 'PASS' : 'FAIL', var_export($got, true), var_export($want, true));
    if (!$ok) { $fails[] = $label; }
}

// 1. Sanitisation is enforced on every field type.
$clean = $options->sanitize(array(
    'color_primary'   => 'not-a-colour',
    'color_accent'    => '#ABCDEF',
    'base_size'       => 999,
    'radius_base'     => -5,
    'header_layout'   => 'evil-layout',
    'type_scale'      => 1.33,
    'header_sticky'   => '',            // unchecked checkbox
    'custom_css'      => '<script>alert(1)</script>.x{color:red}',
    'unknown_key'     => 'dropped',
));
check('invalid colour falls back to default', $clean['color_primary'], Schema::defaults()['color_primary'], $fails);
check('valid uppercase hex accepted', $clean['color_accent'], '#ABCDEF', $fails);
check('number clamped to schema max', $clean['base_size'], 22.0, $fails);
check('number clamped to schema min', $clean['radius_base'], 0.0, $fails);
check('invalid select falls back to default', $clean['header_layout'], 'default', $fails);
check('valid float preserved', $clean['type_scale'], 1.33, $fails);
check('unchecked checkbox stored as false', $clean['header_sticky'], false, $fails);
check('script tag stripped from CSS', strpos($clean['custom_css'], '<script') === false, true, $fails);
check('unknown key dropped', array_key_exists('unknown_key', $clean), false, $fails);

// 2. Persisting changes actually changes stored settings.
$options->update(array('color_primary' => '#123456', 'header_layout' => 'centered', 'font_preset' => 'system'));
$reloaded = get_option(Options::KEY);
check('stored primary colour', $reloaded['color_primary'], '#123456', $fails);
check('stored header layout', $reloaded['header_layout'], 'centered', $fails);

// 3. Tokens reflect the stored settings.
$tokens = $options->flush() ?? null;
$css = \Virgol\Core\Bootstrap::instance()->container()->get('tokens')->css();
check('tokens carry new colour', strpos($css, '--virgol-color-primary: #123456;') !== false, true, $fails);
check('tokens carry system stack', strpos($css, '--virgol-font-sans: system-ui') !== false, true, $fails);

echo empty($fails) ? "OPTIONS TESTS OK\n" : ('OPTIONS TESTS FAILED: ' . implode(', ', $fails) . "\n");
