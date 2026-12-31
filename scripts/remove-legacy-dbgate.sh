#!/usr/bin/env bash
set -Eeuo pipefail

[[ "$(id -u)" == 0 ]] || { echo 'Legacy DbGate cleanup requires root.' >&2; exit 1; }
root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
if [[ "${XPANEL_MANAGEMENT_MODE:-}" == vps-instance ]] || { [[ -f "$root/.env" ]] && grep -Eq '^XPANEL_MANAGEMENT_MODE="?vps-instance"?$' "$root/.env"; }; then
  # Managed units are removed only when their own instance is reconciled by VPS.
  exit 0
fi

unit=/etc/systemd/system/xpanel-dbgate.service
if [[ -f "$unit" && ! -L "$unit" ]]; then
  systemctl disable --now xpanel-dbgate.service >/dev/null 2>&1 || true
  rm -f -- "$unit"
  systemctl daemon-reload
fi
vhost=/etc/nginx/sites-available/xpanel-host-panel.conf
if [[ -f "$vhost" && ! -L "$vhost" ]]; then
  sed -i '\|include /etc/nginx/snippets/xpanel-dbgate.conf;|d' "$vhost"
fi
snippet=/etc/nginx/snippets/xpanel-dbgate.conf
if [[ -f "$snippet" && ! -L "$snippet" ]]; then rm -f -- "$snippet"; fi
if [[ -f "$vhost" ]]; then nginx -t && systemctl reload nginx; fi
