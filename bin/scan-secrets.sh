#!/bin/sh
# Scans every commit for secrets, and refuses file types that could hold one.
# CI has no gitleaks, so it downloads a fixed version and checks its hash.
set -e
git log --all --format= --name-only --diff-filter=d | sort -u | sh .githooks/blocked-files.sh
if ! command -v gitleaks >/dev/null; then
  folder=$(mktemp -d)
  curl -sSfL -o "$folder/gitleaks.tar.gz" https://github.com/gitleaks/gitleaks/releases/download/v8.30.1/gitleaks_8.30.1_linux_x64.tar.gz
  echo "551f6fc83ea457d62a0d98237cbad105af8d557003051f41f3e7ca7b3f2470eb  $folder/gitleaks.tar.gz" | sha256sum -c -
  tar xzf "$folder/gitleaks.tar.gz" -C "$folder" gitleaks
  PATH="$folder:$PATH"
fi
gitleaks git --redact --no-banner --log-opts=--all .
