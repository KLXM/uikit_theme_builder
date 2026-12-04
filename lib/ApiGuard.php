<?php

namespace UikitThemeBuilder;

use rex;
use rex_api_exception;

/**
 * Zugriffsprüfung für die API-Funktionen des AddOns: nur angemeldete Backend-Benutzer mit passendem Recht.
 */
final class ApiGuard
{
    /**
     * @param list<string> $perms Teilrechte, von denen eines genügt (z. B. 'themes' für uikit_theme_builder[themes]);
     *                            leer = Grundrecht uikit_theme_builder[] genügt
     * @throws rex_api_exception
     */
    public static function check(array $perms = []): void
    {
        $user = rex::isBackend() ? rex::getUser() : null;
        if (null === $user) {
            throw new rex_api_exception('Not authorized');
        }
        if ($user->isAdmin()) {
            return;
        }
        if (!$user->hasPerm('uikit_theme_builder[]')) {
            throw new rex_api_exception('Not authorized');
        }
        foreach ($perms as $perm) {
            if ($user->hasPerm('uikit_theme_builder[' . $perm . ']')) {
                return;
            }
        }
        if ([] !== $perms) {
            throw new rex_api_exception('Not authorized');
        }
    }
}
