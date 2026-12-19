<?php
require '/wp/wp-load.php';
$s = virgol()->settings();
$s->set( 'header.announcement_text', 'PROBE-HEADER-TEXT' );
$s->set( 'header.show_search', false );
$s->set( 'header.sticky', true );
$s->set( 'header.show_announcement', true );
echo "  INFO  announcement text set, search hidden, sticky on\n";
