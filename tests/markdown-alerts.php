<?php
/* Copyright (C) 2026 M10-Solutions
 * SPDX-License-Identifier: GPL-3.0-or-later */
declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';
use HomeHub\AlignedMarkdown;
$titles = ['Note'=>'Hinweis','Tip'=>'Tipp','Important'=>'Wichtig','Warning'=>'Warnung','Caution'=>'Achtung'];
$converter = AlignedMarkdown::converter();
$render = static fn(string $md): string => AlignedMarkdown::render($md, $converter);
$check = static function(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
foreach (['NOTE'=>'circle-info','TIP'=>'lightbulb','IMPORTANT'=>'circle-exclamation','WARNING'=>'triangle-exclamation','CAUTION'=>'circle-minus'] as $type => $icon) {
    $html = $render("> [!$type]\n> **Text**\n>\n> - Liste");
    $check(str_contains($html, 'homehub-alert-' . strtolower($type)), $type);
    $check(str_contains($html, 'fa-solid fa-' . $icon . ' homehub-alert-icon'), 'Font Awesome icon');
    $fallback = ['NOTE'=>'ⓘ','TIP'=>'★','IMPORTANT'=>'!','WARNING'=>'⚠','CAUTION'=>'⊖'][$type];
    $check(str_contains($html, '<span class="homehub-alert-fallback">' . $fallback . '</span>'), 'Export fallback: ' . $type);
    $check(str_contains($html, '<strong>Text</strong>') && str_contains($html, '<li>Liste</li>'), 'Markdown content');
    $check(!str_contains($html, '[!' . $type . ']'), 'Marker removed');
    $title = ucfirst(strtolower($type));
    $check(str_contains($html, '</i> ' . $titles[$title] . '</span>'), 'German alert title: ' . $type);
    $odt = \HomeHub\DocumentExporter::odtAlertHeadings($html);
    $check(str_contains($odt, '<div custom-style="HomeHub' . $title . 'Heading"><p>' . $fallback . ' ' . $titles[$title] . '</p></div>'), 'ODT heading: ' . $type);
    $check(str_contains($odt, '<strong>Text</strong>'), 'ODT body preserved');
}
foreach (["> Zitat", "> [!OTHER]\n> Text", "> [!NOTE] Text", "> > [!NOTE]\n> > Text", "```markdown\n> [!NOTE]\n> Text\n```", "> `[!NOTE]`\n> Text"] as $md) {
    $check(!str_contains($render($md), 'homehub-alert'), 'Unexpected alert: ' . $md);
}
$check(str_contains($render('> Zitat'), '<blockquote>'), 'Ordinary quote');
$check(!str_contains($render("> [!NOTE]\n> <script>alert(1)</script>"), '<script>'), 'Unsafe HTML');
$check(str_contains($render('~~durchgestrichen~~'), '<del>durchgestrichen</del>'), 'GFM strikeout');
$check(!str_contains($render('`~~literal~~`'), '<del>'), 'Code remains literal');
foreach (['left','center','right','justify'] as $align) {
    $html = $render("::: $align\nText\n:::");
    $check(str_contains(\HomeHub\DocumentExporter::odtAlignment($html), 'custom-style="HomeHubAlign' . ucfirst($align) . '"'), 'ODT alignment');
}
$tasks = $render("- [x] Erledigt\n- [ ] Offen\n- [X] Auch erledigt\n- Normal");
$dom = new \DOMDocument();
$dom->loadHTML('<html><head><meta charset="UTF-8"></head><body>' . $tasks . '</body></html>');
$xpath = new \DOMXPath($dom);
$check($xpath->query('//li//input[@type="checkbox" and @disabled]')->length === 3, 'GFM tasks read-only');
$check($xpath->query('//li//input[@checked]')->length === 2, 'GFM checked states');
$check($xpath->query('//li[not(.//input) and normalize-space(.)="Normal"]')->length === 1, 'Ordinary list preserved');
$check(!str_contains($render("```markdown\n- [x] Literal\n```"), '<input'), 'Task syntax in code remains literal');
$check(!str_contains($render('- [x]Ohne Abstand'), '<input'), 'Invalid task marker remains literal');
$check(substr_count($tasks, 'class="homehub-task-item"') === 3, 'Task items have explicit marker suppression class');
foreach (['pdf', 'odt'] as $format) {
    $export = \HomeHub\DocumentExporter::exportTasks($tasks, $format);
    $check(!str_contains($export, '<input'), 'Export has no checkbox form controls');
    $check(substr_count($export, '☒') === 2 && substr_count($export, '☐') === 1, 'Export retains task states');
    $check(str_contains($export, '<li>Normal</li>'), 'Export retains ordinary list item');
}
echo "Markdown alerts OK\n";

// Exercise the actual ODT postprocessor with a minimal package.
$tmp = tempnam(sys_get_temp_dir(), 'hh-alert-');
try {
    $zip = new ZipArchive();
    $check($zip->open($tmp, ZipArchive::OVERWRITE) === true, 'ODT fixture');
    $xml = '<office:document-content xmlns:office="urn:oasis:names:tc:opendocument:xmlns:office:1.0" xmlns:text="urn:oasis:names:tc:opendocument:xmlns:text:1.0"><office:font-face-decls/><office:automatic-styles/><office:body><office:text>';
    foreach (['Note'=>'ⓘ','Tip'=>'★','Important'=>'!','Warning'=>'⚠','Caution'=>'⊖'] as $type => $fallback) {
        $xml .= '<text:p text:style-name="HomeHub' . $type . 'Heading">' . $fallback . ' ' . $titles[$type] . '</text:p>';
    }
    $xml .= '<text:p text:style-name="HomeHubTask">☒ Erledigt</text:p><text:p text:style-name="HomeHubTask">☐ Offen</text:p><text:p>ⓘ Note</text:p></office:text></office:body></office:document-content>';
    $zip->addFromString('content.xml', $xml);
    $zip->addFromString('META-INF/manifest.xml', '<manifest:manifest xmlns:manifest="urn:oasis:names:tc:opendocument:xmlns:manifest:1.0"/>');
    $zip->close();
    \HomeHub\OdtImageFitter::fit($tmp);
    $taskZip = new ZipArchive();
    $taskZip->open($tmp);
    $taskXml = $taskZip->getFromName('content.xml');
    $taskZip->close();
    $taskDom = new DOMDocument();
    $taskDom->loadXML($taskXml);
    $taskXpath = new DOMXPath($taskDom);
    $taskXpath->registerNamespace('text', 'urn:oasis:names:tc:opendocument:xmlns:text:1.0');
    $check($taskXpath->query('//text:list[@text:style-name="HomeHubTaskChecked"]/text:list-item/text:p[.="Erledigt"]')->length === 1, 'Native checked task list');
    $check($taskXpath->query('//text:list[@text:style-name="HomeHubTaskUnchecked"]/text:list-item/text:p[.="Offen"]')->length === 1, 'Native unchecked task list');

    $check($zip->open($tmp) === true, 'Open formatted ODT');
    $content = $zip->getFromName('content.xml');
    $dom = new DOMDocument();
    $check($dom->loadXML($content), 'ODT XML');
    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace('text', 'urn:oasis:names:tc:opendocument:xmlns:text:1.0');
    $xpath->registerNamespace('draw', 'urn:oasis:names:tc:opendocument:xmlns:drawing:1.0');
    $frames = $xpath->query('//draw:frame[@text:anchor-type="as-char"]/draw:image');
    $check($frames->length === 5, 'Five ODT icons');
    foreach (['Note','Tip','Important','Warning','Caution'] as $i => $type) {
        $path = 'Pictures/HomeHubAlert-' . $type . '.svg';
        $check($frames->item($i)->getAttributeNS('http://www.w3.org/1999/xlink', 'href') === $path, 'ODT icon mapping');
        $check(trim($frames->item($i)->parentNode->parentNode->textContent) === $titles[$type], 'German ODT title: ' . $type);
        $svg = $zip->getFromName($path);
        $check(is_string($svg) && str_contains($svg, '<path '), 'Embedded SVG');
        $check(str_contains($zip->getFromName('META-INF/manifest.xml'), $path), 'SVG manifest');
    }
    $ordinary = $xpath->query('//text:p[not(@text:style-name)]');
    $check($ordinary->length === 1 && $ordinary->item(0)->textContent === 'ⓘ Note'
        && $ordinary->item(0)->childNodes->length === 1, 'Ordinary paragraph preserved');
    $check($zip->getFromName('Fonts/HomeHubFontAwesomeSolid.ttf') === false, 'No embedded font');
    $zip->close();
} finally {
    unlink($tmp);
}
