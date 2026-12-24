<?php
/**
 * Index list whose entries carry a photo count and a line scaled to it.
 *
 * @var string $heading
 * @var \Kirby\Cms\Pages $entries
 * @var string $kind        See index-link
 * @var string|null $class  Extra classes
 */
$counts = [];
foreach( $entries as $entry )
	$counts[$entry->id()] = $entry->images()->count();

$fewest = $counts ? min( $counts ) : 0;
$spread = $counts ? max( $counts ) - $fewest : 0;
?>
<div class="<?= trim( 'reach-list ' . ( $class ?? '' ) ) ?>">
	<span class="gold-lbl mb-22">— <?= html( $heading ) ?></span>
	<?php foreach( $entries as $entry ): ?>
		<?php
			$count = $counts[$entry->id()];
			$reach = $spread > 0 ? ( $count - $fewest ) / $spread : 1;
			snippet( 'partials/index-link', [
				'entry' => $entry,
				'image' => $entry->images()->first(),
				'kind' => $kind,
				'class' => 'reach',
				'style' => '--reach:' . number_format( $reach, 3, '.', '' ),
				'label' => html( $entry->title()->lower() ) . '<span class="reach-line" aria-hidden="true"></span><span class="reach-count">' . $count . '<span class="clip"> photos</span></span>',
			] );
		?>
	<?php endforeach ?>
</div>
