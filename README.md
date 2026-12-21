# SuperPoke

Dedicated Ubuntu 24.04 server at 167.99.89.176. Only use on a dedicated host with the stock Nginx site and independent administrator or console access. The bootstrap disables password SSH and restricts the Actions key to the deployment command. Confirm the key is dedicated to this repository and that cloud-init or provider automation will not restore it to root.

Push main to check SSH. Before provisioning the job ends with "Provisioning required" after read-only diagnostics. Review the output. Run SuperPoke manually on main with provision enabled once, using SSH_USER=root and the existing SSH_HOST and SSH_PRIVATE_KEY. After successful cutover set SSH_USER to spdeploy. Normal pushes publish only public/index.php. The workflow requires the PHP response marker and title. Roll back by reverting the page commit.

The app uses local MariaDB socket authentication with username and database superpoke and a password read from /etc/superpoke/db-password. Only CRUD privileges are granted. Root runs /usr/local/sbin/superpoke-backup at 03:17 server time. Check gzip integrity and test imports in an isolated MariaDB instance before recovery. Backups in /var/backups/superpoke are local only, retained for 14 days. No TLS or off-host storage is configured.
