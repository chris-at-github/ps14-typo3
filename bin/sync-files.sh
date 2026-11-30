#!/usr/bin/env bash
#
# Synchronises fileadmin between the environments on the KIST server. rsync runs
# on the server itself (all environments share one webhosting account), the files
# never pass the local machine. The target becomes a copy of the source: files
# that only exist in the target are deleted. Generated folders (_processed_,
# _temp_) are neither copied nor deleted.
#
# Allowed directions:
#   production     -> staging-v14     (until the go-live: v12 data for staging)
#   production     -> production-v14  (go-live: v12 data for the new production)
#   production-v14 -> staging-v14     (after the go-live)
#
# Usage, locally (SSH key from the agent of DDEV, see `ddev auth ssh`):
#   ddev exec bin/sync-files.sh <source> <target>            # dry run, changes nothing
#   ddev exec bin/sync-files.sh <source> <target> --execute  # sync after a confirmation
#   ddev exec bin/sync-files.sh <source> <target> --execute --yes
# or on the server, from any deployed release (no SSH needed):
#   cd ~/public_html/staging-v14/current && bin/sync-files.sh <source> <target> [--execute]
#
# The script runs rsync directly when it finds an environment in the home
# directory (server), otherwise over SSH. SYNC_MODE=local|ssh overrides this.
# Environment for SSH: SYNC_SSH (default kistae@kist-escherich.com), SYNC_SSH_PORT (222).

set -euo pipefail

SSH_TARGET="${SYNC_SSH:-kistae@kist-escherich.com}"
SSH_PORT="${SYNC_SSH_PORT:-222}"

# Project root and fileadmin of each environment, relative to the home directory
declare -A ROOTS=(
    [production]='public_html/production'
    [production-v14]='public_html/production-v14'
    [staging-v14]='public_html/staging-v14'
)
declare -A FILEADMINS=(
    [production]='public_html/production/fileadmin'
    [production-v14]='public_html/production-v14/shared/public/fileadmin'
    [staging-v14]='public_html/staging-v14/shared/public/fileadmin'
)
ALLOWED=(
    'production:staging-v14'
    'production:production-v14'
    'production-v14:staging-v14'
)

usage() {
    sed -n '2,24p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'
    exit "${1:-0}"
}

fail() {
    echo "Error: $*" >&2
    exit 1
}

[[ $# -ge 2 ]] || usage 1

source_env="$1"
target_env="$2"
shift 2

execute=0
confirmed=0

for option in "$@"; do
    case "$option" in
        --execute) execute=1 ;;
        --yes) confirmed=1 ;;
        -h | --help) usage ;;
        *) fail "unknown option ${option}" ;;
    esac
done

allowed=0

for pair in "${ALLOWED[@]}"; do
    [[ "$pair" == "${source_env}:${target_env}" ]] && allowed=1
done

[[ $allowed -eq 1 ]] || fail "direction ${source_env} -> ${target_env} is not allowed (see --help)"

source_dir="${FILEADMINS[$source_env]}"
target_root="${ROOTS[$target_env]}"
target_dir="${FILEADMINS[$target_env]}"

mode="${SYNC_MODE:-}"

if [[ -z "$mode" ]]; then
    mode='ssh'

    for env in "${!ROOTS[@]}"; do
        [[ -d "${HOME}/${ROOTS[$env]}" ]] && mode='local'
    done
fi

[[ "$mode" == 'local' || "$mode" == 'ssh' ]] || fail "SYNC_MODE must be local or ssh"

# Runs a command on the server: directly when the script runs there, otherwise over SSH
ssh_run() {
    if [[ "$mode" == 'local' ]]; then
        bash -c "$*"
    else
        ssh -p "$SSH_PORT" -o BatchMode=yes "$SSH_TARGET" "$@"
    fi
}

echo "==> Mode: ${mode}$([[ "$mode" == 'ssh' ]] && echo " (${SSH_TARGET}, port ${SSH_PORT})")"

# The target project must exist (first deploy done), its fileadmin is created if missing
ssh_run "test -d ~/${source_dir}" || fail "source ~/${source_dir} does not exist"
ssh_run "test -d ~/${target_root}" || fail "target ~/${target_root} does not exist yet, deploy it first"

rsync_options=(-a --delete --exclude=_processed_/ --exclude=_temp_/ --info=stats2)

if [[ $execute -eq 0 ]]; then
    echo "==> Dry run ${source_env} -> ${target_env} (nothing is changed), files to delete in the target:"
    ssh_run "mkdir -p ~/${target_dir} && rsync ${rsync_options[*]} --dry-run --info=del ~/${source_dir}/ ~/${target_dir}/"
    echo "==> Run again with --execute to synchronise"
    exit 0
fi

if [[ $confirmed -eq 0 ]]; then
    read -r -p "Replace fileadmin of ${target_env} with the one of ${source_env} (files only in the target are deleted)? [y/N] " answer
    [[ "$answer" == 'y' || "$answer" == 'Y' ]] || fail 'aborted'
fi

echo "==> Synchronising ${source_env} -> ${target_env}"
ssh_run "mkdir -p ~/${target_dir} && rsync ${rsync_options[*]} ~/${source_dir}/ ~/${target_dir}/"
echo "==> Done. Files and database belong together: import the matching database dump into ${target_env}."
