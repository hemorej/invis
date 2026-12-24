<?php
	$articles = page()->children()->listed()->flip()->paginate(10);
	$journals = site()->page('journal-series')->children()->listed()->flip();
	$cover = $articles->filter(fn($entry) => $entry->hasImages())->first();
?>

<?php snippet('partials/header', [], false, true) ?>
<?php slot('preload') ?>
	<?php snippet('partials/index-preload', ['image' => $cover?->previewImage()]) ?>
<?php endslot() ?>
<?php endsnippet() ?>

<?php snippet('partials/menu') ?>

<div class="flex items-center flex-wrap gap-52">
	<div class="index-lists index-lists--end">
		<div>
			<span class="gold-lbl mb-22">— serial</span>
			<?php foreach($articles as $article): ?>
				<?php snippet('partials/index-link', [
					'entry' => $article,
					'image' => $article->previewImage(),
					'kind' => 'series cover',
					'class' => $article->isTextArticle() ? 'index-quote' : '',
					'label' => html(archiveDate($article->published()->toString())),
				]) ?>
			<?php endforeach ?>
			<div class="flex gap-24" style="margin-top:28px;">
				<?php if($articles->pagination()->hasPrevPage()): ?>
					<a rel="prev" class="lnk-muted spectral f-15 ttl" href="<?= html($articles->pagination()->prevPageURL()) ?>">«&nbsp;newer</a>
				<?php endif ?>
				<?php if($articles->pagination()->hasNextPage()): ?>
					<a rel="next" class="lnk-muted spectral f-15 ttl" href="<?= html($articles->pagination()->nextPageURL()) ?>">older&nbsp;»</a>
				<?php endif ?>
			</div>
		</div>
		<?php snippet('partials/reach-list', ['heading' => 'journals', 'entries' => $journals, 'kind' => 'journal entry']) ?>
	</div>
	<div class="index-cover">
		<?php snippet('partials/index-cover', ['image' => $cover?->previewImage(), 'alt' => $cover?->title() . ' journal entry']) ?>
	</div>
</div>

<?php snippet('partials/footer', [], false, true) ?>
<?php slot('scripts') ?>
	<?php snippet('partials/app-scripts') ?>
<?php endslot() ?>
<?php endsnippet() ?>
