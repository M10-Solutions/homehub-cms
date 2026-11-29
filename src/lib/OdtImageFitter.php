<?php
/* Copyright (C) 2026 M10-Solutions
 * SPDX-License-Identifier: GPL-3.0-or-later */

declare(strict_types=1);

namespace HomeHub;

/** Post-process Pandoc ODT image frames and generated table styles. */
final class OdtImageFitter
{
    private const BLOCK_AFTER = '9pt';
    private const SVG = 'urn:oasis:names:tc:opendocument:xmlns:svg-compatible:1.0';
    private const FO = 'urn:oasis:names:tc:opendocument:xmlns:xsl-fo-compatible:1.0';
    private const STYLE = 'urn:oasis:names:tc:opendocument:xmlns:style:1.0';

    public static function fit(string $odtPath): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($odtPath) !== true) throw new \RuntimeException('ODT-Datei konnte nicht geöffnet werden.');
        try {
            $content = $zip->getFromName('content.xml');
            if ($content === false) throw new \RuntimeException('ODT-Inhalt fehlt.');
            $dom = self::parse($content);
            $styles = $zip->getFromName('styles.xml');
            // Keep a conservative default for documents with no readable page layout.
            $maxCm = $styles === false ? 16.0 : self::availableWidth(self::parse($styles));
            $xpath = new \DOMXPath($dom);
            $xpath->registerNamespace('draw', 'urn:oasis:names:tc:opendocument:xmlns:drawing:1.0');
            $changed = self::formatTables($dom);
            $changed = self::formatTaskMarkers($dom) || $changed;
            $changed = self::formatCodeBlocks($dom) || $changed;
            $changed = self::formatQuotes($dom) || $changed;
            $changed = self::embedAlertIcons($dom, $zip) || $changed;
            foreach ($xpath->query('//draw:frame[draw:image]') as $frame) {
                if (!$frame instanceof \DOMElement) continue;
                $width = self::centimeters($frame->getAttributeNS(self::SVG, 'width'));
                $height = self::centimeters($frame->getAttributeNS(self::SVG, 'height'));
                if ($width === null || $height === null || $width <= $maxCm || $height <= 0) continue;
                $frame->setAttributeNS(self::SVG, 'svg:width', self::format($maxCm));
                $frame->setAttributeNS(self::SVG, 'svg:height', self::format($height * $maxCm / $width));
                $changed = true;
            }
            if ($changed) {
                $updated = $dom->saveXML();
                if ($updated === false || !$zip->addFromString('content.xml', $updated)) {
                    throw new \RuntimeException('ODT-Formatierung konnte nicht gespeichert werden.');
                }
            }
        } finally {
            if (!$zip->close()) throw new \RuntimeException('ODT-Datei konnte nicht gespeichert werden.');
        }
    }

    /** Use native ODF list markers with the same geometry as Pandoc lists. */
    private static function formatTaskMarkers(\DOMDocument $dom): bool
    {
        $text = 'urn:oasis:names:tc:opendocument:xmlns:text:1.0';
        $office = 'urn:oasis:names:tc:opendocument:xmlns:office:1.0';
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('text', $text);
        $xpath->registerNamespace('office', $office);
        $automatic = $xpath->query('/office:document-content/office:automatic-styles')->item(0);
        if (!$automatic) return false;
        $changed = false;
        $created = [];
        foreach (iterator_to_array($xpath->query('//text:p[@text:style-name="HomeHubTask"]')) as $p) {
            $first = $p->firstChild;
            if (!$first instanceof \DOMText && !$first instanceof \DOMElement) continue;
            $value = $first->textContent;
            $symbol = substr($value, 0, strlen('☒'));
            if (!in_array($symbol, ['☒', '☐'], true)) continue;
            $name = $symbol === '☒' ? 'HomeHubTaskChecked' : 'HomeHubTaskUnchecked';
            if (!isset($created[$name])) {
                $style = $dom->createElementNS($text, 'text:list-style');
                $style->setAttributeNS(self::STYLE, 'style:name', $name);
                for ($level = 1; $level <= 10; ++$level) {
                    $bullet = $dom->createElementNS($text, 'text:list-level-style-bullet');
                    $bullet->setAttributeNS($text, 'text:level', (string)$level);
                    $bullet->setAttributeNS($text, 'text:style-name', 'HomeHubTaskSymbol');
                    $bullet->setAttributeNS($text, 'text:bullet-char', $symbol);
                    $props = $dom->createElementNS(self::STYLE, 'style:list-level-properties');
                    $props->setAttributeNS($text, 'text:list-level-position-and-space-mode', 'label-alignment');
                    $props->setAttributeNS(self::FO, 'fo:text-align', 'right');
                    $alignment = $dom->createElementNS(self::STYLE, 'style:list-level-label-alignment');
                    $indent = (0.25 * ($level + 1)) . 'in';
                    $alignment->setAttributeNS($text, 'text:label-followed-by', 'listtab');
                    $alignment->setAttributeNS($text, 'text:list-tab-stop-position', $indent);
                    $alignment->setAttributeNS(self::FO, 'fo:margin-left', $indent);
                    $alignment->setAttributeNS(self::FO, 'fo:text-indent', '-0.25in');
                    $props->appendChild($alignment);
                    $bullet->appendChild($props);
                    $style->appendChild($bullet);
                }
                $automatic->appendChild($style);
                $created[$name] = true;
            }
            if ($first instanceof \DOMText) {
                $first->data = ltrim(substr($value, strlen($symbol)), ' ');
            } else {
                $p->removeChild($first);
                if ($p->firstChild instanceof \DOMText) $p->firstChild->data = ltrim($p->firstChild->data, ' ');
            }
            if ($p->firstChild instanceof \DOMElement && in_array($p->firstChild->localName, ['s', 'tab'], true)) $p->removeChild($p->firstChild);
            $p->setAttributeNS($text, 'text:style-name', 'HomeHubTaskBody');
            $list = $dom->createElementNS($text, 'text:list');
            $list->setAttributeNS($text, 'text:style-name', $name);
            $item = $dom->createElementNS($text, 'text:list-item');
            $p->parentNode->insertBefore($list, $p);
            $list->appendChild($item);
            $item->appendChild($p);
            $changed = true;
        }
        return $changed;
    }

    /** Embed static Font Awesome outlines (CC BY 4.0); no installed font needed. */
    private static function embedAlertIcons(\DOMDocument $dom, \ZipArchive $zip): bool
    {
        $text = 'urn:oasis:names:tc:opendocument:xmlns:text:1.0';
        $draw = 'urn:oasis:names:tc:opendocument:xmlns:drawing:1.0';
        $link = 'http://www.w3.org/1999/xlink';
        $manifestNs = 'urn:oasis:names:tc:opendocument:xmlns:manifest:1.0';
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('office', 'urn:oasis:names:tc:opendocument:xmlns:office:1.0');
        $xpath->registerNamespace('text', $text);
        $mapping = ['Note'=>'ⓘ', 'Tip'=>'★', 'Important'=>'!', 'Warning'=>'⚠', 'Caution'=>'⊖'];
        $icons = [
            'Note' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="64" height="64"><path fill="#0969da" transform="translate(0.0 448.0) scale(1 -1)" d="M256 -64Q326 -63 384 -30Q442 4 478 64Q512 125 512 192Q512 259 478 320Q442 380 384 414Q326 447 256 448Q186 447 128 414Q70 380 34 320Q0 259 0 192Q0 125 34 64Q70 4 128 -30Q186 -63 256 -64ZM216 112H240H216H240V176H216Q194 178 192 200Q194 222 216 224H264Q286 222 288 200V112H296Q318 110 320 88Q318 66 296 64H216Q194 66 192 88Q194 110 216 112ZM256 320Q270 320 279 311Q288 302 288 288Q288 274 279 265Q270 256 256 256Q242 256 233 265Q224 274 224 288Q224 302 233 311Q242 320 256 320Z"/></svg>',
            'Tip' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="64" height="64"><path fill="#1a7f37" transform="translate(64.0 448.0) scale(1 -1)" d="M272 64Q289 110 321 149Q321 150 321 150Q321 150 321 150Q321 150 321 150Q329 161 337 172Q367 215 368 272Q366 347 316 396Q267 446 192 448Q117 446 68 396Q18 347 16 272Q17 215 47 172Q55 161 63 151Q63 150 63 150Q63 150 63 150Q63 150 63 150Q95 111 112 64H272ZM192 -64Q226 -63 249 -41Q271 -18 272 16V32H112V16Q113 -18 135 -41Q158 -63 192 -64ZM112 272Q111 257 96 256Q81 257 80 272Q81 320 113 351Q144 383 192 384Q207 383 208 368Q207 353 192 352Q158 351 135 329Q113 306 112 272Z"/></svg>',
            'Important' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="64" height="64"><path fill="#8250df" transform="translate(0.0 448.0) scale(1 -1)" d="M256 -64Q326 -63 384 -30Q442 4 478 64Q512 125 512 192Q512 259 478 320Q442 380 384 414Q326 447 256 448Q186 447 128 414Q70 380 34 320Q0 259 0 192Q0 125 34 64Q70 4 128 -30Q186 -63 256 -64ZM256 320Q278 318 280 296V184Q278 162 256 160Q234 162 232 184V296Q234 318 256 320ZM224 96Q224 110 233 119Q242 128 256 128Q270 128 279 119Q288 110 288 96Q288 82 279 73Q270 64 256 64Q242 64 233 73Q224 82 224 96Z"/></svg>',
            'Warning' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512.0 512.0" width="64" height="64"><path fill="#9a6700" transform="translate(0.0 448.0) scale(1 -1)" d="M256 416Q279 415 291 396L507 28Q517 8 507 -12Q495 -31 472 -32H40Q17 -31 5 -12Q-5 8 5 28L222 396Q234 415 256 416ZM256 288Q234 286 232 264V152Q234 130 256 128Q278 130 280 152V264Q278 286 256 288ZM288 64Q288 78 279 87Q270 96 256 96Q242 96 233 87Q224 78 224 64Q224 50 233 41Q242 32 256 32Q270 32 279 41Q288 50 288 64Z"/></svg>',
            'Caution' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="64" height="64"><path fill="#cf222e" transform="translate(0.0 448.0) scale(1 -1)" d="M256 -64Q326 -63 384 -30Q442 4 478 64Q512 125 512 192Q512 259 478 320Q442 380 384 414Q326 447 256 448Q186 447 128 414Q70 380 34 320Q0 259 0 192Q0 125 34 64Q70 4 128 -30Q186 -63 256 -64ZM184 216H328H184H328Q350 214 352 192Q350 170 328 168H184Q162 170 160 192Q162 214 184 216Z"/></svg>',
        ];
        $used = [];
        foreach ($mapping as $type => $fallback) {
            foreach ($xpath->query('//office:body//text:p[@text:style-name="HomeHub' . $type . 'Heading"]') as $p) {
                $first = $p->firstChild;
                if (!$first instanceof \DOMText || !str_starts_with($first->data, $fallback . ' ' . AlertRenderer::TITLES[$type])) continue;
                $path = 'Pictures/HomeHubAlert-' . $type . '.svg';
                $frame = $dom->createElementNS($draw, 'draw:frame');
                $frame->setAttributeNS($text, 'text:anchor-type', 'as-char');
                $frame->setAttributeNS(self::SVG, 'svg:width', '0.35cm');
                $frame->setAttributeNS(self::SVG, 'svg:height', '0.35cm');
                $image = $dom->createElementNS($draw, 'draw:image');
                foreach (['href'=>$path, 'type'=>'simple', 'show'=>'embed', 'actuate'=>'onLoad'] as $key => $value) {
                    $image->setAttributeNS($link, 'xlink:' . $key, $value);
                }
                $frame->appendChild($image);
                $first->data = substr($first->data, strlen($fallback));
                $p->insertBefore($frame, $first);
                $used[$path] = $icons[$type];
            }
        }
        if (!$used) return false;
        $manifest = $zip->getFromName('META-INF/manifest.xml');
        if ($manifest === false) throw new \RuntimeException('ODT-Manifest fehlt.');
        $manifestDom = self::parse($manifest);
        foreach ($used as $path => $svg) {
            $entry = $manifestDom->createElementNS($manifestNs, 'manifest:file-entry');
            $entry->setAttributeNS($manifestNs, 'manifest:full-path', $path);
            $entry->setAttributeNS($manifestNs, 'manifest:media-type', 'image/svg+xml');
            $manifestDom->documentElement->appendChild($entry);
            if (!$zip->addFromString($path, $svg)) throw new \RuntimeException('ODT-Icon konnte nicht eingebettet werden.');
        }
        $updated = $manifestDom->saveXML();
        if ($updated === false || !$zip->addFromString('META-INF/manifest.xml', $updated)) {
            throw new \RuntimeException('ODT-Manifest konnte nicht gespeichert werden.');
        }
        return true;
    }

    /** Override Pandoc's automatic quote margins while preserving nesting. */
    private static function formatQuotes(\DOMDocument $dom): bool
    {
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('style', self::STYLE);
        $xpath->registerNamespace('office', 'urn:oasis:names:tc:opendocument:xmlns:office:1.0');
        $changed = false;
        foreach ($xpath->query('/office:document-content/office:automatic-styles/style:style[@style:parent-style-name="Quotations"]/style:paragraph-properties') as $properties) {
            if (!$properties instanceof \DOMElement) continue;
            $left = self::centimeters($properties->getAttributeNS(self::FO, 'margin-left'));
            if ($left === null) continue;
            $depth = max(1, (int) round($left / 1.27));
            foreach (['margin-left', 'margin-right'] as $side) {
                $properties->setAttributeNS(self::FO, 'fo:' . $side, self::format(0.58 * $depth));
            }
            $changed = true;
        }
        return $changed;
    }

    /** Keep code lines together in one editable paragraph with explicit line breaks. */
    private static function formatCodeBlocks(\DOMDocument $dom): bool
    {
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('style', self::STYLE);
        $office = 'urn:oasis:names:tc:opendocument:xmlns:office:1.0';
        $xpath->registerNamespace('office', $office);
        $text = 'urn:oasis:names:tc:opendocument:xmlns:text:1.0';
        $xpath->registerNamespace('text', $text);
        $automatic = $xpath->query('/office:document-content/office:automatic-styles')->item(0);
        if (!$automatic) return false;
        $base = 'Preformatted_20_Text';
        $styles = [$base => null];
        foreach ($xpath->query('./style:style[@style:parent-style-name="Preformatted_20_Text"]', $automatic) as $style) {
            $name = $style->getAttributeNS(self::STYLE, 'name');
            if (!str_starts_with($name, 'HomeHubCodeBlock')) $styles[$name] = $style;
        }
        $variants = [];
        $changed = false;
        foreach (iterator_to_array($xpath->query('//office:body//text:p')) as $p) {
            if (!$p->parentNode) continue;
            $name = $p->getAttributeNS($text, 'style-name');
            if (!array_key_exists($name, $styles)) continue;
            if (!isset($variants[$name])) {
                $variant = 'HomeHubCodeBlock' . count($variants);
                $style = $styles[$name] ? $styles[$name]->cloneNode(true) : $dom->createElementNS(self::STYLE, 'style:style');
                $style->setAttributeNS(self::STYLE, 'style:name', $variant);
                $style->setAttributeNS(self::STYLE, 'style:family', 'paragraph');
                $style->setAttributeNS(self::STYLE, 'style:parent-style-name', $base);
                $props = $xpath->query('./style:paragraph-properties', $style)->item(0);
                if (!$props) { $props = $dom->createElementNS(self::STYLE, 'style:paragraph-properties'); $style->insertBefore($props, $style->firstChild); }
                foreach (['line-height'=>'150%', 'margin-top'=>'6pt', 'margin-bottom'=>self::BLOCK_AFTER, 'padding'=>'9pt', 'padding-top'=>'9pt', 'padding-bottom'=>'9pt', 'padding-left'=>'9pt', 'padding-right'=>'9pt', 'border'=>'0.75pt solid #DBE4F0'] as $key=>$value) {
                    $props->setAttributeNS(self::FO, 'fo:' . $key, $value);
                }
                $props->setAttributeNS(self::STYLE, 'style:contextual-spacing', 'false');
                $automatic->appendChild($style);
                $variants[$name] = $variant;
            }
            $p->setAttributeNS($text, 'text:style-name', $variants[$name]);
            // Remove only Pandoc's XML pretty-print line breaks, not code spaces.
            $stripFormatting = static function (\DOMElement $line): void {
                foreach (iterator_to_array($line->childNodes) as $child) {
                    if ($child instanceof \DOMText && str_contains($child->data, "\n") && trim($child->data) === '') $line->removeChild($child);
                }
            };
            $stripFormatting($p);
            // Pandoc writes highlighted code as consecutive paragraphs of the same style.
            while (true) {
                $next = $p->nextSibling;
                while ($next && !($next instanceof \DOMElement)) $next = $next->nextSibling;
                if (!$next || $next->namespaceURI !== $text || $next->localName !== 'p' || $next->getAttributeNS($text, 'style-name') !== $name) break;
                $stripFormatting($next);
                $p->appendChild($dom->createElementNS($text, 'text:line-break'));
                while ($next->firstChild) $p->appendChild($next->firstChild);
                $next->parentNode->removeChild($next);
            }
            $changed = true;
        }
        return $changed;
    }

    /** Pandoc generates these cell styles independently of the reference document. */
    private static function formatTables(\DOMDocument $dom): bool
    {
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('style', self::STYLE);
        $xpath->registerNamespace('office', 'urn:oasis:names:tc:opendocument:xmlns:office:1.0');
        $changed = false;
        foreach ($xpath->query('/office:document-content/office:automatic-styles/style:style[@style:family="table"]/style:table-properties') as $properties) {
            $properties->setAttributeNS(self::FO, 'fo:margin-bottom', self::BLOCK_AFTER);
            $changed = true;
        }
        foreach ($xpath->query('/office:document-content/office:automatic-styles/style:style[@style:family="table-cell"]') as $style) {
            if (!$style instanceof \DOMElement) continue;
            $name = $style->getAttributeNS(self::STYLE, 'name');
            if (!in_array($name, ['TableHeaderRowCell', 'TableRowCell'], true)) continue;
            $properties = $xpath->query('./style:table-cell-properties', $style)->item(0);
            if (!$properties instanceof \DOMElement) {
                $properties = $dom->createElementNS(self::STYLE, 'style:table-cell-properties');
                $style->appendChild($properties);
            }
            foreach (['border-top', 'border-bottom', 'border-left', 'border-right'] as $side) {
                $properties->removeAttributeNS(self::FO, $side);
            }
            $properties->setAttributeNS(self::FO, 'fo:border', '0.5pt solid #C5CCD0');
            if ($name === 'TableHeaderRowCell') {
                $properties->setAttributeNS(self::FO, 'fo:background-color', '#E8EEF1');
            }
            $changed = true;
        }
        return $changed;
    }

    private static function availableWidth(\DOMDocument $dom): float
    {
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('style', self::STYLE);
        $masters = $xpath->query('//style:master-page');
        $layoutName = null;
        foreach ($masters as $master) {
            if (!$master instanceof \DOMElement) continue;
            $layoutName = $master->getAttributeNS(self::STYLE, 'page-layout-name');
            if ($master->getAttributeNS(self::STYLE, 'name') === 'Standard') break;
        }
        foreach ($xpath->query('//style:page-layout') as $layout) {
            if (!$layout instanceof \DOMElement || ($layoutName !== null && $layoutName !== '' && $layout->getAttributeNS(self::STYLE, 'name') !== $layoutName)) continue;
            $properties = $xpath->query('./style:page-layout-properties', $layout)->item(0);
            if (!$properties instanceof \DOMElement) continue;
            $width = self::centimeters($properties->getAttributeNS(self::FO, 'page-width'));
            $left = self::centimeters($properties->getAttributeNS(self::FO, 'margin-left'));
            $right = self::centimeters($properties->getAttributeNS(self::FO, 'margin-right'));
            // Margin shorthand is valid ODF too; individual margins take precedence.
            $margin = self::centimeters($properties->getAttributeNS(self::FO, 'margin'));
            $left ??= $margin;
            $right ??= $margin;
            if ($width !== null && $left !== null && $right !== null && $width > $left + $right + 0.1) {
                return $width - $left - $right;
            }
        }
        return 16.0;
    }

    private static function centimeters(string $value): ?float
    {
        if (!preg_match('/^\s*(\d+(?:\.\d+)?)\s*(cm|mm|in|pt|pc)\s*$/i', $value, $m)) return null;
        return (float) $m[1] * match (strtolower($m[2])) {
            'cm' => 1.0, 'mm' => 0.1, 'in' => 2.54, 'pt' => 2.54 / 72, 'pc' => 2.54 / 6,
        };
    }

    private static function format(float $cm): string
    {
        return rtrim(rtrim(sprintf('%.4f', $cm), '0'), '.') . 'cm';
    }

    private static function parse(string $xml): \DOMDocument
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        if (!$dom->loadXML($xml, LIBXML_NONET)) throw new \RuntimeException('ODT-XML ist ungültig.');
        return $dom;
    }
}
