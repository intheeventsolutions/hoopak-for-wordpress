#!/bin/sh
# Reads file names on stdin and fails if any is a kind that could hold a
# secret, even one added with "git add --force". CI runs it on every file too.
found=$(grep -Ei '(^|/)(\.env[^/]*|[^/]+\.env|[^/]+\.(pem|key|p12|pfx|crt|cer|jks|keystore|sql|sqlite|dump|bak|log|zip)|id_(rsa|ed25519)[^/]*|\.npmrc|\.netrc|auth\.json|credentials[^/]*|secrets[^/]*|wp-config\.php|\.wp-env\.override\.json)$' || true)
if [ -n "$found" ]; then
  echo "Refused: these files may hold secrets and must never be in this public repository:" >&2
  echo "$found" >&2
  exit 1
fi
