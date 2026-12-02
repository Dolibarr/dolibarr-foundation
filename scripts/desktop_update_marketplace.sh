#!/bin/bash
#
# Update the production of the Dolibarr foundation repository by running a "git pull"
# with the user "dolibarr" into ~/asso.dolibarr.org/dolibarr_foundation (home of the user "dolibarr").
# This script is a wrapper of the Ansible playbook desktop_update_marketplace.yml (same directory).
#

SCRIPT_DIR=$(cd "$(dirname "$0")" && pwd)
PLAYBOOK="$SCRIPT_DIR/desktop_update_marketplace.yml"

TARGET_HOST=""
REMOTE_USER=""
DRY_RUN=0
ASSUME_YES=0
EXTRA_ARGS=()

usage() {
	echo "Usage: $0 [-u sshuser] [-n] [-y] [-h] host [-- ansible-playbook options]"
	echo
	echo "Update the production by running a 'git pull' with the user 'dolibarr' into the directory"
	echo "asso.dolibarr.org/dolibarr_foundation of the home of the user 'dolibarr' on the target host."
	echo "Before the pull, a 'chmod -R u+w' is done as root on this directory, that is read-only by default."
	echo
	echo "  host        Target host to update (mandatory)"
	echo "  -u sshuser  SSH user used to connect (default: the one of your ssh config)."
	echo "              It must be root or be allowed to become root and 'dolibarr' with sudo."
	echo "  -n          Dry run: show the commits that would be pulled, without pulling them"
	echo "              (the 'chmod -R u+w' is still done, since the 'git fetch' needs to write into .git)"
	echo "  -y          Do not ask for confirmation"
	echo "  -h          Show this help"
	echo
	echo "Examples:"
	echo "  $0 -n myname.mydomain.com"
	echo "  $0 -u root myname.mydomain.com"
	echo "  $0 -u root -y myname.mydomain.com"
	echo "  $0 myname.mydomain.com -- -K -v      (ask the sudo password and run in verbose mode)"
}

while [ $# -gt 0 ]; do
	case "$1" in
		-u)
			if [ -z "$2" ]; then
				echo "Error: Option $1 requires a value"
				usage
				exit 1
			fi
			REMOTE_USER="$2"
			shift 2
			;;
		-n)
			DRY_RUN=1
			shift
			;;
		-y)
			ASSUME_YES=1
			shift
			;;
		-h|--help)
			usage
			exit 0
			;;
		--)
			shift
			EXTRA_ARGS+=("$@")
			break
			;;
		-*)
			echo "Error: Unknown option $1"
			usage
			exit 1
			;;
		*)
			if [ -n "$TARGET_HOST" ]; then
				echo "Error: Only one host can be provided ($TARGET_HOST, $1)"
				usage
				exit 1
			fi
			TARGET_HOST="$1"
			shift
			;;
	esac
done

if [ -z "$TARGET_HOST" ]; then
	echo "Error: The target host is mandatory"
	usage
	exit 1
fi

if ! command -v ansible-playbook >/dev/null 2>&1; then
	echo "Error: ansible-playbook not found. Install Ansible first (for example: apt install ansible)."
	exit 1
fi

if [ ! -f "$PLAYBOOK" ]; then
	echo "Error: Playbook $PLAYBOOK not found."
	exit 1
fi

# The trailing comma makes ansible use the host name as an inline inventory
ANSIBLE_ARGS=(-i "$TARGET_HOST," "$PLAYBOOK")
if [ -n "$REMOTE_USER" ]; then
	ANSIBLE_ARGS+=(-u "$REMOTE_USER")
fi
if [ "$DRY_RUN" = "1" ]; then
	ANSIBLE_ARGS+=(--check)
fi

echo "----- Update production of dolibarr_foundation on $TARGET_HOST -----"

if [ "$DRY_RUN" = "0" ] && [ "$ASSUME_YES" = "0" ]; then
	read -r -p "Run a git pull on the production $TARGET_HOST ? [y/N] " ANSWER
	case "$ANSWER" in
		y|Y|yes|YES)
			;;
		*)
			echo "Canceled."
			exit 0
			;;
	esac
fi

# Pipelining avoids the temporary file permission problems when becoming an unprivileged user
export ANSIBLE_PIPELINING="${ANSIBLE_PIPELINING:-True}"
export ANSIBLE_CALLBACK_RESULT_FORMAT="${ANSIBLE_CALLBACK_RESULT_FORMAT:-yaml}"

ansible-playbook "${ANSIBLE_ARGS[@]}" "${EXTRA_ARGS[@]}"
exit $?
