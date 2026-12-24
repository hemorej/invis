<?php
/**
 * Cover photo of an index page; hovering an index-link swaps it (app.js).
 *
 * @var \Kirby\Cms\File|null $image Renders nothing when null
 * @var string $alt
 */
if( !$image )
	return;
?>
<div class="img-loader">
	<img alt="<?= html( $alt ) ?>" id="cover" class="db w-100 cover-photo" width="<?= $image->width() ?>" height="<?= $image->height() ?>" fetchpriority="high" src="<?= html( getPreview( $image ) ) ?>">
</div>
