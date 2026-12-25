#!/usr/bin/env bash
# Local equivalent of .github/workflows/modx3.yml (MODX 3 spike job).
set -euo pipefail

REPO="$(cd "$(dirname "$0")/../.." && pwd)"
NETWORK=modx3tkt-net
MYSQL_CTR=modx3tkt-mysql
IMAGE=tickets-local-ci-php:8.2

cd "${REPO}"

# Load defaults (overridable via environment).
if [ -f _build/local-ci/defaults.env ]; then
    set -a
    # shellcheck disable=SC1091
    . _build/local-ci/defaults.env
    set +a
fi

MODX_VERSION="${MODX_VERSION:-3.2.4}"
MODX_DB_PASSWORD="${MODX_DB_PASSWORD:-root}"
MODX_CMS_PASSWORD="${MODX_CMS_PASSWORD:-AdminAdmin1}"

echo "== PHP lint + unit tests (host) =="
# Lint must fail the step on syntax errors (no masking).
find core/components/tickets -name '*.php' -not -path '*/vendor/*' -not -path '*/tests/tmp/*' -print0 \
    | xargs -0 -n1 php -l >/dev/null
(cd core/components/tickets && composer install --no-interaction --prefer-dist && composer test)
php _build/concat-frontend-js.php --check

echo "== Docker image ${IMAGE} =="
docker build -q -t "${IMAGE}" _build/local-ci

docker network create "${NETWORK}" >/dev/null 2>&1 || true
docker rm -f "${MYSQL_CTR}" >/dev/null 2>&1 || true
echo "== MySQL 8.0 =="
docker run -d --rm --name "${MYSQL_CTR}" --network "${NETWORK}" \
    -e MYSQL_ROOT_PASSWORD="${MODX_DB_PASSWORD}" -e MYSQL_DATABASE=modx \
    mysql:8.0 >/dev/null
for i in $(seq 1 30); do
    if docker exec "${MYSQL_CTR}" mysqladmin ping -h127.0.0.1 -uroot -p"${MODX_DB_PASSWORD}" >/dev/null 2>&1; then
        break
    fi
    sleep 2
    if [ "$i" = 30 ]; then
        echo "MySQL did not become ready" >&2
        exit 1
    fi
done

cleanup() {
    docker rm -f "${MYSQL_CTR}" >/dev/null 2>&1 || true
}
trap cleanup EXIT

echo "== MODX 3 in-container CI =="
docker run --rm --network "${NETWORK}" \
    -v "${REPO}:/work" \
    -e DB_HOST="${MYSQL_CTR}" \
    -e MODX_DB_PASSWORD="${MODX_DB_PASSWORD}" \
    -e MODX_CMS_PASSWORD="${MODX_CMS_PASSWORD}" \
    -e MODX_GIT_REF="${MODX_GIT_REF:-}" \
    -e MODX_VERSION="${MODX_VERSION}" \
    "${IMAGE}" \
    bash _build/local-ci/in-container.sh

echo "LOCAL_CI_ALL_OK"
