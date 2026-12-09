<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

class ArticleMarkdownRenderer
{
    public function render(string $markdown): string
    {
        // Only locally uploaded images are rendered. This prevents article views
        // from silently requesting third-party image hosts.
        $markdown = preg_replace_callback('/!\[([^\]]*)\]\(([^)]+)\)/u', function (array $matches): string {
            $markdownImage = $matches[0];
            $alt = $matches[1];
            $destination = trim($matches[2], " \t\n\r\0\x0B<>");
            $url = parse_url($destination);
            $path = is_array($url) ? rawurldecode($url['path'] ?? '') : '';
            if (! is_array($url)
                || isset($url['scheme'])
                || isset($url['host'])
                || isset($url['query'])
                || isset($url['fragment'])
                || ! preg_match('~\A/storage/knowledge-covers/([A-Za-z0-9_-]+\.(?:jpe?g|png|webp))\z~i', $path, $matches)
                || ! Storage::disk('public')->exists('knowledge-covers/'.$matches[1])) {
                return $alt;
            }

            return $markdownImage;
        }, $markdown) ?? $markdown;

        $environment = new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new TableExtension);

        $html = (new MarkdownConverter($environment))->convert($markdown)->getContent();

        return $this->addResponsiveTableAttributes($html);
    }

    private function addResponsiveTableAttributes(string $html): string
    {
        return preg_replace_callback('~<table>(.*?)</table>~s', function (array $tableMatch): string {
            $table = $tableMatch[1];
            preg_match('~<thead>(.*?)</thead>~s', $table, $headerMatch);
            preg_match_all('~<th>(.*?)</th>~s', $headerMatch[1] ?? '', $headerMatches);

            $headers = array_map(function (string $header): string {
                $header = html_entity_decode(strip_tags($header), ENT_QUOTES | ENT_HTML5, 'UTF-8');

                return trim(preg_replace('/\s+/u', ' ', $header) ?? $header);
            }, $headerMatches[1] ?? []);

            $table = preg_replace('~<thead>~', '<thead role="rowgroup" class="knowledge-table__head">', $table, 1) ?? $table;
            $table = preg_replace('~<tbody>~', '<tbody role="rowgroup">', $table, 1) ?? $table;
            $table = preg_replace('~<tr>~', '<tr role="row">', $table) ?? $table;
            $table = preg_replace_callback('~<th>(.*?)</th>~s', static fn (array $cell): string => '<th scope="col" role="columnheader">'.$cell[1].'</th>', $table) ?? $table;
            $cellIndex = 0;
            $table = preg_replace_callback('~<td>(.*?)</td>~s', static function (array $cell) use ($headers, &$cellIndex): string {
                $header = $headers[$cellIndex % max(count($headers), 1)] ?? '';
                $cellIndex++;
                $rendered = '<td role="cell"';
                if ($header !== '') {
                    $rendered .= ' data-label="'.e($header).'"';
                }

                return $rendered.'>'.$cell[1].'</td>';
            }, $table) ?? $table;

            return '<table class="knowledge-markdown-table" role="table">'.$table.'</table>';
        }, $html) ?? $html;
    }
}
