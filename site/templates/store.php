<?php
	$books = $page->children()->filterBy('type', 'book')->listed()->flip();
	$prints = $page->children()->filterBy('type', 'print')->listed()->flip();
	$cover = $prints->filter(fn($entry) => $entry->hasImages())->first();
?>

<?php snippet('partials/header', [], false, true) ?>
<?php slot('preload') ?>
	<?php snippet('partials/index-preload', ['image' => $cover?->images()->first()]) ?>
<?php endslot() ?>
<?php endsnippet() ?>

<?php snippet('partials/menu') ?>

<div class="flex items-center flex-wrap gap-52">
	<div class="flex-1 min-w-300">
		<?php snippet('partials/index-cover', ['image' => $cover?->images()->first(), 'alt' => $cover?->title() . ' product preview']) ?>
	</div>
	<div class="flex flex-wrap min-w-300 gap-40 list-pair" style="flex:1.35;">
		<div style="flex:1.3;min-width:200px;">
			<span class="gold-lbl mb-22">— prints</span>
			<?php foreach($prints as $article): ?>
				<?php snippet('partials/index-link', ['entry' => $article, 'image' => $article->images()->first(), 'kind' => 'product preview']) ?>
			<?php endforeach ?>
		</div>
		<div style="flex:1;min-width:175px;">
			<span class="gold-lbl mb-22">— books</span>
			<?php foreach($books as $article): ?>
				<?php snippet('partials/index-link', ['entry' => $article, 'image' => $article->images()->first(), 'kind' => 'product preview']) ?>
			<?php endforeach ?>
		</div>
	</div>
</div>

<?php snippet('partials/footer', [], false, true) ?>
<?php slot('scripts') ?>
	<?php snippet('partials/app-scripts') ?>
<?php endslot() ?>
<?php endsnippet() ?>
