#!/usr/bin/env bash
set -uo pipefail

BASE_URL="${POLAR_API_BASE_URL:-http://127.0.0.1:8000/api/v1}"
LOGIN_EMAIL="${POLAR_TEST_EMAIL:-}"
LOGIN_PASSWORD="${POLAR_TEST_PASSWORD:-}"
TEST_ROLE="${POLAR_TEST_ROLE:-}"
TIMEOUT="${POLAR_TEST_TIMEOUT:-15}"

PASSED=0
FAILED=0
SKIPPED=0
TOKEN=""

export POLAR_TEST_EMAIL="$LOGIN_EMAIL"
export POLAR_TEST_PASSWORD="$LOGIN_PASSWORD"

if ! command -v curl >/dev/null 2>&1; then
    echo "ERROR: curl tidak tersedia."
    exit 1
fi

if ! command -v php >/dev/null 2>&1; then
    echo "ERROR: php tidak tersedia."
    exit 1
fi

print_header() {
    printf '\nPOLAR API smoke test\n'
    printf 'Base URL: %s\n' "$BASE_URL"
    printf 'Credential: %s\n\n' "${LOGIN_EMAIL:-not provided}"
}

request_test() {
    local name="$1"
    local method="$2"
    local path="$3"
    local auth="$4"
    local body="${5:-}"
    local accepted_statuses="${6:-}"
    local response status json_success

    local curl_args=(--silent --show-error --max-time "$TIMEOUT" --request "$method" "${BASE_URL}${path}" --header 'Accept: application/json')

    if [[ "$auth" == "yes" ]]; then
        if [[ -z "$TOKEN" ]]; then
            printf 'SKIP  %-42s LOGIN REQUIRED\n' "$name"
            ((SKIPPED++))
            return
        fi
        curl_args+=(--header "Authorization: Bearer $TOKEN")
    fi

    if [[ -n "$body" ]]; then
        curl_args+=(--header 'Content-Type: application/json' --data "$body")
    fi

    response=$(curl "${curl_args[@]}" --write-out '\n__HTTP_STATUS__=%{http_code}')
    status=${response##*$'\n'}
    status=${status#__HTTP_STATUS__=}
    response=${response%$'\n'__HTTP_STATUS__=*}

    json_success=$(printf '%s' "$response" | php -r '$d=json_decode(stream_get_contents(STDIN)); echo $d && isset($d->success) ? (($d->success === true) ? "true" : "false") : "none";' 2>/dev/null || printf 'none')

    local result="FAIL"
    if [[ -n "$accepted_statuses" && ",${accepted_statuses}," == *",${status},"* ]]; then
        result="PASS"
    elif [[ -z "$accepted_statuses" && "$status" =~ ^[23] ]]; then
        result="PASS"
    fi

    if [[ "$result" == "PASS" ]]; then
        printf 'PASS  %-42s HTTP %-3s JSON success=%s\n' "$name" "$status" "$json_success"
        ((PASSED++))
    else
        printf 'FAIL  %-42s HTTP %-3s JSON success=%s\n' "$name" "$status" "$json_success"
        if [[ -n "$response" ]]; then
            printf '      %s\n' "$(printf '%s' "$response" | php -r '$d=json_decode(stream_get_contents(STDIN)); echo $d ? mb_substr(json_encode($d, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE), 0, 220) : "invalid response";' 2>/dev/null)"
        fi
        ((FAILED++))
    fi
}

print_header

if [[ -n "$LOGIN_EMAIL" && -n "$LOGIN_PASSWORD" ]]; then
    login_payload=$(php -r 'echo json_encode(["email"=>getenv("POLAR_TEST_EMAIL"),"password"=>getenv("POLAR_TEST_PASSWORD"),"device_name"=>"api-smoke-test"]);')
    login_status=$(curl --silent --show-error --max-time "$TIMEOUT" --output /tmp/polar-api-login.json --write-out '%{http_code}' --request POST "${BASE_URL}/auth/login" \
        --header 'Accept: application/json' \
        --header 'Content-Type: application/json' \
        --data "$login_payload")

    login_response=$(cat /tmp/polar-api-login.json)
    TOKEN=$(printf '%s' "$login_response" | php -r '$d=json_decode(stream_get_contents(STDIN)); echo $d->data->token ?? "";' 2>/dev/null || true)

    if [[ "$login_status" == "200" && -n "$TOKEN" ]]; then
        printf 'PASS  %-42s HTTP 200 JSON success=true\n' "POST auth/login"
        ((PASSED++))
    else
        printf 'FAIL  %-42s HTTP %-3s JSON success=false\n' "POST auth/login" "$login_status"
        printf '      Periksa POLAR_TEST_EMAIL/POLAR_TEST_PASSWORD dan status akun.\n'
        ((FAILED++))
    fi
else
    printf 'SKIP  %-42s Set POLAR_TEST_EMAIL/POLAR_TEST_PASSWORD\n' "POST auth/login"
    ((SKIPPED++))
fi

# Safe read-only smoke tests.
request_test 'GET auth/me' 'GET' '/auth/me' yes '' '200,401'
request_test 'GET notifications' 'GET' '/notifications' yes '' '200'
request_test 'GET notification unread count' 'GET' '/notifications/unread-count' yes '' '200'
request_test 'GET chat conversations' 'GET' '/chat/conversations' yes '' '200'
request_test 'GET chat unread count' 'GET' '/chat/unread-count' yes '' '200'
request_test 'GET marketplace services' 'GET' '/marketplace/services?page=1&per_page=15' yes '' '200'
request_test 'GET marketplace orders' 'GET' '/marketplace/orders?page=1&per_page=15' yes '' '200'

case "${TEST_ROLE^^}" in
    STUDENT)
        request_test 'GET student dashboard' 'GET' '/student/dashboard' yes '' '200,403'
        request_test 'GET student profile' 'GET' '/student/profile' yes '' '200,403'
        request_test 'GET student jobs' 'GET' '/student/jobs?page=1&per_page=15' yes '' '200,403'
        request_test 'GET student orders' 'GET' '/student/orders?page=1&per_page=15' yes '' '200,403'
        ;;
    CLIENT)
        request_test 'GET client dashboard' 'GET' '/client/dashboard' yes '' '200,403'
        request_test 'GET client profile' 'GET' '/client/profile' yes '' '200,403'
        request_test 'GET client orders' 'GET' '/client/orders?page=1&per_page=15' yes '' '200,403'
        ;;
    COMPANY)
        request_test 'GET company dashboard' 'GET' '/company/dashboard' yes '' '200,403'
        request_test 'GET company profile' 'GET' '/company/profile' yes '' '200,403'
        request_test 'GET company jobs' 'GET' '/company/jobs?page=1&per_page=15' yes '' '200,403'
        ;;
    ADMIN)
        request_test 'GET admin dashboard' 'GET' '/admin/dashboard' yes '' '200,403'
        request_test 'GET admin users' 'GET' '/admin/users?page=1&per_page=15' yes '' '200,403'
        ;;
    *)
        printf 'SKIP  Role-specific tests - set POLAR_TEST_ROLE\n'
        ((SKIPPED+=5))
        ;;
esac

# Revoke only the token used by this test.
if [[ -n "$TOKEN" ]]; then
    request_test 'POST auth/logout' 'POST' '/auth/logout' yes '' '200,401'
fi

printf '\nSummary: passed=%d failed=%d skipped=%d\n' "$PASSED" "$FAILED" "$SKIPPED"
rm -f /tmp/polar-api-login.json

if [[ "$FAILED" -gt 0 ]]; then
    exit 1
fi

exit 0
