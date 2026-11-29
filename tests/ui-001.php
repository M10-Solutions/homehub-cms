<?php
/* Copyright (C) 2026 M10-Solutions
 * SPDX-License-Identifier: GPL-3.0-or-later */
declare(strict_types=1);
$root = dirname(__DIR__).'/src/';
$css = file_get_contents($root.'css/admin-buttons.css');
$font = file_get_contents($root.'vendor/fontawesome/css/all.min.css');
$count = 0;
foreach (['admin.php','admin-users-view.php'] as $file) {
    $source = file_get_contents($root.$file);
    preg_match_all('~<button\b(.*?)</button>~s', $source, $matches);
    foreach ($matches[0] as $button) {
        // The shared mobile header toggle is an icon-only navigation control, not an admin action.
        if (str_contains($button, 'class="hub-mobile-nav-toggle"')) {
            if (!str_contains($button, 'aria-label=') || !str_contains($button, 'aria-controls="admin-sidebar"') || !str_contains($button, 'fa-bars') || !str_contains($font, '.fa-bars')) throw new RuntimeException('Mobile navigation control incomplete');
            continue;
        }
        if (str_contains($button, 'class="hub-auth-button"')) {
            if (!str_contains($button, 'aria-label="Abmelden"') || !str_contains($button, 'fa-right-from-bracket') || str_contains($button, '<span>')) throw new RuntimeException('Logout icon-only contract failed');
            continue;
        }
        if (str_contains($button, 'class="folder-toggle"')) {
            if (!str_contains($button, 'aria-label=') || !str_contains($button, 'aria-expanded=') || !str_contains($button, 'fa-chevron-') || !str_contains($font, '.fa-chevron-down') || !str_contains($font, '.fa-chevron-right')) throw new RuntimeException('Folder toggle incomplete');
            continue;
        }
        if (preg_match('/id="(?:users|tags)-(?:edit|delete)"/', $button)) {
            if (!str_contains($button, 'admin-btn') || !str_contains($button, 'aria-label=') || !str_contains($button, 'title=') || !preg_match('/fa-solid (fa-[a-z-]+)/', $button, $icon) || !str_contains($font, '.'.$icon[1])) throw new RuntimeException('Admin toolbar control incomplete');
            ++$count; continue;
        }
        if (preg_match('/id="media-(select-all|clear|move-selected|delete-selected|grid-view|list-view)"/', $button) || preg_match('/data-open-media="folder-(rename|delete)-dialog"/', $button)) {
            if (!str_contains($button, 'admin-btn') || !str_contains($button, 'aria-label=') || !str_contains($button, 'title=') || !preg_match('/fa-(?:solid|regular) (fa-[a-z-]+)/', $button, $icon) || !str_contains($font, '.'.$icon[1])) throw new RuntimeException('Media toolbar control incomplete');
            if ((str_contains($button, 'media-delete-selected') || str_contains($button, 'folder-delete-dialog')) && !str_contains($button, 'danger')) throw new RuntimeException('Delete styling missing');
            ++$count;
            continue;
        }
        ++$count;
        if (str_contains($button, 'fa-floppy-disk') && str_contains($button, 'fa-trash-can')) {
            if (!str_contains($font, '.fa-floppy-disk') || !str_contains($font, '.fa-trash-can') || !str_contains($button, 'danger') || !str_contains($button, '<span>')) throw new RuntimeException('Folder submit incomplete');
            continue;
        }
        if (!str_contains($button,'admin-btn') || !preg_match('/fa-solid (fa-[a-z-]+)/',$button,$icon) || !str_contains($font,'.'.$icon[1]) || !str_contains($button,'<span>')) throw new RuntimeException('Missing button style, icon or label: '.$button);
        if (str_contains($button,'<span>Löschen</span>') && !str_contains($button,'danger')) throw new RuntimeException('Delete styling missing');
    }
}
if ($count < 23 || !str_contains($css,'--admin-action-danger:#9c2434') || !str_contains($css,':focus-visible') || !str_contains($css,':disabled')) throw new RuntimeException('Shared styles incomplete');
if (!str_contains(file_get_contents($root.'admin.php'),'/css/admin-buttons.css') || !str_contains(file_get_contents($root.'js/admin-media.js'),"b.querySelector('span').textContent")) throw new RuntimeException('Integration missing');
$admin = file_get_contents($root.'admin.php');
if (str_contains($admin, 'folder-row-menu') || str_contains($admin, 'data-folder-path=') || !preg_match('~media-folder-tools.*?data-open-media="folder-dialog".*?data-open-media="folder-rename-dialog".*?data-open-media="folder-delete-dialog".*?media-file-tools.*?data-open-media="upload-dialog".*?id="media-select-all"~s', $admin)) throw new RuntimeException('Media toolbar grouping incomplete');
$mediaCss = file_get_contents($root.'css/admin-media.css');
if (!str_contains($admin, 'title="Neuer Ordner" aria-label="Neuer Ordner"') || !str_contains($admin, '<span>Neu</span>') || str_contains($admin, 'toolbar-folder-menu') || str_contains($admin, '<summary>Ordner</summary>') || !str_contains($admin, 'aria-label="Ordner umbenennen"') || !str_contains($admin, 'aria-label="Ordner löschen"') || !str_contains($mediaCss, '.media-folder-tools{flex-wrap:nowrap;') || !str_contains($mediaCss, '.admin-btn.danger:disabled')) throw new RuntimeException('Compact folder toolbar contract incomplete');
foreach (['fa-solid fa-square-check', 'fa-regular fa-square', 'fa-solid fa-arrows-up-down-left-right'] as $needle) if (!str_contains($admin, $needle)) throw new RuntimeException('Media action icon missing');
if (!str_contains($mediaCss, '.hub-admin .media-toolbar .admin-btn,.hub-admin .media-toolbar #media-filter{box-sizing:border-box;height:38px;min-height:38px')) throw new RuntimeException('Toolbar height contract missing');
$mediaJs = file_get_contents($root.'js/admin-media.js');
foreach (['id="media-target-folder" name="target_folder" hidden', 'data-media-target-breadcrumb', 'data-media-target-list'] as $needle) if (!str_contains($admin, $needle)) throw new RuntimeException('Media destination browser markup missing');
foreach (['Eine Ebene höher', 'Keine Unterordner', 'target.value = form.elements.folder.value; renderFolders();', 'target.value === form.elements.folder.value', "button.type = 'button'"] as $needle) if (!str_contains($mediaJs, $needle)) throw new RuntimeException('Media destination browser contract missing');
echo "UI-001: $count button templates checked\n";

if (!str_contains($admin, 'class="admin-btn primary" type="button" data-open-media="folder-dialog"') || !str_contains($admin, 'class="admin-page-description"') || !str_contains($mediaCss, '.admin-page-description{margin:12px 0 0;color:var(--muted);font-size:15px}')) throw new RuntimeException("Media heading or primary folder action missing");

foreach (['users','tags','trash'] as $section) {
    $view = file_get_contents($root.'admin-'.$section.'-view.php');
    if (substr_count($view, 'class="users-toolbar"') !== 1 || !str_contains($view, 'admin-tool-group') || !str_contains($view, 'admin-tool-count')) throw new RuntimeException('Unified admin toolbar missing: '.$section);
}
