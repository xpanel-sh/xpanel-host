<?php

// This file is loaded only by the authenticated XPanel route. SQLite has no
// database password, so the route checks registered file paths before Adminer
// is allowed to accept an empty SQLite password.
final class XPanelSqliteLogin
{
    public function css()
    {
        return ['/adminer.css' => 'light'];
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
