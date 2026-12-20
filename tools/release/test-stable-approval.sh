#!/usr/bin/env bash
# Local synthetic checks; never touch actual Git tags or credentials.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
commit=1111111111111111111111111111111111111111
php -r '
$gates=array_fill_keys(["rc_054","security_053_i","operations_055","stable_commit_review","php_84_ci","php_85_ci","application_qa","distribution_review"],true);
$r=["schema"=>1,"version"=>"0.1.0","commit"=>$argv[2],"rc_commit"=>str_repeat("2",40),"reviewer"=>"Synthetic reviewer","evidence_reference"=>"synthetic only","gates"=>$gates];
file_put_contents($argv[1]."/valid.json",json_encode($r,JSON_THROW_ON_ERROR));
$r["gates"]["operations_055"]=false;
file_put_contents($argv[1]."/false.json",json_encode($r,JSON_THROW_ON_ERROR));
$r["gates"]["operations_055"]="true";
file_put_contents($argv[1]."/string.json",json_encode($r,JSON_THROW_ON_ERROR));
' "$tmp" "$commit"
php verify-stable-approval.php "$tmp/valid.json" "$commit"
for file in false string; do
    if php verify-stable-approval.php "$tmp/$file.json" "$commit"; then
        echo "Invalid record accepted." >&2
        exit 1
    fi
done
if php verify-stable-approval.php "$tmp/valid.json" 3333333333333333333333333333333333333333; then
    echo "Wrong commit accepted." >&2
    exit 1
fi
echo "Stable approval synthetic tests passed."
