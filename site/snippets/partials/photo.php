<?php
/**
 * A responsive photograph inside its loading frame. Off-screen photos use the
 * browser's own lazy loading; the first one on a page should be `eager`.
 *
 * @var \Kirby\Cms\File $file
 * @var string $alt
 * @var string $sizes Never smaller than the displayed width: without a CSS width, the browser lays the image out at this size
 * @var bool|null $eager
 */

// Label each candidate with the thumbnail's real width. Small originals are never upscaled,
// so the configured "1350w" can overstate them and the browser then draws the photo too small.
// Candidates that end up the same width collapse into one.
$srcset = [];
foreach( option( 'thumbs.srcsets.' . ($file->isPortrait() ? 'vertical' : 'default'), [] ) as $value ){
	$options = is_array( $value ) ? $value : ['width' => $value];
	$dimensions = clone $file->dimensions(); // thumb() resizes the object it is called on
	$srcset[$dimensions->thumb( $options )->width() . 'w'] = $options;
}
?>
<div class="img-loader" style="aspect-ratio:<?= $file->width() ?>/<?= $file->height() ?>">
	<img alt="<?= html( $alt ) ?>" <?= !empty( $eager ) ? 'fetchpriority="high"' : 'loading="lazy"' ?> sizes="<?= $sizes ?>" srcset="<?= html( $file->srcset( $srcset ) ) ?>">
</div>
