<?php
	$articles = page()->children()->listed()->flip()->paginate(10);
	$journals = site()->page('journal-series')->children()->listed()->flip();
	$photoCounts = [];
	foreach($journals as $year) {
		$photoCounts[$year->id()] = $year->images()->count();
	}
	$fewest = $photoCounts ? min($photoCounts) : 0;
	$spread = $photoCounts ? max($photoCounts) - $fewest : 0;
	$coverImage = $articles->first()->previewImage();
?>

<?php snippet('partials/header', [], false, true) ?>
<?php slot('preload') ?>
	<link rel="preload" as="image" fetchpriority="high" href="<?= html(getPreview($coverImage)) ?>">
<?php endslot() ?>
<?php endsnippet() ?>

<?php snippet('partials/menu') ?>

<div class="flex items-center flex-wrap gap-52">
	<div class="index-lists index-lists--end">
		<div>
			<span class="gold-lbl mb-22">— serial</span>
			<?php foreach($articles as $article): ?>
				<a data-preview="<?= html(getPreview($article->previewImage())) ?>" data-title="<?= html($article->title()) ?> series cover" class="cover lnk-content spectral f-18 lh-174 ttl<?= $article->isTextArticle() ? ' index-quote' : '' ?>" href="<?= html($article->url()) ?>"><?= html(archiveDate($article->published()->toString())) ?></a>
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
		<div class="reach-list">
			<span class="gold-lbl mb-22">— journals</span>
			<?php foreach($journals as $year): ?>
				<?php
					$count = $photoCounts[$year->id()];
					$reach = $spread > 0 ? ($count - $fewest) / $spread : 1;
				?>
				<a data-preview="<?= html(getPreview($year->images()->first())) ?>" data-title="<?= html($year->title()) ?> journal entry" class="cover lnk-content spectral f-18 lh-174 ttl reach" style="--reach:<?= number_format($reach, 3, '.', '') ?>" href="<?= html($year->url()) ?>"><?= html($year->title()->lower()) ?><span class="reach-line" aria-hidden="true"></span><span class="reach-count"><?= $count ?><span class="clip"> photos</span></span></a>
			<?php endforeach ?>
		</div>
	</div>
	<div class="index-cover">
		<div class="img-loader">
			<img alt="<?= html($articles->first()->title()) ?> journal entry" id="cover" class="db w-100 cover-photo" width="<?= $coverImage->width() ?>" height="<?= $coverImage->height() ?>" fetchpriority="high" src="<?= html(getPreview($coverImage)) ?>">
		</div>
	</div>
</div>

<?php snippet('partials/footer', [], false, true) ?>
<?php slot('scripts') ?>
	<?php if(option('env') == 'prod'): ?>
		<?= js('assets/dist/app.min.js', ['defer' => true]) ?>
	<?php else: ?>
		<?= js('assets/js/app.js', ['defer' => true]) ?>
	<?php endif ?>
<?php endslot() ?>
<?php endsnippet() ?>
