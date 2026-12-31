#!/usr/bin/env bash
# Builds dist/castellers-api-<version>.zip with only the files WordPress needs
# (no docs, tests or dev files). Requires: zip.
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
name="castellers-api"
version="$(grep -m1 '^ \* Version:' "$root/castellers-api.php" | awk '{print $3}')"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

mkdir -p "$tmp/$name" "$root/dist"
cd "$root"
cp -r castellers-api.php uninstall.php readme.txt LICENSE includes public admin languages "$tmp/$name/"

out="$root/dist/${name}-${version}.zip"
rm -f "$out"
(cd "$tmp" && zip -rq "$out" "$name" -x '*.DS_Store')
echo "Built $out"
