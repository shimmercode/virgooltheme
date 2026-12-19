<?php
require '/wp/wp-load.php';
virgol()->settings()->set( 'header.show_announcement', false );
echo "  INFO  announcement bar disabled\n";
