#!/usr/bin/env bash
set -Eeuo pipefail
shopt -s inherit_errexit
umask 077
export LC_ALL=C
stage=job-identity
trap 'printf "Owned lifecycle stopped at %s\n" "$stage" >&2' ERR
candidate=cb3a16fa7ad1fc7b211e23eb6a209ab44967b6c8
baseline=d73077e5ca9f37a705422e3e25ecf3a3414d2c77
branch=refs/heads/test/0.1.101-owned-lifecycle-cb3a16f
repo=NichlasB/alynt-drime-backups-dashboard
[[ "${GITHUB_ACTIONS:-}" == true && "${RUNNER_ENVIRONMENT:-}" == github-hosted &&
   "${GITHUB_REPOSITORY:-}" == "$repo" && "${GITHUB_REF:-}" == "$branch" &&
   "${GITHUB_WORKFLOW_REF:-}" == "$repo/.github/workflows/ci.yml@$branch" &&
   "${GITHUB_ACTOR:-}" == NichlasB && "${GITHUB_EVENT_NAME:-}" == workflow_dispatch &&
   "${GITHUB_RUN_ATTEMPT:-}" == 1 && "${GITHUB_RUN_ID:-}" =~ ^[0-9]+$ &&
   "${GITHUB_SHA:-}" == "$(git rev-parse HEAD)" && "$(git rev-parse HEAD^)" == "$candidate" ]]
[[ -z "${DOCKER_HOST:-}" && -z "${DOCKER_CONTEXT:-}" &&
   "$(docker context inspect --format '{{.Endpoints.docker.Host}}')" == unix:///var/run/docker.sock ]]
[[ "$(realpath -e -- "$RUNNER_TEMP")" == "$RUNNER_TEMP" &&
   "$(realpath -e -- "$GITHUB_WORKSPACE")" == "$GITHUB_WORKSPACE" && "$PWD" == "$GITHUB_WORKSPACE" ]]
name="adb-0178-lifecycle-$GITHUB_RUN_ID"
root="$RUNNER_TEMP/$name"
owner="$name:$GITHUB_SHA"
config="$GITHUB_WORKSPACE/scripts/ci/owned-lifecycle.yml"
compose() { docker compose --project-name "$name" --env-file "$root/credentials" -f "$config" "$@"; }
absent() {
    local containers volumes networks
    containers=$(docker ps -aq --filter "label=com.docker.compose.project=$name")
    volumes=$(docker volume ls -q --filter "label=com.docker.compose.project=$name")
    networks=$(docker network ls -q --filter "label=com.docker.compose.project=$name")
    [[ -z "$containers$volumes$networks" ]]
}
clean() {
    stage=reconcile-owned-resources
    [[ ! -L "$root" ]]
    if [[ -e "$root" ]]; then
        [[ -d "$root" && "$(realpath -e -- "$root")" == "$root" &&
           -f "$root/owner" && ! -L "$root/owner" && "$(cat "$root/owner")" == "$owner" ]]
        if [[ -e "$root/credentials" ]]; then
            [[ -f "$root/credentials" && ! -L "$root/credentials" ]]
            timeout 30s docker compose --project-name "$name" --env-file "$root/credentials" -f "$config" down --volumes --timeout 5 >/dev/null 2>&1
        fi
    fi
    absent
    if [[ -d "$root" ]]; then
        rm -r -- "$root"
    fi
    [[ ! -e "$root" ]]
    printf 'Verified cleanup: private containers, volumes and fixture directory absent\n'
}
if [[ "${1:-}" == --cleanup && $# -eq 1 ]]; then clean; exit; fi
[[ $# -eq 0 ]]
stage=exact-source-preflight
diff_paths=$(git diff --name-only "$candidate" HEAD)
[[ "$diff_paths" == $'.github/workflows/ci.yml\nscripts/ci/owned-lifecycle.php\nscripts/ci/owned-lifecycle.sh\nscripts/ci/owned-lifecycle.yml' ]]
[[ -z "$(git --no-optional-locks status --porcelain --untracked-files=no)" ]]
for item in ".lifecycle-candidate:$candidate" ".lifecycle-baseline:$baseline"; do
    path="$GITHUB_WORKSPACE/${item%%:*}"
    [[ "$(realpath -e -- "$path")" == "$path" &&
       "$(git -C "$path" rev-parse HEAD)" == "${item#*:}" &&
       -z "$(git -C "$path" --no-optional-locks status --porcelain)" ]]
    listing=$(git -C "$path" ls-tree -r HEAD -- includes languages alynt-drime-backups-dashboard.php uninstall.php readme.txt)
    [[ -n "$listing" ]]
    if grep -qv '^100644 blob ' <<<"$listing"; then false; fi
done
stage=allocate-owned-fixture
[[ ! -e "$root" && ! -L "$root" ]]
absent
mkdir -- "$root"
printf '%s\n' "$owner" >"$root/owner"
printf 'ADB_ROOT_PASSWORD=%s\nADB_DB_PASSWORD=%s\n' "$(openssl rand -hex 24)" "$(openssl rand -hex 24)" >"$root/credentials"
export ADB_FIXTURE_ADMIN_PASSWORD
ADB_FIXTURE_ADMIN_PASSWORD=$(openssl rand -hex 24)
stage=acquire-fixed-images
timeout 200s docker compose --project-name "$name" --env-file "$root/credentials" -f "$config" pull --quiet
stage=start-networkless-containers
timeout 45s docker compose --project-name "$name" --env-file "$root/credentials" -f "$config" up --detach --no-build --pull never >/dev/null 2>&1
for service in db wordpress; do
    id=$(compose ps -q "$service")
    [[ "$id" =~ ^[0-9a-f]{64}$ &&
       "$(docker inspect --format '{{.HostConfig.NetworkMode}}' "$id")" == none &&
       -z "$(docker port "$id")" ]]
done
stage=wordpress-and-database-readiness
ready=false
for ((i=0;i<20;i++)); do
    if timeout 4s docker compose --project-name "$name" --env-file "$root/credentials" -f "$config" exec -T db sh -ec \
        'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mariadb --protocol=socket -uroot -NB -e "SELECT 1"' >/dev/null 2>&1 &&
       compose exec -T wordpress test -s /var/www/html/wp-config.php; then
        ready=true
        break
    fi
    sleep 1
done
[[ "$ready" == true ]]

stage_source() {
    local source="$1"
    stage="stage-$source"
    [[ "$source" == candidate || "$source" == baseline ]]
    compose exec -T wordpress sh -ec '
        source="/adb-$1"
        target="/var/www/html/wp-content/plugins/alynt-drime-backups-dashboard"
        [ -d /var/www/html/wp-content/plugins ] && [ ! -L /var/www/html/wp-content/plugins ] &&
        [ ! -L "$target" ]
        mkdir -p "$target"
        for item in includes languages alynt-drime-backups-dashboard.php uninstall.php readme.txt; do
            cp -R -- "$source/$item" "$target/"
            diff -qr --no-dereference "$source/$item" "$target/$item"
        done
    ' sh "$source" >/dev/null
}

call_wp() {
    local prefix="$1" version="$2" action="$3" reply
    stage="$prefix$action"
    reply=$(timeout 25s docker compose --project-name "$name" --env-file "$root/credentials" -f "$config" exec -T \
        -e "WORDPRESS_TABLE_PREFIX=$prefix" -e ADB_FIXTURE_ADMIN_PASSWORD wordpress php \
        -d display_errors=0 -d log_errors=0 -d memory_limit=128M /adb-lifecycle.php "$prefix" "$version" "$action") || return
    case "$action" in
        setup|activate) [[ "$reply" == ADB-LIFECYCLE:ok ]] || return 1 ;;
        seed|verify) [[ "$reply" =~ ^ADB-LIFECYCLE:[0-9a-f]{64}:[0-9a-f]{64}$ ]] || return 1 ;;
        deactivate|default-uninstall) [[ "$reply" =~ ^ADB-LIFECYCLE:[0-9a-f]{64}:-$ ]] || return 1 ;;
        *) return 1 ;;
    esac
    printf 'Verified %s\n' "$stage" >&2
    printf '%s\n' "$reply"
}

# Start from an empty plugin target so the baseline cannot inherit candidate-only files.
stage_source baseline
call_wp adb_upgrade_ 0.1.100 setup
call_wp adb_upgrade_ 0.1.100 activate
before=$(call_wp adb_upgrade_ 0.1.100 seed)
stage_source candidate
after=$(call_wp adb_upgrade_ 0.1.101 verify)
stage=upgrade-data-and-schedule-preservation
[[ "$before" == "$after" ]]
upgrade_off=$(call_wp adb_upgrade_ 0.1.101 deactivate)
upgrade_uninstalled=$(call_wp adb_upgrade_ 0.1.101 default-uninstall)
stage=upgrade-data-preservation-after-uninstall
[[ "$upgrade_off" == "${before%:*}:-" && "$upgrade_uninstalled" == "$upgrade_off" ]]

# The WordPress uninstall callback preserves the exact candidate source for the fresh prefix.
stage_source candidate
call_wp adb_fresh_ 0.1.101 setup
call_wp adb_fresh_ 0.1.101 activate
fresh=$(call_wp adb_fresh_ 0.1.101 seed)
fresh_off=$(call_wp adb_fresh_ 0.1.101 deactivate)
fresh_uninstalled=$(call_wp adb_fresh_ 0.1.101 default-uninstall)
stage=fresh-data-preservation
[[ "$fresh_off" == "${fresh%:*}:-" && "$fresh_uninstalled" == "$fresh_off" ]]
printf 'Lifecycle smoke passed: exact 0.1.101 source; fresh and 0.1.100 update; data preservation verified\n'
