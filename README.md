# Viralfeedy
 
See [database rollout](database/README.md) for the optional MariaDB directory, admin, and CLI collection worker. The deployment notes below describe the original static setup.

[Viralfeedy](https://viralfeedy.com/) is an Italian Instagram profile explorer. It serves a dated catalog with a separate, link-protected supplement for internal testing. Users can collect profiles, record Instagram links and add notes in their browser. See the [frontend instructions](docs/frontend.md) and [project map](docs/architecture.md). Regenerate the checked-in release with `node tools/package.mjs` and run `node --test tests/*.test.mjs` before committing frontend edits.

Production runs on a dedicated Ubuntu 24.04 server at https://viralfeedy.com/. The one-time provisioning workflow was retired after the root key was removed. Keep independent administrator access through a separate key or provider console. The setup script is a record of provisioning, not a routine deploy command.

Push main or run Viralfeedy manually on main. The workflow uses SSH_HOST and SSH_PRIVATE_KEY with the pinned host key in ops/known_hosts. The account is fixed to vfdeploy. SSH_USER is unused. The forced command accepts only check and publish. Only public/index.php is published to /srv/viralfeedy/public after a PHP syntax check. Keep the PHP response marker and title in sync with the workflow. Roll back by reverting the page commit.

The Viralfeedy infrastructure migration is staged. Verify the new deployment and web root before retiring legacy server resources. Do not rerun provisioning as a migration command.

The catalog release runs without database writes. The provisioned MariaDB connection uses a local socket with username and database viralfeedy and a password read from /etc/viralfeedy/db-password. Only CRUD privileges are granted. Root runs /usr/local/sbin/viralfeedy-backup at 03:17 server time. Check gzip integrity and test imports in an isolated MariaDB instance before recovery. Backups in /var/backups/viralfeedy are local only, retained for 14 days. TLS is configured with Certbot and Let's Encrypt (administrator-reported); deployment checks verify HTTPS. Off-host backup storage is not configured.
