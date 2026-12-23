#!/usr/bin/env bash
#
# Says whether the demo has fallen behind the library it shows off, or has stopped working.
#
#     watchdog.sh [address-of-the-live-site]
#
# Two things can quietly stop the demo from updating itself, and this looks for both:
#
#   1. The repository no longer picks up new releases of the library, because Dependabot has
#      stopped or its pull requests are not getting merged.
#   2. The live site no longer picks up new commits, because Laravel Cloud has stopped deploying
#      them or its builds keep failing. This is only looked at when the address of the live site
#      is given, and then a site that does not answer with the demo is a problem as well.
#
# Being a little behind is normal, since a release takes a day or so to come through. Only a gap
# that has lasted longer counts. Prints what is wrong and exits with 1, or exits with 0.
#
# Where Cloudflare's bot protection answers in place of the site, there is nothing to go by. That
# is said, and is not counted as a problem.
#
# Needs curl, jq and git. .github/workflows/watchdog.yml runs it once a day.

set -euo pipefail

package='giggsey/libphonenumber-for-php'
site=${1:-}

# How far behind is too far
release_grace_days=${RELEASE_GRACE_DAYS:-3}
deploy_grace_hours=${DEPLOY_GRACE_HOURS:-6}

root=$(cd "$(dirname "$0")/../.." && pwd)
now=$(date +%s)
problems=0

problem() {
    echo "$*"
    echo
    problems=$((problems + 1))
}

# "1 day", "2 days"
count() {
    if (($1 == 1)); then echo "1 $2"; else echo "$1 $2s"; fi
}

locked=$(jq --raw-output --arg package "$package" '.packages[] | select(.name == $package) | .version' "$root/composer.lock")

# 1. The repository against the library's releases

newest=$(
    curl --fail --silent --show-error --retry 3 --max-time 30 "https://repo.packagist.org/p2/$package.json" \
        | jq --raw-output --arg package "$package" '
            .packages[$package]
            | map(select(.version | test("^[0-9]+(\\.[0-9]+)*$")))
            | sort_by(.version | split(".") | map(tonumber))
            | last
            | "\(.version) \(.time)"'
)
read -r latest released <<< "$newest"

if [[ -z $latest || -z $released ]]; then
    problem "Packagist did not say what the newest release of $package is."
elif [[ $locked != "$latest" ]]; then
    days=$(((now - $(date --date "$released" +%s)) / 86400))

    if [[ ${locked%%.*} != "${latest%%.*}" ]]; then
        problem "composer.lock is on $package $locked, and $latest is out: a new major version." \
            "Those are not picked up automatically. Raise the constraint in composer.json, run" \
            "composer update, and see what the demo needs changing."
    elif ((days >= release_grace_days)); then
        problem "composer.lock is on $package $locked, but $latest came out $(count "$days" day) ago." \
            "Dependabot should have opened a pull request for it by now, and CI should have merged it:" \
            "look for one that failed its checks, and at the Dependabot log under Insights > Dependency graph."
    fi
fi

# 2. The live site against the repository

challenged=''

if [[ -n $site ]]; then
    answer=$(mktemp -d)
    trap 'rm -rf "$answer"' EXIT

    # Under a name of its own: the usual one of curl is what a firewall takes for an attack
    status=$(curl --silent --show-error --location --retry 3 --max-time 30 \
        --user-agent 'libphonenumber-example-watchdog (+https://github.com/giggsey/libphonenumber-example)' \
        --dump-header "$answer/headers" --output "$answer/body" --write-out '%{http_code}' "$site" 2> "$answer/errors" || true)

    marker=$(grep --only-matching --max-count 1 '<meta name="generator" content="libphonenumber-for-php [0-9.]*"' "$answer/body" 2> /dev/null || true)
    live=${marker#*php }
    live=${live%\"}

    # What came back, cut short, for when it is not what was hoped for
    said=$( (cat "$answer/errors" "$answer/body" 2> /dev/null || true) | head --bytes 300 | tr '\n\r' '  ')

    # Cloudflare marks the page it sends in place of the site's own when it wants to know that it
    # is dealing with a person. This script is not one, and has no way of telling what is behind it.
    if grep --quiet --ignore-case '^cf-mitigated:[[:space:]]*challenge' "$answer/headers" 2> /dev/null; then
        challenged=yes
    fi

    # When composer.lock last changed on this branch, which is when there was something new to
    # deploy. For a merged pull request that is the merge, not the commit inside it.
    changed=$(git -C "$root" log -1 --first-parent --format=%ct -- composer.lock 2> /dev/null || true)
    hours=$(((now - ${changed:-0}) / 3600))

    if [[ -n $challenged ]]; then
        :
    elif [[ $status == 000 ]]; then
        problem "$site could not be reached:"$'\n\n'"    $said"
    elif [[ $status != 200 ]]; then
        problem "$site is not serving the demo. It answered with status $status:"$'\n\n'"    $said"
    elif [[ -z $marker ]]; then
        problem "$site answered, but not with a page of the demo, so there is no telling which release it runs." \
            "It answered:"$'\n\n'"    $said"
    elif [[ $live != "$locked" ]] && ((hours >= deploy_grace_hours)); then
        problem "$site runs $package $live, but the repository has been on $locked for $(count "$hours" hour)." \
            "Laravel Cloud is not deploying what lands on the branch. Look at the environment's deployments" \
            "there for one that failed, and check that it still deploys on every push."
    fi
fi

if ((problems > 0)); then
    exit 1
fi

if [[ -z $site ]]; then
    echo "Up to date: $package $locked."
elif [[ -n $challenged ]]; then
    echo "Up to date: $package $locked. Whether $site is too cannot be told from here: Cloudflare's bot protection answered in its place."
elif [[ $live == "$locked" ]]; then
    echo "Up to date: $package $locked, also on $site."
else
    echo "Up to date: $package $locked. $site is still on $live, as it may be for the first $(count "$deploy_grace_hours" hour)."
fi
