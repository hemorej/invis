<?php

use Kirby\Cms\Page;

// Production config. Kirby loads config.<host>.php after config.php, so this file applies on
// the-invisible-cities.com only; local dev keeps its own (git-ignored) config.php.
//
// Secrets are not in git. The deploy renders them from the DigitalOcean secret `invis` into
// /home/forge/invis/.env (KEY='value' lines, mode 0600); the key names are listed in
// infra/secrets.list. Set INVIS_ENV_FILE to read another file, e.g. to try this config locally.
$vars = (function (): array {
	$candidates = array_filter([
		getenv('INVIS_ENV_FILE') ?: null,
		'/home/forge/invis/.env',
		dirname(__DIR__, 2) . '/.env',
	]);
	foreach ($candidates as $file) {
		if (!is_readable($file)) {
			continue;
		}
		$vars = [];
		foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
			if (preg_match('/^([A-Z][A-Z0-9_]*)=(?:\'(.*)\'|"(.*)"|(.*))$/', $line, $m)) {
				$vars[$m[1]] = $m[2] !== '' ? $m[2] : ($m[3] ?? '') . ($m[4] ?? '');
			}
		}
		return $vars;
	}
	return [];
})();

$env = fn (string $key): string => $vars[$key] ?? (getenv($key) ?: '');

// A wrong salt or cookie key silently invalidates every cached media URL and session, so refuse to run without them.
foreach (['CONTENT_SALT', 'COOKIE_KEY'] as $required) {
	if ($env($required) === '') {
		throw new RuntimeException("$required is missing: no .env was found (see infra/README.md)");
	}
}

return [
	'env' => 'prod',

	'debug' => false,
	'cache' => [
		'pages' => [
			'active' => true,
			'type' => 'static',
			// nginx serves the cached files itself and can't read a header block, so keep the
			// files body-only. (`true` is only for the PHP loader / Apache / Caddy.)
			'headers' => false,
			// Page ids; array entries are exact matches (no wildcards), hence the closure.
			'ignore' => function ($page) {
				$id = $page->id();
				return $id === 'home' || $id === 'prints' || str_starts_with($id, 'prints/');
			},
		],
	],

	'content' => ['salt' => $env('CONTENT_SALT')],
	'cookie'  => ['key' => $env('COOKIE_KEY')],

	'thumbs' => [
		'driver' => 'imagick',
		'quality' => 90,
		'format' => 'webp',
		'srcsets' => [
			'default' => [600, 800, 1200],
			'vertical' => ['400w' => ['height' => 600], '800w' => ['height' => 1200], '1350w' => ['height' => 2000]],
		],
	],

	'mailgun_domain' => $env('MAILGUN_DOMAIN'),
	'mailgun_key' => $env('MAILGUN_KEY'),
	'alert_address' => $env('ALERT_ADDRESS'),
	'from_address' => $env('FROM_ADDRESS'),
	'reply-to_address' => $env('REPLY_TO_ADDRESS'),

	'stripe_key_pub' => $env('STRIPE_KEY_PUB'),
	'stripe_key_prv' => $env('STRIPE_KEY_PRV'),
	'fixer_key' => $env('FIXER_KEY'),
	'ipapi_key' => $env('IPAPI_KEY'),

	'cacheTTL' => '14400',

	'auth' => [
		'trials' => 3,
		'challenges' => ['webauthn', 'totp', 'email'],
		'methods' => [
			'password' => ['2fa' => true],
			'webauthn' => true,
		],
	],

	'hooks' => [
		'page.update:after' => function ( Page $newPage, ?Page $oldPage = null ) {
			$updateHandler = new PageUpdateHandler();
			$updateHandler->handle( $newPage, $oldPage );
		},
	],

	'sentry_dsn' => $env('SENTRY_DSN'),
];
