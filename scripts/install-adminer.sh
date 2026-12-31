#!/usr/bin/env bash
set -Eeuo pipefail

[[ "$(id -u)" == 0 ]] || { echo 'Adminer installer requires root.' >&2; exit 1; }
root="${1:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
[[ -f "$root/artisan" && -d "$root/resources/adminer" ]] || { echo 'Invalid XPanel Host release.' >&2; exit 1; }
if ! php -r 'exit(extension_loaded("pdo_mysql") ? 0 : 1);'; then
  export DEBIAN_FRONTEND=noninteractive
  apt-get install -y php-mysql
  php -r 'exit(extension_loaded("pdo_mysql") ? 0 : 1);' || { echo 'PHP MySQL extension is unavailable.' >&2; exit 1; }
fi

version=6.3.4
target="$root/resources/adminer/adminer.php"
if [[ ! -f "$target" || ! -f "$root/resources/adminer/version" || "$(cat "$root/resources/adminer/version")" != "$version" ]]; then
  temporary="$(mktemp "$root/resources/adminer/.adminer.XXXXXX")"
  trap 'rm -f -- "${temporary:-}"' EXIT
  curl --fail --location --silent --show-error --proto '=https' \
    "https://github.com/vrana/adminer/releases/download/v${version}/adminer-${version}.php" -o "$temporary"
  [[ "$(wc -c < "$temporary")" -gt 300000 ]] || { echo 'Adminer download is incomplete.' >&2; exit 1; }
  php -l "$temporary" >/dev/null
  install -o root -g root -m 0644 "$temporary" "$target"
  printf '%s\n' "$version" > "$root/resources/adminer/version"
  chmod 0644 "$root/resources/adminer/version"
fi
[[ -f "$target" && ! -L "$target" ]] || { echo 'Adminer is unavailable.' >&2; exit 1; }
php -l "$target" >/dev/null
plugin_dir="$root/resources/adminer/adminer-plugins"
install -d -o root -g root -m 0755 "$plugin_dir"
plugin="$plugin_dir/mongo.php"
if [[ ! -f "$plugin" ]]; then
  temporary="$(mktemp "$plugin_dir/.mongo.XXXXXX")"
  curl --fail --location --silent --show-error --proto '=https' \
    "https://raw.githubusercontent.com/vrana/adminer/v${version}/plugins/drivers/mongo.php" -o "$temporary"
  php -l "$temporary" >/dev/null
  install -o root -g root -m 0644 "$temporary" "$plugin"
  rm -f -- "$temporary"
fi
php -l "$plugin" >/dev/null
echo "Adminer $version available."
