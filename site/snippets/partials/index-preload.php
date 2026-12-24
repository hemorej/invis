<?php
/**
 * Preloads the cover photo of an index page.
 *
 * @var \Kirby\Cms\File|null $image Renders nothing when null
 */
if( !$image )
	return;
?>
<link rel="preload" as="image" fetchpriority="high" href="<?= html( getPreview( $image ) ) ?>">
