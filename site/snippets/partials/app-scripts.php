<?php if( option( 'env' ) == 'prod' ): ?>
	<?= js( 'assets/dist/app.min.js', ['defer' => true] ) ?>
<?php else: ?>
	<?= js( 'assets/js/app.js', ['defer' => true] ) ?>
<?php endif ?>
