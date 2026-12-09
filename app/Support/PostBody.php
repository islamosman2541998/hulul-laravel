<?php

namespace App\Support;

use App\Filament\RichBlocks\PostBlock;
use App\Filament\Support\Editor\PostEditor;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * An article body ready for the page (spec 7.7):
 *  - editor content cleaned, Hulul blocks rendered;
 *  - ids on H2/H3 and the table of contents built from them;
 *  - links opened in a new tab get rel="noopener"; tables scroll on small screens;
 *  - the questions of FAQ blocks, for FAQPage structured data.
 */
final class PostBody
{
    /**
     * @param  list<array{level: int, id: string, text: string}>  $toc
     * @param  list<array{q: string, a: string}>  $faq
     */
    private function __construct(public readonly HtmlString $html, public readonly array $toc, public readonly array $faq) {}

    public static function make(?string $content): self
    {
        $content = (string) $content;
        if (trim($content) === '') {
            return new self(new HtmlString(''), [], []);
        }

        $html = RichContentRenderer::make($content)
            ->customBlocks(PostBlock::all())
            ->textColors(PostEditor::colors())
            ->fileAttachmentsDisk('public')->fileAttachmentsVisibility('public')
            ->toHtml();

        [$html, $toc] = self::decorate($html);

        return new self(new HtmlString($html), $toc, self::faq($content));
    }

    /** Text colors, heading ids, links and tables; returns [html, toc]. */
    private static function decorate(string $html): array
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="pb-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $xp = new DOMXPath($doc);
        $toc = [];
        $used = [];

        // headings written in the editor (not the ones inside Hulul blocks)
        foreach ($xp->query('//h2[not(ancestor::*[contains(concat(" ", @class, " "), " pb ")])] | //h3[not(ancestor::*[contains(concat(" ", @class, " "), " pb ")])]') as $h) {
            /** @var DOMElement $h */
            $text = trim(preg_replace('/\s+/u', ' ', $h->textContent));
            if ($text === '') {
                continue;
            }
            $base = self::slug($text) ?: 'section';
            $id = $base;
            for ($n = 2; isset($used[$id]); $n++) {
                $id = $base.'-'.$n;
            }
            $used[$id] = true;
            $h->setAttribute('id', $id);
            $toc[] = ['level' => (int) substr($h->nodeName, 1), 'id' => $id, 'text' => $text];
        }

        // brand text colors: a class instead of inline CSS (the site's background is dark)
        foreach ($xp->query('//span[@data-color]') as $span) {
            /** @var DOMElement $span */
            $color = $span->getAttribute('data-color');
            $span->removeAttribute('style');
            $span->setAttribute('class', in_array($color, array_keys(PostEditor::colors()), true) ? 'tc tc--'.$color : 'tc');
        }

        foreach ($xp->query('//a[@target="_blank"]') as $a) {
            /** @var DOMElement $a */
            $rel = array_filter(explode(' ', $a->getAttribute('rel')));
            $a->setAttribute('rel', implode(' ', array_unique([...$rel, 'noopener'])));
        }

        foreach ($xp->query('//table[not(parent::div[@class="table-wrap"])]') as $table) {
            $wrap = $doc->createElement('div');
            $wrap->setAttribute('class', 'table-wrap');
            $table->parentNode->replaceChild($wrap, $table);
            $wrap->appendChild($table);
        }

        $root = $doc->getElementById('pb-root');
        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return [$out, $toc];
    }

    /** Questions of the FAQ blocks, read from the stored content. */
    private static function faq(string $content): array
    {
        if (! str_contains($content, 'data-id="faq"')) {
            return [];
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div>'.$content.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $items = [];
        foreach ((new DOMXPath($doc))->query('//div[@data-type="customBlock"][@data-id="faq"]') as $block) {
            $config = json_decode($block->getAttribute('data-config'), true);
            foreach ((array) ($config['items'] ?? []) as $it) {
                if (filled($it['q'] ?? null) && filled($it['a'] ?? null)) {
                    $items[] = ['q' => (string) $it['q'], 'a' => (string) $it['a']];
                }
            }
        }

        return $items;
    }

    /** Heading id that keeps Arabic letters: "خطة المحتوى الشهرية" → "خطة-المحتوى-الشهرية". */
    public static function slug(string $text): string
    {
        $s = Str::lower(preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '-', $text));

        return trim(Str::limit($s, 60, ''), '-');
    }
}
