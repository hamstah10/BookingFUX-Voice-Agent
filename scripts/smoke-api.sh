#!/usr/bin/env bash
set -euo pipefail
API_URL="${API_URL:-http://127.0.0.1:8081}"
TENANT="${TENANT:-demo-tenant}"
SECRET="${APP_TENANT_TOKEN_SECRET:-change-me}"
APP_WEBHOOK_SECRET="${APP_WEBHOOK_SECRET:-change-me}"
EXPIRY=$(( $(date +%s) + 300 ))
SIGNATURE=$(printf '%s' "$TENANT.$EXPIRY" | openssl dgst -sha256 -hmac "$SECRET" -binary | base64 | tr '+/' '-_' | tr -d '=\n')
TOKEN="$TENANT.$EXPIRY.$SIGNATURE"
AUTH=(-H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json')
test "$(curl -sS -o /dev/null -w '%{http_code}' "$API_URL/api/health")" = 200
test "$(curl -sS -o /dev/null -w '%{http_code}' "$API_URL/api/realtime/config")" = 200
test "$(curl -sS -o /dev/null -w '%{http_code}' "$API_URL/api/telephony/status")" = 200
test "$(curl -sS -o /dev/null -w '%{http_code}' "$API_URL/api/demo/customers")" = 200
test "$(curl -sS -o /dev/null -w '%{http_code}' "$API_URL/api/demo/vehicles")" = 200
test "$(curl -sS -o /dev/null -w '%{http_code}' "$API_URL/api/demo/appointments?date=$(date +%F)")" = 200
test "$(curl -sS -o /dev/null -w '%{http_code}' "$API_URL/api/voice/tools")" = 200
test "$(curl -sS -o /dev/null -w '%{http_code}' -X POST "$API_URL/api/voice/tools/get_services" -H 'Content-Type: application/json' -d '{}')" = 401
test "$(curl -sS -o /dev/null -w '%{http_code}' -X POST "$API_URL/api/voice/tools/get_business_information" "${AUTH[@]}" -d '{}')" = 200
test "$(curl -sS -o /dev/null -w '%{http_code}' -X POST "$API_URL/api/voice/tools/get_opening_hours" "${AUTH[@]}" -d '{}')" = 200
test "$(curl -sS -o /dev/null -w '%{http_code}' -X POST "$API_URL/api/voice/tools/transfer_call" "${AUTH[@]}" -d '{"destination":"service"}')" = 202
test "$(curl -sS -o /dev/null -w '%{http_code}' -X POST "$API_URL/api/voice/tools/check_availability" "${AUTH[@]}" -d '{"service":"Inspektion","date":"2026-12-29"}')" = 200
test "$(curl -sS -o /dev/null -w '%{http_code}' "$API_URL/api/appointments?date=2026-12-29" "${AUTH[@]}")" = 200
test "$(curl -sS -o /dev/null -w '%{http_code}' "$API_URL/api/callback-requests?status=open" "${AUTH[@]}")" = 200
test "$(curl -sS -o /dev/null -w '%{http_code}' "$API_URL/api/service-requests?status=open" "${AUTH[@]}")" = 200
test "$(curl -sS -o /dev/null -w '%{http_code}' "$API_URL/api/call-summaries" "${AUTH[@]}")" = 200
test "$(curl -sS -o /dev/null -w '%{http_code}' -X POST "$API_URL/api/voice/tools/update_customer" "${AUTH[@]}" -d '{"customer_id":"demo-customer-anna","email":"anna.smoke@example.test"}')" = 200
test "$(curl -sS -o /dev/null -w '%{http_code}' -X POST "$API_URL/api/voice/tools/create_service_request" "${AUTH[@]}" -d '{"description":"Smoke test service request","customer_id":"demo-customer-anna"}')" = 201
WEBHOOK_BODY='{"event":"call.started","provider_call_id":"smoke"}'
WEBHOOK_ID="smoke-$(date +%s%N)"
WEBHOOK_SIG=$(printf '%s' "$WEBHOOK_BODY" | openssl dgst -sha256 -hmac "$APP_WEBHOOK_SECRET" | awk '{print $2}')
WEBHOOK_AUTH=(-H "Authorization: Bearer $TOKEN" -H "X-Webhook-Event-Id: $WEBHOOK_ID" -H "X-Webhook-Signature: $WEBHOOK_SIG" -H 'Content-Type: application/json')
test "$(curl -sS -o /dev/null -w '%{http_code}' -X POST "$API_URL/api/telephony/webhooks/test" "${WEBHOOK_AUTH[@]}" -d "$WEBHOOK_BODY")" = 202
test "$(curl -sS -o /dev/null -w '%{http_code}' -X POST "$API_URL/api/telephony/webhooks/test" "${WEBHOOK_AUTH[@]}" -d "$WEBHOOK_BODY")" = 200
BAD_WEBHOOK_AUTH=(-H "Authorization: Bearer $TOKEN" -H "X-Webhook-Event-Id: ${WEBHOOK_ID}-bad" -H 'X-Webhook-Signature: invalid' -H 'Content-Type: application/json')
test "$(curl -sS -o /dev/null -w '%{http_code}' -X POST "$API_URL/api/telephony/webhooks/test" "${BAD_WEBHOOK_AUTH[@]}" -d "$WEBHOOK_BODY")" = 401
echo "BookingFUX API smoke test passed"
