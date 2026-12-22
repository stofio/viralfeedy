# Viralfeedy

Production runs on a dedicated Ubuntu 24.04 server at http://167.99.89.176/. The one-time provisioning workflow was retired after the root key was removed. Keep independent administrator access through a separate key or provider console. The setup script is a record of provisioning, not a routine deploy command.

Push main or run Viralfeedy manually on main. The workflow uses SSH_HOST and SSH_PRIVATE_KEY with the pinned host key in ops/known_hosts. The account is fixed to spdeploy. SSH_USER is unused. The forced command accepts only check and publish. Only public/index.php is published to /srv/superpoke/public after a PHP syntax check. Keep the PHP response marker and title in sync with the workflow. Roll back by reverting the page commit.

The existing Droplet retains legacy Superpoke infrastructure identifiers until an administrator completes a coordinated migration. Do not rerun provisioning or rename these paths in isolation.

The app uses a local MariaDB socket connection with username and database superpoke and a password read from /etc/superpoke/db-password. Only CRUD privileges are granted. Root runs /usr/local/sbin/superpoke-backup at 03:17 server time. Check gzip integrity and test imports in an isolated MariaDB instance before recovery. Backups in /var/backups/superpoke are local only, retained for 14 days. No TLS or off-host storage is configured.
