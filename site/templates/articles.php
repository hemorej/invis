<?php
	$series = $site->page('projects')->children()->listed()->sortBy('published', 'desc');
	$travels = $site->page('travels')->children()->listed()->sortBy('published', 'desc');
	$cover = $travels->filter(fn($entry) => $entry->hasImages())->first();
?>

<?php snippet('partials/header', [], false, true) ?>
<?php slot('preload') ?>
	<?php snippet('partials/index-preload', ['image' => $cover?->images()->first()]) ?>
<?php endslot() ?>
<?php endsnippet() ?>

<?php snippet('partials/menu') ?>

<div class="flex items-center flex-wrap gap-52">
	<div class="index-cover">
		<?php snippet('partials/index-cover', ['image' => $cover?->images()->first(), 'alt' => $cover?->title() . ' series cover']) ?>
	</div>
	<div class="index-lists index-lists--stagger">
		<div>
			<span class="gold-lbl mb-22">— travels</span>
			<?php foreach($travels as $entry): ?>
				<?php
					$label = html($entry->title()->lower());
					$season = $entry->trip_season()->value();
					$year = substr((string) $entry->trip_year()->value(), -2);
					if($season && $year)
						$label .= ', ' . html($season) . ' <span class="index-year">&rsquo;' . html($year) . '</span>';
				?>
				<?php snippet('partials/index-link', ['entry' => $entry, 'image' => $entry->images()->first(), 'kind' => 'series cover', 'label' => $label]) ?>
			<?php endforeach ?>
		</div>
		<?php snippet('partials/reach-list', ['heading' => 'series', 'entries' => $series, 'kind' => 'series cover', 'class' => 'reach-list--mirror']) ?>
	</div>
</div>

<?php snippet('partials/footer', [], false, true) ?>
<?php slot('scripts') ?>
	<?php snippet('partials/app-scripts') ?>
<?php endslot() ?>
<?php endsnippet() ?>
