<?php
/* Copyright (C) 2026 M10-Solutions
 * SPDX-License-Identifier: GPL-3.0-or-later */

declare(strict_types=1);

namespace HomeHub;

final class DocumentExporter
{
    public function __construct(private readonly string $uploadDirectory) {}

    /** @return array{path:string,filename:string,mime:string,directory:string} */
    public function export(Page $page, string $format, array $options = []): array
    {
        if (!in_array($format, ['pdf', 'odt'], true)) {
            throw new \InvalidArgumentException('Unbekanntes Exportformat.');
        }
        $directory = sys_get_temp_dir() . '/homehub-export-' . bin2hex(random_bytes(12));
        if (!mkdir($directory, 0700)) {
            throw new \RuntimeException('Exportverzeichnis konnte nicht erstellt werden.');
        }
        try {
            $source = $directory . '/seite.html';
            $output = $directory . '/seite.' . $format;
            $body = empty($options['collection']) ? $this->preparePage($page) : '';
            if (!empty($options['collection'])) {
                $body = '';
                foreach ($options['pages'] as $member) {
                    $level = min(6, substr_count(substr($member->slug, strlen($page->slug)), '/') + 1);
                    $body .= '<h'.$level.'>'.htmlspecialchars($member->title, ENT_QUOTES, 'UTF-8').'</h'.$level.'>';
                    $body .= $this->preparePage($member, $level);
                }
            }
            $body = self::exportTasks($body, $format);
            if ($format === 'odt') $body = self::odtAlignment(self::odtAlertHeadings($body));
            if (file_put_contents($source, $body) === false) {
                throw new \RuntimeException('Exportquelle konnte nicht erstellt werden.');
            }
            $command = [
                '/usr/bin/pandoc', '--from=html-raw_html', '--standalone',
                '--metadata=title:' . $page->title,
                '--metadata=lang:de-CH',
                '--output=' . $output,
            ];
            if ($format === 'pdf') {
                $command[] = '--to=html5';
                $command[] = '--pdf-engine=weasyprint';
                $command[] = '--css=' . dirname(__DIR__) . '/css/export.css';
                if (!empty($options['collection'])) $command[] = '--css=' . dirname(__DIR__) . '/css/chapter-document.css';
            } else {
                $command[] = '--to=odt';
                $reference = dirname(__DIR__, 2) . '/docs/templates/reference.odt';
                if (is_file($reference) && is_readable($reference)) {
                    $command[] = '--reference-doc=' . $reference;
                }
            }
            if (!empty($options['toc'])) {
                $command[] = '--toc';
                $command[] = '--toc-depth=5';
            }
            if (!empty($options['numbering'])) $command[] = '--number-sections';
            if (!empty($options['collection']) && empty($options['cover'])) {
                $command[] = '--metadata=title:';
            }
            $command[] = $source;
            $process = proc_open($command, [
                0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w'],
            ], $pipes, $directory, ['PATH' => '/usr/local/bin:/usr/bin:/bin', 'HOME' => $directory]);
            if (!is_resource($process)) {
                throw new \RuntimeException('Dokumenten-Konverter konnte nicht gestartet werden.');
            }
            fclose($pipes[0]);
            stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $errors = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $status = proc_close($process);
            if ($status !== 0 || !is_file($output) || filesize($output) === 0) {
                error_log('HomeHub Export fehlgeschlagen: ' . substr($errors, 0, 2000));
                throw new \RuntimeException('Dokument konnte nicht erzeugt werden.');
            }
            if ($format === 'odt') {
                OdtImageFitter::fit($output);
            }
            // Keep the native Pandoc index editable in LibreOffice, but fill its
            // cached heading entries so it is useful before the first refresh.
            if ($format === 'odt' && !empty($options['collection']) && !empty($options['toc'])) {
                $this->populateOdtTableOfContents($output);
            }
            $name = basename(str_replace('/', '-', $page->slug));
            return [
                'path' => $output,
                'filename' => $name . '.' . $format,
                'mime' => $format === 'pdf' ? 'application/pdf' : 'application/vnd.oasis.opendocument.text',
                'directory' => $directory,
            ];
        } catch (\Throwable $exception) {
            self::cleanup($directory);
            throw $exception;
        }
    }

    /** Convert task items to static paragraphs before Pandoc drops HTML inputs.
     * Split mixed lists into runs, preserving ordinary list numbering. */
    public static function exportTasks(string $html, string $format): string
    {
        if (!str_contains($html, 'homehub-task-item')) return $html;
        $dom = new \DOMDocument();
        $dom->loadHTML('<html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($dom);
        $lists = array_reverse(iterator_to_array($xpath->query('//ul[li[contains(concat(" ", @class, " "), " homehub-task-item ")]] | //ol[li[contains(concat(" ", @class, " "), " homehub-task-item ")]]')));
        foreach ($lists as $list) {
            $parent = $list->parentNode;
            $run = null;
            $number = $list->hasAttribute('start') ? (int)$list->getAttribute('start') : 1;
            foreach (iterator_to_array($xpath->query('./li', $list)) as $item) {
                $input = $xpath->query('./input[@type="checkbox"] | ./p/input[@type="checkbox"]', $item)->item(0);
                if (!$input) {
                    if (!$run) {
                        $run = $list->cloneNode(false);
                        if ($list->tagName === 'ol') $run->setAttribute('start', (string)$number);
                        $parent->insertBefore($run, $list);
                    }
                    $run->appendChild($item);
                } else {
                    $run = null;
                    $task = $dom->createElement('div');
                    $task->setAttribute('class', 'homehub-export-task');
                    if ($format === 'odt') $task->setAttribute('custom-style', 'HomeHubTask');
                    $symbol = $dom->createElement('span', $input->hasAttribute('checked') ? '☒' : '☐');
                    $symbol->setAttribute('class', 'homehub-task-marker');
                    if ($format === 'odt') $symbol->setAttribute('custom-style', 'HomeHubTaskSymbol');
                    $input->parentNode->replaceChild($symbol, $input);
                    if ($symbol->nextSibling instanceof \DOMText) {
                        $symbol->nextSibling->data = ltrim($symbol->nextSibling->data, ' ');
                    }
                    if ($format === 'odt') $symbol->parentNode->insertBefore($dom->createTextNode(' '), $symbol->nextSibling);
                    $paragraph = null;
                    while ($item->firstChild) {
                        $child = $item->firstChild;
                        if ($child instanceof \DOMElement && in_array($child->tagName, ['p','ul','ol','div','blockquote','pre','table','h1','h2','h3','h4','h5','h6'], true)) {
                            $paragraph = null;
                            $task->appendChild($child);
                        } else {
                            if (!$paragraph && $child instanceof \DOMText && trim($child->nodeValue) === '') { $item->removeChild($child); continue; }
                            if (!$paragraph) { $paragraph = $dom->createElement('p'); $task->appendChild($paragraph); }
                            $paragraph->appendChild($child);
                        }
                    }
                    $parent->insertBefore($task, $list);
                }
                ++$number;
            }
            $parent->removeChild($list);
        }
        $result = '';
        foreach ($dom->getElementsByTagName('body')->item(0)->childNodes as $node) $result .= $dom->saveHTML($node);
        return $result;
    }

    /** Pandoc's ODT writer preserves custom paragraph styles, but can drop
     * custom character styles inside alert headings. Use a native heading
     * paragraph style (not an outline heading) for the generated markup only. */
    public static function odtAlertHeadings(string $html): string
    {
        return preg_replace_callback(
            '~<p><strong><span custom-style="HomeHub(Note|Tip|Important|Warning|Caution)Title"><span class="homehub-alert-fallback">([^<]+)</span><i class="fa-solid fa-[a-z-]+ homehub-alert-icon" aria-hidden="true"></i> (Hinweis|Tipp|Wichtig|Warnung|Achtung)</span></strong></p>~u',
            static fn(array $m): string => '<div custom-style="HomeHub' . $m[1] . 'Heading"><p>' . $m[2] . ' ' . AlertRenderer::TITLES[$m[1]] . '</p></div>',
            $html
        ) ?? $html;
    }

    /** Map trusted renderer alignment classes to native Pandoc paragraph styles. */
    public static function odtAlignment(string $html): string
    {
        return preg_replace_callback('~<div class="homehub-align-(left|center|right|justify)">~',
            static fn(array $m): string => '<div custom-style="HomeHubAlign' . ucfirst($m[1]) . '">', $html) ?? $html;
    }

    /** Populate Pandoc's native ODT index without an additional runtime. */
    private function populateOdtTableOfContents(string $odtPath): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($odtPath) !== true) {
            throw new \RuntimeException('ODT-Datei konnte nicht geöffnet werden.');
        }
        try {
            $xml = $zip->getFromName('content.xml');
            if ($xml === false) {
                throw new \RuntimeException('ODT-Inhalt fehlt.');
            }
            $dom = new \DOMDocument('1.0', 'UTF-8');
            if (!$dom->loadXML($xml, LIBXML_NONET)) {
                throw new \RuntimeException('ODT-Inhalt ist ungültiges XML.');
            }
            $xpath = new \DOMXPath($dom);
            $textNs = 'urn:oasis:names:tc:opendocument:xmlns:text:1.0';
            $officeNs = 'urn:oasis:names:tc:opendocument:xmlns:office:1.0';
            $xpath->registerNamespace('text', $textNs);
            $xpath->registerNamespace('office', $officeNs);
            $toc = $xpath->query('//text:table-of-content')->item(0);
            if (!$toc instanceof \DOMElement) {
                return;
            }
            $body = $xpath->query('./text:index-body', $toc)->item(0);
            if (!$body instanceof \DOMElement) {
                $body = $dom->createElementNS($textNs, 'text:index-body');
                $toc->appendChild($body);
            }
            // Do not replace existing index entries or duplicate them.
            if ($body->hasChildNodes()) {
                return;
            }
            $headings = $xpath->query('//office:body/office:text//text:h[not(ancestor::text:table-of-content)]');
            foreach ($headings as $heading) {
                if (!$heading instanceof \DOMElement) continue;
                $level = (int) $heading->getAttributeNS($textNs, 'outline-level');
                if ($level < 1 || $level > 5) continue;
                $label = trim($heading->textContent);
                if ($label === '') continue;
                $paragraph = $dom->createElementNS($textNs, 'text:p');
                $paragraph->setAttributeNS($textNs, 'text:style-name', 'Contents_20_' . $level);
                $paragraph->appendChild($dom->createTextNode($label));
                $body->appendChild($paragraph);
            }
            if ($body->hasChildNodes()) {
                $updated = $dom->saveXML();
                if ($updated === false || !$zip->addFromString('content.xml', $updated)) {
                    throw new \RuntimeException('ODT-Inhaltsverzeichnis konnte nicht gespeichert werden.');
                }
            }
        } finally {
            if (!$zip->close()) {
                throw new \RuntimeException('ODT-Datei konnte nicht gespeichert werden.');
            }
        }
    }

    /** Convert only the same safe HTML used by the wiki; never pass user Markdown to Pandoc. */
    public function preparePage(Page $page, int $headingShift = 0): string
    {
        $html = AlignedMarkdown::render($page->content, AlignedMarkdown::converter());
        $html = MediaAccess::exportImages($html, new MediaLibrary($this->uploadDirectory), new MediaRegistry(dirname($this->uploadDirectory).'/config'));
        if ($headingShift) $html = preg_replace_callback('~<(/?)h([1-6])(?=[ >])~', static fn(array $m): string => '<'.$m[1].'h'.min(6, (int)$m[2]+$headingShift), $html);
        return ($page->description === '' ? '' : '<p>'.htmlspecialchars($page->description, ENT_QUOTES, 'UTF-8').'</p>') . $html;
    }

    public static function cleanup(string $directory): void
    {
        foreach (glob($directory . '/*') ?: [] as $file) {
            if (is_file($file)) @unlink($file);
        }
        @rmdir($directory);
    }
}
