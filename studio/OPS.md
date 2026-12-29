# Hosting decision and rollback

**Staging only. No automatic release.** The parent workflow publishes a single PHP file on main. Its forced command cannot install this directory. Do not change that command, use its keys for Studio or put Studio under the PHP public root.

## Preflight for an authorized server administrator

Read the live Nginx virtual hosts, TLS and Certbot includes, PHP routes, active services, timers, disk, swap, memory pressure and normal load. Check root, login, private access and collection status before and after. The checked-in bootstrap can be older than the running host. Keep configuration and diagnostic output private. Verify a backup and a recovery path before editing any services.

On a small shared host, keep the renderer elsewhere. The current implementation needs the database, media, API and worker together on one machine. Do not put SQLite WAL on a shared filesystem. The cheapest immediate option is local operation. Another option is to proxy the route to a full Studio installation over a separately authorized private link to an existing workstation. If that workstation is asleep Studio will be unavailable. An on-droplet control service with remote jobs needs an authenticated job transfer and result protocol first. No remote worker protocol is present.

## Backup and restore rehearsal

Before touching the parent, create a timestamped, mode-0700 backup outside both document roots. Save the exact active Nginx files and links including TLS references, application tree, permissions, services, timers, environment and a consistent MariaDB dump including routines, triggers and events. Keep secrets protected and off Git. Verify archive hashes, open the archives, restore to an isolated destination and test the database dump with a disposable server. Record a rollback owner and keep an independent admin session. Never rerun the parent bootstrap.

For Studio, stop intake, finish or cancel jobs and stop both processes. Back up the entire private state directory including SQLite sidecars, media, exports and auth, plus the pinned code and configuration. Restrict and encrypt backups. Restore into a fresh directory with the same ownership, check SQLite integrity and regenerate auth with store.py before isolated testing. Test unauthenticated denial, login, a project reopen, an upload and an export. Switch to the restored instance only after verification. Keep the former state until acceptance. Revision history is not a backup.

## Future route

Use a dedicated Studio OS account without access to the parent application, read-only code under /srv/videostudio, state at /var/lib/videostudio and a separate environment under /etc/videostudio. Set STUDIO_ORIGIN to https://viralfeedy.com before starting the API. Serve only via a verified HTTPS virtual host. Keep the upstream bound to loopback. The following is an illustrative fragment for an approved loopback upstream. Review existing location precedence and ensure the port belongs to Studio first.

```nginx
location = /studio { return 308 /studio/; }
location ^~ /studio/ {
    client_max_body_size 12m;
    proxy_pass http://127.0.0.1:8712;
    proxy_set_header Host $host;
    proxy_set_header X-Forwarded-Proto https;
    proxy_set_header X-Forwarded-For $remote_addr;
}
```

Never alias a media or state directory. Configure request and login rate limits, separate logs and log rotation. Before exposing it, review same-origin trust with the parent application. A path-scoped cookie does not provide isolation from JavaScript executing elsewhere on the same origin. For stronger isolation consider a separately approved hostname. Use process supervision with control-group termination, PrivateTmp, NoNewPrivileges, a read-only root and a state-only write allowance. Deny worker network access. Enforce CPU, memory, task, volume and runtime limits outside the app, based on tests on the intended machine. The process RSS watchdog alone is insufficient for shared production.

Validate the candidate configuration with nginx -t. Reload only after it passes. Check parent behavior against baseline, Studio authentication, secure cookie and CSRF rejection, a short render, monitoring and recovery. If checks fail, disable only the new route by restoring the saved configuration, validate, reload, stop Studio services and recheck parent functions. Preserve Studio data for diagnosis. No parent database reversal is necessary for a route-only change.
