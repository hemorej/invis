# infra — the-invisible-cities.com

Production runs on the shared DigitalOcean droplet described in
`~/Code/util/infra/` (OS, nginx globals, backups, restore). This directory is
everything specific to this site. Facts as of 2026-10-23.

## Where it lives

| | |
|---|---|
| Domain | `the-invisible-cities.com` (`www.` → 301 to the apex; port 80 → 301 to https) |
| Stack | Kirby 6 flat-file CMS on PHP 8.5-FPM (`/run/php/php8.5-fpm.sock`), no database |
| Site root | `/home/forge/invis/current/` → `releases/<id>/`, 4 releases kept (`deploy.conf`) |
| Forge site id | `3311015` (survives only in the error-log name, which logrotate matches on) |
| TLS | Let's Encrypt via certbot (webroot `/home/forge/.letsencrypt`), renewed by `certbot.timer`; certificate in `/etc/letsencrypt/live/the-invisible-cities.com/` |
| Runs as | `forge` |

No daemons or queue workers. One scheduled job, in the `forge` user's crontab (`infra/crontab`): a weekly
`rm -rf /mnt/data-volume/media/pages/* <current>/site/cache/the-invisible-cities.com/pages` that empties Kirby's generated page-media cache **and** the static page cache. Both must go together: cached HTML references thumbnails that only exist (or can be regenerated, via `.jobs/*.json`) until the media wipe, so wiping media alone makes cached pages 404 their images.

## Files here

| File | Purpose | Applied how |
|---|---|---|
| `deploy.conf` | This app's settings for the shared `/usr/local/bin/deploy` script (`/etc/deploy/apps/invis.conf`): the volume links, FPM reload, health check | By hand, as root; `./snapshot.sh` flags drift |
| `nginx.conf` | The vhost (`/etc/nginx/sites-available/the-invisible-cities.com`) | By hand; `./snapshot.sh` flags drift |
| `crontab` | The weekly cache-cleanup job, as installed in the `forge` user's crontab (heartbeat URL kept on the server) | `crontab -e` as `forge` |
| `opcache.ini` | OPcache floor for a fresh server (live values are higher; see the file) | Reference only |
| `secrets.list`, `env.example` | Names of the keys in the DO secret `invis`, i.e. the variables in `/home/forge/invis/.env` | Read by the deploy job; the file is rendered, never edited by hand |
| `manifest`, `snapshot.sh` | What to compare with the server, and the script | `./snapshot.sh` |

## Server layout

```
/home/forge/invis/
  .env                       rendered by the deploy from the DO secret `invis` (0600); read by the production config
  current -> releases/<id>
  releases/<id>/             built on the GitHub runner: tracked tree + Kirby/plugins (submodules) + assets/dist
    site/config/.license, site/accounts, site/sessions, logs, media, assets/font
    content/{1_projects,2_prints,3_journal,journal-series,travels}, content/4_about/j_by_manu.jpg
                             -> /mnt/data-volume/…  (LINKS in deploy.conf)
/mnt/data-volume/            15 GB block volume, the only persistent state
```

What must outlive a deploy (orders, journal, uploaded media, accounts, sessions, logs) lands
on the volume through those symlinks, so the volume snapshot is the backup of record.

**Adding the sessions and logs links** (once, since `deploy.conf` is applied by hand):

1. As `forge`, create the directories and copy what the live release holds:
   `mkdir -p /mnt/data-volume/site/sessions /mnt/data-volume/logs`, then
   `cp -a /home/forge/invis/current/site/sessions/. /mnt/data-volume/site/sessions/` and
   `cp -a /home/forge/invis/current/logs/. /mnt/data-volume/logs/`. If `forge` can't create them,
   do so as root and `chown forge:forge` both.
2. As root, copy `deploy.conf` to `/etc/deploy/apps/invis.conf`.
3. Run the Deploy workflow on `master` soon after, so little is written between the copy and the switch.

The secrets (Stripe, Mailgun, Fixer, ipapi, the content salt and cookie key) are in the DigitalOcean secret
`invis`; the production config `site/config/config.the-invisible-cities.com.php` is tracked and reads them from
`/home/forge/invis/.env` (it refuses to run without the salt and cookie key). Kirby's `.license` stays on the volume.
The old `/mnt/data-volume/site/config/config.php` is no longer linked in; keep it until the new setup has settled,
then delete it (it still holds the same secrets). The old Forge site directory
`/home/forge/the-invisible-cities.com/` is unused after the cutover and can be deleted.

## Deploy

> **Change a secret:** `doctl secrets set invis --region tor1 --value KEY=value` (never `update --replace`, it drops
> the other keys), then run the Deploy workflow on `master` (Actions → Deploy → Run workflow): the new value reaches
> the server only on a deploy.

1. Push to `master` → `.github/workflows/deploy.yml`: the `build` job checks out the submodules, runs
   `pnpm run prod` and packs the release; the `deploy` job (environment `production`) fetches the DO secret, checks it
   against `secrets.list`, renders `.env` and pipes the release over SSH to the forced command `deploy invis`.
2. On the droplet `/usr/local/bin/deploy` unpacks `releases/<ts>`, links the volume paths, swaps `current`,
   reloads `php8.5-fpm` (OPcache runs with `validate_timestamps=0`, so a reload is what picks up new code) and
   health-checks `https://the-invisible-cities.com/` locally; on failure it goes back to the previous release.
3. Roll back: `ssh -i <key> forge@<droplet> rollback`.

`forge` is allowed `service php8.5-fpm reload` without a password (`util/infra/droplet.md`).

## nginx

`nginx.conf` is the site's whole vhost, self-contained: it holds what used to be Forge's `site.conf` (TLS settings,
security headers, gzip, `open_file_cache`, error log, `error_page 404`) and the `www` → apex and port 80 → https
servers. Shared pieces come from `~/Code/util/infra/nginx/` (`snippets/bot-mitigation.conf`, the
`$blocked_agent` map, the `invis_api` rate-limit zone — currently commented out in the vhost).
It sets its own access log (`/var/log/nginx/access.log`); the error log keeps the name
`/var/log/nginx/3311015-error.log`, rotated by `/etc/logrotate.d/forge-3311015`.

## TLS (certbot)

The certificate covers `the-invisible-cities.com` and `www.the-invisible-cities.com` (the `www` redirect server in
`nginx.conf` uses it too). Certbot renews through the webroot `/home/forge/.letsencrypt`, served by the
`^~ /.well-known/acme-challenge/` location (`root`, so tokens live under `.well-known/acme-challenge/`), and
reloads nginx through a deploy hook. HSTS is on for this host, so a lapsed certificate locks visitors out: watch
`certbot renew --dry-run` and an SSL-expiry monitor.

Setup (as root, once; the vhost's challenge location must be `root`, not `alias`, before issuing):

```bash
certbot certonly --webroot -w /home/forge/.letsencrypt \
  -d the-invisible-cities.com -d www.the-invisible-cities.com \
  --deploy-hook 'systemctl reload nginx' -m <email> --agree-tos
certbot renew --dry-run --cert-name the-invisible-cities.com
```

Forge's renewal job for this site (`/etc/cron.d/letsencrypt-renew-domain-1860889`) is removed after cutover; it would
otherwise rewrite the vhost's certificate paths.

## Page cache (Staticache)

Kirby's `getkirby/staticache` plugin writes every rendered page to
`site/cache/<host>/pages/<path>/index.html` (inside the release, so each deploy starts with an
empty cache), and the vhost's `location /` serves those files straight from disk before falling
back to `index.php` (`nginx.conf`, "Site links"). A cache hit never starts PHP; a miss renders
through Kirby and writes the file for next time. Panel edits purge the cache automatically.

How the pieces fit — change one and the others must follow:

| Where | What |
|---|---|
| `nginx.conf` → `location /` | `try_files` looks in `/site/cache/$host/pages/…`; any verb other than GET/HEAD skips the cache and goes to PHP. Applied **by hand** on the server (below). |
| `site/config/config.the-invisible-cities.com.php` (on the volume, `/mnt/data-volume/site/config/`) | The `cache.pages` block. Not in git; the template is `site/config/config.base`. |
| `.ddev/nginx_full/nginx-site.conf` | The same `location /` for local testing |

Production `cache.pages` must read:

```php
'cache' => [
    'pages' => [
        'active'  => true,
        'type'    => 'static',
        'headers' => false,   // nginx can't read the header block `true` stores; the files must be body-only
        'ignore'  => function ($page) {   // exact page ids only: array entries are NOT wildcards
            $id = $page->id();
            return $id === 'home' || $id === 'prints' || str_starts_with($id, 'prints/');
        },
    ],
],
```

Things that behave differently once nginx serves the files:

- A served page skips **all** PHP: no session, cart, geolocation or CSRF logic runs for it. That is why
  `home` and everything under `prints` are ignored, and why Kirby itself refuses to cache a page that
  touches the session.
- Changing `ignore` does not remove files already cached; delete them
  (`rm -rf site/cache/<host>/pages/prints*`) or they keep being served.
- `headers => true` and this nginx rule are incompatible (the status/header lines would be sent as page body).
- After a deploy the first visit to each page is slow (it is the one that writes the file).

**Rolling it out on the server** (steps 1 and 3 as `forge`, step 2 as root because it writes `/etc/nginx`):

1. Edit `/mnt/data-volume/site/config/config.the-invisible-cities.com.php`: set `headers` to `false` and
   replace the `ignore` array with the closure above (`php -l` it).
2. Copy `nginx.conf` to `/etc/nginx/sites-available/the-invisible-cities.com`, then `nginx -t && service nginx reload`.
3. Clear the stale cache so the new ignore rule takes effect: `rm -rf /home/forge/invis/current/site/cache/the-invisible-cities.com/pages`.
4. `./snapshot.sh` — the vhost should report no drift.

Check it on a real request with `curl -sI <url>`: a hit is a plain file from nginx, so it carries `ETag` and
`Last-Modified`; a page rendered by Kirby has neither. (Don't look for `X-Powered-By`: `expose_php` is Off.)
Request a not-yet-cached URL twice: no `ETag` the first time, an `ETag` the second.

## Leaving Forge — done

The vhost is self-contained and the site directory is our own (`/home/forge/invis`), so deleting the site in Forge
removes nothing this app needs: no daemons, one `forge` crontab entry, volume links in `deploy.conf`. Still named
after Forge: the error log (`3311015-error.log`) and the logrotate entry `forge-3311015`, which now also covers
`/home/forge/invis/current/logs/`.
