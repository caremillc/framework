#!/usr/bin/env bash
# Read-only tracked-file policy; not a substitute for scanning file contents.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/../.."
root="$(pwd -P)"
top="$(git rev-parse --show-toplevel)"
top="$(cd "$top" && pwd -P)"
if [[ "$root" != "$top" ]]; then
    echo "Release tooling must run in the framework Git repository, not its parent application." >&2
    exit 1
fi
status="$(git status --porcelain --untracked-files=all)"
if [[ -n "$status" ]]; then
    echo "Release requires a clean reviewed Git working tree." >&2
    exit 1
fi
bad=0
tracked="$(mktemp)"
trap 'rm -f "$tracked"' EXIT
git ls-files -z > "$tracked"
while IFS= read -r -d '' file; do
    case "/$file" in
        */vendor/*|*/node_modules/*|*/.phpunit.cache/*|*/.phpstan.cache/*|*/auth.json)
            printf 'Review forbidden tracked path: %s\n' "$file" >&2
            bad=1
            ;;
        */.env.example|*/.env.dist) ;;
        */.env*) printf 'Review tracked environment path: %s\n' "$file" >&2; bad=1 ;;
    esac
done < "$tracked"
if [[ "$bad" -ne 0 ]]; then
    exit 1
fi
echo "Tracked-file policy passed."
git rev-parse HEAD
