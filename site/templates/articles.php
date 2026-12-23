<?php snippet('partials/header') ?>
<?php snippet('partials/menu') ?>

<?php
	$series = $site->page('projects')->children()->listed()->sortBy('published', 'desc');
	$travels = $site->page('travels')->children()->listed()->sortBy('published', 'desc');
	$coverImage = $travels->first()->images()->first();
	$photoCounts = [];
	foreach($series as $article) {
		$photoCounts[$article->id()] = $article->images()->count();
	}
	$fewest = $photoCounts ? min($photoCounts) : 0;
	$spread = $photoCounts ? max($photoCounts) - $fewest : 0;
?>

<div class="flex items-center flex-wrap gap-52">
	<div class="index-cover">
		<div class="img-loader">
			<img alt="<?= html($travels->first()->title()) ?> series cover" id="cover" class="db w-100 cover-photo" src="<?= html(getPreview($coverImage)) ?>">
		</div>
	</div>
	<div class="index-lists index-lists--stagger">
		<div>
			<span class="gold-lbl mb-22">— travels</span>
			<?php foreach($travels as $article): ?>
				<?php
					$season = $article->trip_season()->value();
					$year = substr((string) $article->trip_year()->value(), -2);
				?>
				<a data-preview="<?= html(getPreview($article->images()->first())) ?>" data-title="<?= html($article->title()) ?> series cover" class="cover lnk-content spectral f-18 lh-174 ttl" href="<?= html($article->url()) ?>"><?= html($article->title()->lower()) ?><?php if($season && $year): ?>, <?= html($season) ?> <span class="index-year">&rsquo;<?= html($year) ?></span><?php endif ?></a>
			<?php endforeach ?>
		</div>
		<div class="reach-list reach-list--mirror">
			<span class="gold-lbl mb-22">— series</span>
			<?php foreach($series as $article): ?>
				<?php
					$count = $photoCounts[$article->id()];
					$reach = $spread > 0 ? ($count - $fewest) / $spread : 1;
				?>
				<a data-preview="<?= html(getPreview($article->images()->first())) ?>" data-title="<?= html($article->title()) ?> series cover" class="cover lnk-content spectral f-18 lh-174 ttl reach" style="--reach:<?= number_format($reach, 3, '.', '') ?>" href="<?= html($article->url()) ?>"><?= html($article->title()->lower()) ?><span class="reach-line" aria-hidden="true"></span><span class="reach-count"><?= $count ?><span class="clip"> photos</span></span></a>
			<?php endforeach ?>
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
