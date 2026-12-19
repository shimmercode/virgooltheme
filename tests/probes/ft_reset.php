<?php
require '/wp/wp-load.php';
delete_option( \VIRGOL\Core\Chrome\FooterLayouts::OPTION );
\VIRGOL\Core\Chrome\FooterLayouts::flush();
echo "  INFO  footer layouts cleared (built-in footer restored)\n";
