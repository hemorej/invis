<?php
/**
 * One entry of an index list. Hovering it previews the entry's photo in the
 * cover; an entry without a photo is a plain link.
 *
 * @var \Kirby\Cms\Page $entry
 * @var \Kirby\Cms\File|null $image
 * @var string $kind        Ends the preview's alt text, e.g. "series cover"
 * @var string|null $label  Link content as HTML; defaults to the entry's title
 * @var string|null $class  Extra classes
 * @var string|null $style
 */
$class = trim( ( $image ? 'cover ' : '' ) . 'lnk-content spectral f-18 lh-174 ttl ' . ( $class ?? '' ) );
?>
<a<?php if( $image ): ?> data-preview="<?= html( getPreview( $image ) ) ?>" data-title="<?= html( $entry->title() . ' ' . $kind ) ?>"<?php endif ?> class="<?= $class ?>"<?php if( !empty( $style ) ): ?> style="<?= $style ?>"<?php endif ?> href="<?= html( $entry->url() ) ?>"><?= $label ?? html( $entry->title()->lower() ) ?></a>
