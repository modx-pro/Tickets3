# Source local CI defaults. Keys already present in the environment win.
_TICKETS_DEFAULTS="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/defaults.env"
if [ ! -f "${_TICKETS_DEFAULTS}" ]; then
    echo "Missing ${_TICKETS_DEFAULTS}" >&2
    return 1 2>/dev/null || exit 1
fi

while IFS= read -r _tickets3_line || [ -n "${_tickets3_line}" ]; do
    case "${_tickets3_line}" in
        ''|\#*) continue ;;
    esac
    _tickets3_key="${_tickets3_line%%=*}"
    _tickets3_val="${_tickets3_line#*=}"
    if [ -z "${_tickets3_key}" ] || [ "${_tickets3_key}" = "${_tickets3_line}" ]; then
        continue
    fi
    if [ -z "${!_tickets3_key+x}" ]; then
        export "${_tickets3_key}=${_tickets3_val}"
    fi
done < "${_TICKETS_DEFAULTS}"

: "${MODX_VERSION:?MODX_VERSION is empty}"
: "${MODX_DB_PASSWORD:?MODX_DB_PASSWORD is empty}"
: "${MODX_CMS_PASSWORD:?MODX_CMS_PASSWORD is empty}"
