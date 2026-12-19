<?php
require '/wp/wp-load.php';
delete_option( \VIRGOL\Core\Chrome\HeaderLayouts::OPTION );
\VIRGOL\Core\Chrome\HeaderLayouts::flush();
echo "  INFO  header layouts cleared (built-in header restored)\n";
