#!/usr/bin/env bash
#
# Download and unpack the newest stable Joomla full package of a release line.
#
# Usage: build/download-joomla.sh <line> <dest-dir>
#   <line>  a version prefix: "5", "6", "5.4", "6.0.1", ...
# Needs git, curl and unzip. Prints the resolved Joomla version on the last
# line of stdout.
#
# The versions come from the tags of github.com/joomla/joomla-cms. Not every
# tag has a release package, so the newest tags are tried in turn until one
# has a "Joomla_<version>-Stable-Full_Package.zip".

set -euo pipefail

LINE="${1:?release line, e.g. 5}"
DEST="${2:?destination directory}"
REPO="https://github.com/joomla/joomla-cms"

line_re="$(printf '%s' "$LINE" | sed 's/\./\\./g')"
tags="$(git ls-remote --tags --refs "$REPO.git" \
  | sed 's#.*refs/tags/##' \
  | grep -E "^${line_re}(\.[0-9]+)*$" \
  | grep -E '^[0-9]+\.[0-9]+\.[0-9]+$' \
  | sort -rV \
  | head -n 15 || true)"

if [ -z "$tags" ]; then
  echo "No Joomla version tag found for line '$LINE'" >&2
  exit 1
fi

TAG=""
URL=""
for tag in $tags; do
  candidate="$REPO/releases/download/$tag/Joomla_$tag-Stable-Full_Package.zip"
  if curl -fsIL --retry 2 -o /dev/null "$candidate"; then
    TAG="$tag"
    URL="$candidate"
    break
  fi
done

if [ -z "$URL" ]; then
  echo "No stable Joomla full package found for line '$LINE' (tried: $(echo $tags))" >&2
  exit 1
fi

echo "Downloading Joomla $TAG from $URL"
mkdir -p "$DEST"
tmp="$(mktemp)"
trap 'rm -f "$tmp"' EXIT
curl -fsSL --retry 3 -o "$tmp" "$URL"
unzip -q "$tmp" -d "$DEST"
echo "$TAG"
