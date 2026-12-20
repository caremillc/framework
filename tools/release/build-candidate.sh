#!/usr/bin/env bash
# Build local artifact from the existing annotated RC tag. No publish, push or tag creation.
set -euo pipefail
if [[ "$#" -ne 1 ]]; then
    echo "Usage: bash tools/release/build-candidate.sh /absolute/existing/output-directory" >&2
    exit 2
fi
test -d "$1"
out="$(cd "$1" && pwd -P)"
cd "$(dirname "${BASH_SOURCE[0]}")/../.."
root="$(pwd -P)"
case "$out/" in "$root/"*) echo "Use an output directory outside the framework checkout." >&2; exit 2 ;; esac
tag="v0.1.0-RC1"
bash tools/release/review-tree.sh
if [[ "$(git cat-file -t "refs/tags/$tag" 2>/dev/null || true)" != "tag" ]]; then
    echo "Reviewed annotated tag $tag is required." >&2
    exit 1
fi
if [[ "$(git rev-parse "refs/tags/$tag^{commit}")" != "$(git rev-parse HEAD)" ]]; then
    echo "HEAD does not match the candidate tag." >&2
    exit 1
fi
# Re-run local gates, then verify tracked files still match HEAD.
bash tools/release/verify-framework.sh
bash tools/release/review-tree.sh
name="careminate-framework-0.1.0-RC1.zip"
if [[ -e "$out/$name" || -e "$out/$name.sha256" || -e "$out/$name.commit" ]]; then
    echo "Candidate output already exists. Choose a fresh destination." >&2
    exit 1
fi
tmp="$(mktemp -d "$out/.careminate-rc.XXXXXX")"
trap 'rm -f "$tmp/$name" "$tmp/$name.sha256" "$tmp/$name.commit"; rmdir "$tmp"' EXIT
git archive --format=zip --prefix=careminate-framework/ -o "$tmp/$name" "$tag"
(cd "$tmp" && sha256sum "$name" > "$name.sha256")
git rev-parse "$tag^{commit}" > "$tmp/$name.commit"
# Local destination must be trusted and exclusive to this build.
mv "$tmp/$name" "$tmp/$name.sha256" "$tmp/$name.commit" "$out/"
echo "Candidate archive, checksum and commit record created locally."
