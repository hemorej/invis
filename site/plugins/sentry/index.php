<?php

@include_once __DIR__ . '/vendor/autoload.php';

use Kirby\Cms\App;

/**
 * Error reporting through the Sentry SDK (Better Stack accepts its protocol).
 * Errors and crashes only: no tracing, request bodies or log forwarding.
 *
 * Set `'sentry_dsn' => '...'` in the environment's config to enable; an empty
 * or missing DSN leaves the SDK uninitialised (local dev stays silent).
 */
App::plugin('invis/sentry', []);

/**
 * Reports a problem the code handled itself. Safe to call when reporting is off.
 */
function captureError(Throwable|string $error): void
{
	if (!function_exists('Sentry\captureException')) {
		return;
	}

	if (is_string($error)) {
		\Sentry\captureMessage($error, \Sentry\Severity::error());
	} else {
		\Sentry\captureException($error);
	}
}

/**
 * Removes customer data from an event before it is sent: email addresses in
 * messages, function arguments in stack traces, query strings and cookies.
 */
function scrubSentryEvent(\Sentry\Event $event): \Sentry\Event
{
	$clean = fn (string $text) => preg_replace('/[\w.+-]+@[\w-]+\.[\w.-]+/', '[email]', $text);

	foreach ($event->getExceptions() as $exception) {
		$exception->setValue($clean($exception->getValue()));
		foreach ($exception->getStacktrace()?->getFrames() ?? [] as $frame) {
			$frame->setVars([]);
		}
	}

	if ($event->getMessage() !== null) {
		$event->setMessage($clean($event->getMessage()));
	}

	$request = $event->getRequest();
	unset($request['query_string'], $request['cookies'], $request['data']);
	if (isset($request['url'])) {
		$request['url'] = strtok($request['url'], '?');
	}
	$event->setRequest($request);

	return $event;
}

$dsn = kirby()->option('sentry_dsn');

if (!empty($dsn) && function_exists('Sentry\init')) {
	\Sentry\init([
		'dsn' => $dsn,
		'environment' => kirby()->option('env', 'prod'),
		'send_default_pii' => false,
		'max_request_body_size' => 'none',
		'traces_sample_rate' => 0,
		'before_send' => 'scrubSentryEvent',
	]);
}
