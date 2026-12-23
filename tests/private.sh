#!/bin/bash
set -euo pipefail
export VF_DIRECTORY=1
export VF_ADMIN_HASH="$(php -r 'echo password_hash("local-test",PASSWORD_DEFAULT);')"
url=http://127.0.0.1:18976/
php -S 127.0.0.1:18976 public/index.php >/dev/null 2>&1 &
pid=$!
trap 'kill "$pid"' EXIT
sleep 1
kill -0 "$pid"
curl -fsS "$url" |grep -q 'Arriviamo presto'
for route in login admin posts directory asset;do
    test "$(curl -sS -o /dev/null -w '%{http_code}' "$url?$route")" = 401
done
test "$(curl -sS -u admin:wrong -o /dev/null -w '%{http_code}' "$url?login")" = 401
page=$(curl -fsS -u admin:local-test "$url?login")
asset=$(echo "$page"|grep -oE '[?]asset=[a-zA-Z0-9.-]+-app[.]js'|head -1)
test -n "$asset"
curl -fsS -u admin:local-test -o /dev/null -D - "$url$asset" | grep -i 'cache-control: private, no-store'
echo 'Private access passed'
