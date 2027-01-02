#!/usr/bin/env bash

SYSTEM="xpanel-host"
REPO="github.com/xpanel-sh/xpanel-host"
VERSION="$(cat "$(dirname "${BASH_SOURCE[0]}")/../VERSION" 2>/dev/null || printf '0.1.0-dev')"
XPANEL_FILE_LANGUAGE="${XPANEL_FILE_LANGUAGE:-es}"

