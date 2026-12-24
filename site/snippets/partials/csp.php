<?php
// Content-Security-Policy. A meta tag rather than a header, because nginx serves
// Staticache pages without running PHP. frame-ancestors can't be set this way;
// nginx's X-Frame-Options covers framing.

$template = page()->intendedTemplate()->name();

// Reveals the menu's cart link. Runs in the browser because most pages are cached for
// everyone; the cookie is kept by Cart::syncMenuCookie().
$cartScript = "if(/(^|; )cart=/.test(document.cookie))document.documentElement.classList.add('has-cart')";

$script = ["'self'", "'sha256-" . base64_encode( hash( 'sha256', $cartScript, true ) ) . "'"];
$connect = ["'self'"];
$frame = ["'none'"];

if( $template === 'order' ) {
    // must match the inline script in templates/order.php byte for byte
    $script[] = "'sha256-" . base64_encode( hash( 'sha256', "sessionStorage.removeItem('cart');", true ) ) . "'";
}

// the cart and print pages run Alpine, which evaluates attribute expressions
if( in_array( $template, ['cart', 'product'] ) ) {
    $script[] = "'unsafe-eval'";
}

if( $template === 'cart' ) {
    $script[] = 'https://js.stripe.com';
    $connect[] = 'https://api.stripe.com';
    $frame = ['https://js.stripe.com', 'https://hooks.stripe.com'];
}

$policy = implode( '; ', [
    "default-src 'self'",
    'script-src ' . implode( ' ', $script ),
    "style-src 'self'",
    "style-src-attr 'unsafe-inline'",
    "img-src 'self' data:",
    "font-src 'self'",
    'connect-src ' . implode( ' ', $connect ),
    'frame-src ' . implode( ' ', $frame ),
    "object-src 'none'",
    "base-uri 'self'",
    "form-action 'self'",
] );
?>
<meta http-equiv="Content-Security-Policy" content="<?= html( $policy ) ?>">
<script><?= $cartScript ?></script>
