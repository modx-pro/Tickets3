# Source local CI defaults. Keys already present in the environment win.
_TICKETS_DEFAULTS="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/defaults.env"
if [ ! -f "${_TICKETS_DEFAULTS}" ]; then
    echo "Missing ${_TICKETS_DEFAULTS}" >&2
    return 1 2>/dev/null || exit 1
fi

while IFS= read -r _tickets_line || [ -n "${_tickets_line}" ]; do
    case "${_tickets_line}" in
        ''|\#*) continue ;;
    esac
    _tickets_key="${_tickets_line%%=*}"
    _tickets_val="${_tickets_line#*=}"
    if [ -z "${_tickets_key}" ] || [ "${_tickets_key}" = "${_tickets_line}" ]; then
        continue
    fi
    if [ -z "${!_tickets_key+x}" ]; then
        export "${_tickets_key}=${_tickets_val}"
    fi
done < "${_TICKETS_DEFAULTS}"

: "${MODX_VERSION:?MODX_VERSION is empty}"
: "${MODX_DB_PASSWORD:?MODX_DB_PASSWORD is empty}"
: "${MODX_CMS_PASSWORD:?MODX_CMS_PASSWORD is empty}"
