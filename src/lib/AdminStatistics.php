<?php
/* Copyright (C) 2026 M10-Solutions
 * SPDX-License-Identifier: GPL-3.0-or-later */
declare(strict_types=1);
namespace HomeHub;

/** Read-only inventory; global counts are restricted to administrators. */
final class AdminStatistics
{
    public static function collect(?string $role, string $content, string $config, MediaLibrary $media, JSONAuthenticator $auth): array
    {
        if (!PermissionService::can($role, 'user.manage')) return [];
        $cards = [];
        $add = static function (string $title, string $icon, callable $read) use (&$cards): void {
            try { [$count, $detail] = $read(); }
            catch (\Throwable) { $count = null; $detail = 'Nicht verfügbar'; }
            $cards[] = compact('title', 'icon', 'count', 'detail');
        };
        $add('Seiten', 'fa-file-lines', static function () use ($content): array {
            $published = $drafts = $invalid = 0;
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($content, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if (!$file->isFile() || $file->isLink() || strtolower($file->getExtension()) !== 'md') continue;
                try {
                    $raw = file_get_contents($file->getPathname());
                    if ($raw === false) throw new \RuntimeException('Unreadable page');
                    [$meta] = PageMetadata::parse($raw);
                    if ($meta['published'] ?? true) ++$published; else ++$drafts;
                } catch (\Throwable) { ++$invalid; }
            }
            return [$published + $drafts, "$published publiziert · $drafts Entwürfe" . ($invalid ? " · $invalid ungültig (nicht gezählt)" : '')];
        });
        $add('Medien', 'fa-images', static function () use ($media): array {
            $folders = $media->folders(); $count = 0;
            foreach ($folders as $folder) $count += count($media->all($folder));
            return [$count, (count($folders)-1) . ' Ordner'];
        });
        $add('Benutzer', 'fa-users', static function () use ($auth): array {
            $users = $auth->allUsers(); $active = count(array_filter($users, static fn($u) => $u['active']));
            return [count($users), "$active aktiv · " . (count($users)-$active) . ' inaktiv'];
        });
        $add('Schlagwörter', 'fa-tags', static function () use ($content, $config): array {
            $tags = (new TagAdministration($content, $config))->all();
            return [count($tags), count(array_filter($tags, static fn($t) => $t['count'] > 0)) . ' in Verwendung'];
        });
        $add('Papierkorb', 'fa-trash-can', static function () use ($content, $config): array {
            $entries = (new PageTrash($content, $config))->entries();
            return [count($entries), array_sum(array_map(static fn($e) => count($e['pages']), $entries)) . ' enthaltene Seiten'];
        });
        return $cards;
    }
}
