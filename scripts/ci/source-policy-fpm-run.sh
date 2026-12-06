#!/usr/bin/env bash
set -euo pipefail
umask 077
[[ "${GITHUB_ACTIONS:-}" == true && "${RUNNER_ENVIRONMENT:-}" == github-hosted &&
   "${GITHUB_REPOSITORY:-}" == NichlasB/alynt-drime-backups-dashboard &&
   "${GITHUB_WORKFLOW_REF:-}" == NichlasB/alynt-drime-backups-dashboard/.github/workflows/source-policy-application-acceptance.yml@refs/heads/release/0.1.79-conditional-save &&
   "${GITHUB_ACTOR:-}" == NichlasB && "${GITHUB_RUN_ATTEMPT:-}" == 1 &&
   "${GITHUB_RUN_ID:-}" =~ ^[0-9]+$ && "${ADB_PROFILE:-}" =~ ^[lm]$ &&
   "${GITHUB_SHA:-}" =~ ^[0-9a-f]{40}$ && "$GITHUB_SHA" == "$ADB_EXPECTED_SHA" &&
   "$GITHUB_SHA" == "$(git rev-parse HEAD)" && "$(uname -m)" == x86_64 ]]
[[ -z "${DOCKER_HOST:-}" && -z "${DOCKER_CONTEXT:-}" ]]
checkpoint="${ADB_LOGIN_FORM_CHECKPOINT:-0}"
[[ "$checkpoint" == 0 || ( "$checkpoint" == 1 && "$ADB_PROFILE" == l ) ]]
[[ "$(docker context inspect --format '{{.Endpoints.docker.Host}}')" == unix:///var/run/docker.sock ]]
name="adb-source-policy-acceptance-${ADB_PROFILE}-${GITHUB_RUN_ID}"
export ADB_FIXTURE="$RUNNER_TEMP/$name"
[[ "$COMPOSE_PROJECT_NAME" == "$name" &&
   "$(realpath "$RUNNER_TEMP")" == "$RUNNER_TEMP" && ! -L "$ADB_FIXTURE" ]]
export ADB_REPO="$PWD"
export ADB_CONFIG="define('DISABLE_WP_CRON', true); define('WP_AUTO_UPDATE_CORE', false); define('DISALLOW_FILE_MODS', true); define('WP_HTTP_BLOCK_EXTERNAL', true); define('WP_HOME', 'http://127.0.0.1:18777'); define('WP_SITEURL', WP_HOME);"
files=(-f scripts/ci/source-policy-fpm-compose.yml)
if [[ "$ADB_PROFILE" == l ]]; then
    export ADB_WP_IMAGE=wordpress@sha256:7d7597a9d04a5db4da0ea4b585673762097261851e49a0ba2adcdd5b06634517
    export ADB_DB_IMAGE=mariadb@sha256:161be354206906ea8584929bde5ac59cdce0770fbfd5dd76131429f7dd80aab5
    export ADB_DB_HOST=localhost:/run/mysqld/mysqld.sock
else
    export ADB_WP_IMAGE=wordpress@sha256:ab9da08aca4576011afaa990295581b9f34ece4b1a0ce827a734264547064498
    export ADB_DB_IMAGE=mysql@sha256:4fc4bca5a26c5aa2246a92779d238bc2d34f0373e65dc083d7b635b02780dd3d
    export ADB_DB_HOST=db
    export ADB_CONFIG="$ADB_CONFIG define('MYSQL_CLIENT_FLAGS', MYSQLI_CLIENT_SSL);"
    files+=(-f scripts/ci/source-policy-fpm-mysql.yml)
fi
compose() { docker compose --env-file "$ADB_FIXTURE/credentials" "${files[@]}" "$@"; }
clean() {
    if [[ -d "$ADB_FIXTURE" ]]; then
        [[ -f "$ADB_FIXTURE/owner" && ! -L "$ADB_FIXTURE/owner" && "$(cat "$ADB_FIXTURE/owner")" == "$name:$GITHUB_SHA" ]]
        if [[ -f "$ADB_FIXTURE/credentials" ]]; then
            timeout 25s docker compose --env-file "$ADB_FIXTURE/credentials" "${files[@]}" down -v --remove-orphans --timeout 5 >/dev/null 2>&1
        fi
    fi
    [[ -z "$(docker ps -aq --filter "label=com.docker.compose.project=$name")" &&
       -z "$(docker volume ls -q --filter "label=com.docker.compose.project=$name")" &&
       -z "$(docker network ls -q --filter "label=com.docker.compose.project=$name")" ]]
    if [[ -d "$ADB_FIXTURE" ]]; then
        rm -r -- "$ADB_FIXTURE"
    fi
    echo "Verified cleanup: $ADB_PROFILE"
}
if [[ "${1:-}" == --cleanup ]]; then clean; exit; fi
[[ $# == 0 && ! -e "$ADB_FIXTURE" && -z "$(git --no-optional-locks status --porcelain)" ]]
[[ -z "$(docker ps -aq --filter "label=com.docker.compose.project=$name")" &&
   -z "$(docker volume ls -q --filter "label=com.docker.compose.project=$name")" &&
   -z "$(docker network ls -q --filter "label=com.docker.compose.project=$name")" ]]
mkdir -- "$ADB_FIXTURE"
printf '%s\n' "$name:$GITHUB_SHA" > "$ADB_FIXTURE/owner"
mkdir -- "$ADB_FIXTURE"/{mu,evidence,proxy}
chmod 755 "$ADB_FIXTURE/mu"
chmod 755 "$ADB_FIXTURE/proxy"
chmod 777 "$ADB_FIXTURE/evidence" # Only this owned root is mounted; mode-independent FPM uid.
cp scripts/ci/source-policy-fpm-observers.php "$ADB_FIXTURE/mu/adb-fixture.php"
chmod 644 "$ADB_FIXTURE/mu/adb-fixture.php"
root_password="$(openssl rand -hex 24)"
db_password="$(openssl rand -hex 24)"
export ADB_ADMIN_PASSWORD="$(openssl rand -hex 24)"
printf 'ADB_ROOT_PASSWORD=%s\nADB_DB_PASSWORD=%s\n' "$root_password" "$db_password" > "$ADB_FIXTURE/credentials"
if [[ "$ADB_PROFILE" == m ]]; then
    mkdir -- "$ADB_FIXTURE"/{server-tls,client-tls}
    openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj /CN=AcceptanceCA -keyout "$ADB_FIXTURE/ca.key" -out "$ADB_FIXTURE/server-tls/ca.crt" >/dev/null 2>&1
    openssl req -new -newkey rsa:2048 -nodes -subj /CN=db -keyout "$ADB_FIXTURE/server-tls/db.key" -out "$ADB_FIXTURE/db.csr" >/dev/null 2>&1
    printf 'subjectAltName=DNS:db\nextendedKeyUsage=serverAuth\n' > "$ADB_FIXTURE/db.ext"
    openssl x509 -req -in "$ADB_FIXTURE/db.csr" -CA "$ADB_FIXTURE/server-tls/ca.crt" -CAkey "$ADB_FIXTURE/ca.key" -CAcreateserial -days 1 -extfile "$ADB_FIXTURE/db.ext" -out "$ADB_FIXTURE/server-tls/db.crt" >/dev/null 2>&1
    cp "$ADB_FIXTURE/server-tls/ca.crt" "$ADB_FIXTURE/client-tls/ca.crt"
    printf 'openssl.cafile=/adb-tls/ca.crt\n' > "$ADB_FIXTURE/client-tls/ca.ini"
    chmod 755 "$ADB_FIXTURE/server-tls" "$ADB_FIXTURE/client-tls"
    chmod 644 "$ADB_FIXTURE/server-tls/"{ca.crt,db.crt,db.key} "$ADB_FIXTURE/client-tls/"*
fi
timeout 300s docker compose --env-file "$ADB_FIXTURE/credentials" "${files[@]}" pull --quiet
compose up --detach --no-build --pull never >/dev/null 2>&1
[[ -z "$(compose port proxy 80 2>/dev/null || true)" ]]
timeout 150s node scripts/ci/source-policy-fpm-http.mjs
