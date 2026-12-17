#!/usr/bin/env bash
# firewalld rules for the V2 server (plan 1.I steps 3 and 5, PROD-01 and PROD-06):
#   - HTTPS (443) only from Cloudflare's ranges (cloudflare-ips-v4.txt / -v6.txt next to this file)
#   - HTTP (80) closed: Cloudflare talks to the origin over 443 ("Full (strict)")
#   - SSH only from the admin addresses you pass in ADMIN_IPS
#   - MySQL (3306) never open
#
# Run as root on the server, from a copy of deploy/firewall/, with an SSH session already open
# (firewalld keeps established connections on reload). Safe to run again after the lists change.
#
#   sudo ADMIN_IPS="<admin-ip-1> <admin-ip-2>" bash cloudflare-only.sh
#
# Check before you close your session: open a SECOND SSH session from an admin address.
set -euo pipefail

: "${ADMIN_IPS:?Set ADMIN_IPS to the addresses allowed to use SSH, separated by spaces}"

here="$(cd "$(dirname "$0")" && pwd)"
zone="${ZONE:-public}"
fw="firewall-cmd --permanent"

ensure_ipset() {
    # $1 name, $2 family (inet or inet6), $3 list file
    if ! $fw --get-ipsets | tr ' ' '\n' | grep -qx "$1"; then
        $fw --new-ipset="$1" --type=hash:net --option=family="$2"
    fi
    # Replace the entries with the current list.
    for entry in $($fw --ipset="$1" --get-entries); do
        $fw --ipset="$1" --remove-entry="$entry" > /dev/null
    done
    $fw --ipset="$1" --add-entries-from-file="$3" > /dev/null
}

ensure_ipset cloudflare4 inet  "$here/cloudflare-ips-v4.txt"
ensure_ipset cloudflare6 inet6 "$here/cloudflare-ips-v6.txt"

# 443 from Cloudflare only.
$fw --zone="$zone" --add-rich-rule='rule family="ipv4" source ipset="cloudflare4" port port="443" protocol="tcp" accept'
$fw --zone="$zone" --add-rich-rule='rule family="ipv6" source ipset="cloudflare6" port port="443" protocol="tcp" accept'

# SSH from the admin addresses only.
for ip in $ADMIN_IPS; do
    family=ipv4
    case "$ip" in *:*) family=ipv6 ;; esac
    $fw --zone="$zone" --add-rich-rule="rule family=\"$family\" source address=\"$ip\" service name=\"ssh\" accept"
done

# Nothing else open to everyone: web, SSH and MySQL services and ports removed from the zone.
for service in http https ssh mysql; do
    $fw --zone="$zone" --remove-service="$service" > /dev/null 2>&1 || true
done
for port in 80/tcp 443/tcp 22/tcp 3306/tcp 33060/tcp; do
    $fw --zone="$zone" --remove-port="$port" > /dev/null 2>&1 || true
done

firewall-cmd --reload
firewall-cmd --zone="$zone" --list-all
