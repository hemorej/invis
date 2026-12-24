<?php
/**
 * Body of a text-type article: the lead/preview image followed by the
 * paragraph / section / image blocks. Structure is deliberately minimal —
 * sections with optional photographs, no shop links.
 *
 * @var \Kirby\Cms\Page $article
 * @var \Kirby\Cms\File|null $previewImage
 * @var string $headline
 */
$previewImage = $previewImage ?? $article->previewImage();
?>

<?php if( $previewImage ): ?>
	<section class="aspect-ratio aspect-ratio--6x4">
		<?php snippet( 'partials/photo', ['file' => $previewImage, 'alt' => $headline ?? $article->title(), 'sizes' => '(min-width: 1040px) 1040px, 100vw', 'eager' => true] ) ?>
	</section>
	<span class="cf db mb3"></span>
<?php endif ?>

<div class="article-body mw7">
	<?php foreach( $article->body()->toBlocks() as $block ): ?>
		<?php snippet( 'blocks/' . $block->type(), ['block' => $block] ) ?>
	<?php endforeach ?>
</div>
