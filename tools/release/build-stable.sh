#!/usr/bin/env bash
# Build local artifact from the existing annotated stable tag. No publish, push or tag creation.
set -euo pipefail
if [[ "$#" -ne 2 ]]; then
    echo "Usage: bash tools/release/build-stable.sh /absolute/approval.json /absolute/existing/output-directory" >&2
    exit 2
fi
test -f "$1" && test -d "$2"
approval="$(cd "$(dirname "$1")" && pwd -P)/$(basename "$1")"
out="$(cd "$2" && pwd -P)"
cd "$(dirname "${BASH_SOURCE[0]}")/../.."
root="$(pwd -P)"
case "$out/" in "$root/"*) echo "Use an output directory outside the framework checkout." >&2; exit 2 ;; esac
tag="v0.1.0"
bash tools/release/review-tree.sh
if [[ "$(git cat-file -t "refs/tags/$tag" 2>/dev/null || true)" != "tag" ]]; then
    echo "Reviewed annotated tag $tag is required." >&2
    exit 1
fi
if [[ "$(git rev-parse "refs/tags/$tag^{commit}")" != "$(git rev-parse HEAD)" ]]; then
    echo "HEAD does not match the stable tag." >&2
    exit 1
fi
commit="$(git rev-parse HEAD)"
php tools/release/verify-stable-approval.php "$approval" "$commit"
if [[ "$(git cat-file -t refs/tags/v0.1.0-RC1 2>/dev/null || true)" != "tag" ]]; then
    echo "Reviewed annotated RC1 tag is required." >&2
    exit 1
fi
rc_commit="$(git rev-parse 'refs/tags/v0.1.0-RC1^{commit}')"
php -r '$r=json_decode(file_get_contents($argv[1]),true,32,JSON_THROW_ON_ERROR); exit(($r["rc_commit"] ?? null) === $argv[2] ? 0 : 1);' "$approval" "$rc_commit"
git merge-base --is-ancestor "$rc_commit" "$commit"
# Re-run local gates, then verify tracked files still match HEAD.
bash tools/release/verify-framework.sh
bash tools/release/review-tree.sh
test "$(git rev-parse HEAD)" = "$commit"
test "$(git rev-parse "refs/tags/$tag^{commit}")" = "$commit"
test "$(git rev-parse 'refs/tags/v0.1.0-RC1^{commit}')" = "$rc_commit"
php tools/release/verify-stable-approval.php "$approval" "$commit"
php -r '$r=json_decode(file_get_contents($argv[1]),true,32,JSON_THROW_ON_ERROR); exit(($r["rc_commit"] ?? null) === $argv[2] ? 0 : 1);' "$approval" "$rc_commit"
name="careminate-framework-0.1.0.zip"
if [[ -e "$out/$name" || -e "$out/$name.sha256" || -e "$out/$name.commit" ]]; then
    echo "Stable output already exists. Choose a fresh destination." >&2
    exit 1
fi
tmp="$(mktemp -d "$out/.careminate-stable.XXXXXX")"
trap 'rm -f "$tmp/$name" "$tmp/$name.sha256" "$tmp/$name.commit"; rmdir "$tmp"' EXIT
git archive --format=zip --prefix=careminate-framework/ -o "$tmp/$name" "$commit"
(cd "$tmp" && sha256sum "$name" > "$name.sha256")
printf "%s\n" "$commit" > "$tmp/$name.commit"
# Local destination must be trusted and exclusive to this build.
mv "$tmp/$name" "$tmp/$name.sha256" "$tmp/$name.commit" "$out/"
echo "Stable archive, checksum and commit record created locally."
