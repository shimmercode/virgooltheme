<?php
require '/wp/wp-load.php';
use VIRGOL\Core\Chrome\FooterLayouts;
use VIRGOL\Core\Chrome\HeaderLayouts;

$s = virgol()->settings();
$s->set( 'footer.description', 'فروشگاه آزمایشی ویروگل برای آزمون فوتر.' );
$s->set( 'footer.address', 'تهران، خیابان آزمون، پلاک ۱' );
$s->set( 'footer.phone', '021-91002030' );
$s->set( 'footer.email', 'shop@example.test' );
$s->set( 'footer.instagram', 'https://instagram.com/virgol-demo' );
$s->set( 'footer.newsletter_note', 'هفته‌ای یک ایمیل، بدون تبلیغات اضافه.' );
$s->set( 'footer.copyright', '© {year} VIRGOL demo store' );

// No header layouts, so the built-in header stays active for this step.
delete_option( HeaderLayouts::OPTION );
HeaderLayouts::flush();

delete_option( FooterLayouts::OPTION );
FooterLayouts::flush();
FooterLayouts::ensure_default();

$id = FooterLayouts::save( 'store', array(
    'name'       => 'Store footer',
    'columns'    => array(
        array( 'type' => 'about', 'title' => '', 'text' => '', 'menu' => '' ),
        array( 'type' => 'links', 'title' => 'دسترسی سریع', 'text' => '', 'menu' => '' ),
        array( 'type' => 'contact', 'title' => 'تماس', 'text' => '', 'menu' => '' ),
        array( 'type' => 'social', 'title' => 'شبکه‌ها', 'text' => '', 'menu' => '' ),
        array( 'type' => 'newsletter', 'title' => 'خبرنامه', 'text' => '', 'menu' => '' ),
    ),
    'services'   => true,
    'payments'   => true,
    'copyright'  => true,
    'fallback'   => true,
    'conditions' => array( 'all' ),
    'priority'   => 20,
    'style'      => array( 'bg' => '#102030', 'text' => '#ffffff', 'padding' => 60, 'border_color' => 'nope' ),
) );
echo "  INFO  footer layouts: " . implode(', ', array_keys(FooterLayouts::all())) . " (saved: " . ( is_string($id) ? $id : 'ERROR' ) . ")\n";
