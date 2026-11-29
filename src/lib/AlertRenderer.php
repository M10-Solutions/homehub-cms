<?php
/* Copyright (C) 2026 M10-Solutions
 * SPDX-License-Identifier: GPL-3.0-or-later */
declare(strict_types=1);
namespace HomeHub;

use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Renderer\Block\BlockQuoteRenderer;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;

/** Recognise only a marker on the first line of a top-level blockquote. */
final class AlertRenderer implements NodeRendererInterface
{
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): \Stringable|string|null
    {
        if (!$node instanceof BlockQuote) return null;
        // GitHub alerts are not nested in other block elements.
        if ($node->parent() instanceof \League\CommonMark\Node\Block\Document) {
            $alert = self::format($childRenderer->renderNodes($node->children()));
            if ($alert !== null) return $alert;
        }
        // Explicit fallback: preserve the core renderer for every ordinary quote.
        return (new BlockQuoteRenderer())->render($node, $childRenderer);
    }

    public const TITLES = ['Note'=>'Hinweis', 'Tip'=>'Tipp', 'Important'=>'Wichtig', 'Warning'=>'Warnung', 'Caution'=>'Achtung'];

    /** Input is already safely rendered CommonMark HTML, never raw Markdown. */
    public static function format(string $html): ?string
    {
        if (!preg_match('~^<p>\[!(NOTE|TIP|IMPORTANT|WARNING|CAUTION)\](?:[ \t]*\n|<br\s*/?>\n?|</p>\n?)~', $html, $m)) return null;
        $type = strtolower($m[1]);
        $title = ucfirst($type);
        $icon = ['note'=>'ⓘ', 'tip'=>'★', 'important'=>'!', 'warning'=>'⚠', 'caution'=>'⊖'][$type];
        $fa = ['note'=>'circle-info', 'tip'=>'lightbulb', 'important'=>'circle-exclamation', 'warning'=>'triangle-exclamation', 'caution'=>'circle-minus'][$type];
        $body = substr($html, strlen($m[0]));
        if (!str_contains($m[0], '</p>')) $body = '<p>' . $body;
        return '<div class="homehub-alert homehub-alert-' . $type . '" custom-style="HomeHub' . $title . '">' . "\n"
            . '<p><strong><span custom-style="HomeHub' . $title . 'Title">' . '<span class="homehub-alert-fallback">' . $icon . '</span><i class="fa-solid fa-' . $fa . ' homehub-alert-icon" aria-hidden="true"></i> ' . self::TITLES[$title] . '</span></strong></p>' . "\n" . $body . "\n</div>";
    }
}
