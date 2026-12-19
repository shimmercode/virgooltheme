<?php
// Switches the active theme via SQLite directly, so a broken theme cannot block the switch.
$theme = trim((string) file_get_contents('/h/target_theme.txt'));
$pdo = new PDO('sqlite:/wp/wp-content/database/virgol.sqlite');
$stmt = $pdo->prepare("UPDATE wp_options SET option_value = ? WHERE option_name IN ('stylesheet','template')");
$stmt->execute(array($theme));
$stmt = $pdo->prepare("UPDATE wp_options SET option_value = ? WHERE option_name = 'current_theme'");
$stmt->execute(array($theme));
foreach ($pdo->query("SELECT option_name, option_value FROM wp_options WHERE option_name IN ('stylesheet','template','current_theme')") as $row) {
    echo $row['option_name'] . ' = ' . $row['option_value'] . "\n";
}
