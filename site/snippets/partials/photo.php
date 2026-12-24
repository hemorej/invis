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
?>
<div class="img-loader" style="aspect-ratio:<?= $file->width() ?>/<?= $file->height() ?>">
	<img alt="<?= html( $alt ) ?>" <?= !empty( $eager ) ? 'fetchpriority="high"' : 'loading="lazy"' ?> sizes="<?= $sizes ?>" srcset="<?= html( $file->srcset( $file->isPortrait() ? 'vertical' : 'default' ) ) ?>">
</div>
