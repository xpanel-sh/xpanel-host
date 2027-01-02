<?php

// This file is loaded only by the authenticated XPanel route. SQLite has no
// database password, so the route checks registered file paths before Adminer
// is allowed to accept an empty SQLite password.
final class XPanelSqliteLogin
{
    public function importServerPath()
    {
        return $GLOBALS['xpanel_adminer_import_path'] ?? 'adminer.sql';
    }

    public function css()
    {
        // The stylesheet belongs to XPanel, not the downloaded Adminer core.
        // A content hash makes updated styling visible without clearing caches.
        $stylesheet = __DIR__.'/../../public/adminer.css';

        return ['/adminer.css?v='.substr(sha1_file($stylesheet), 0, 12) => 'light'];
    }

    public function head($dark = null)
    {
        // Keep Adminer's unmodified markup out of view until the XPanel layout
        // script has moved its navigation. If the script fails, show the page.
        echo '<style id="xp-adminer-prepaint">html:not(.xp-adminer-ready) body{visibility:hidden!important}</style>';
        echo '<noscript><style>html:not(.xp-adminer-ready) body{visibility:visible!important}</style></noscript>';
        echo \Adminer\script("setTimeout(() => document.getElementById('xp-adminer-prepaint')?.remove(), 10000);");
        $script = __DIR__.'/../../public/adminer-xpanel.js';
        echo \Adminer\script_src('/adminer-xpanel.js?v='.substr(sha1_file($script), 0, 12), true);

        return null;
    }

    public function login($login, $password)
    {
        if (\Adminer\DRIVER === 'sqlite') {
            return true;
        }

        return null;
    }

    public function credentials()
    {
        if (\Adminer\DRIVER === 'sqlite') {
            return [\Adminer\SERVER, '', ''];
        }

        return null;
    }
}

return [new XPanelSqliteLogin];
