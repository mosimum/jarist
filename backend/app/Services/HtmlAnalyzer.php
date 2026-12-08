<?php

namespace App\Services;

class HtmlAnalyzer
{
    /**
     * @return array<string, mixed>
     */
    public function analyze(string $html, string $baseUrl): array
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);

        if (trim($html) !== '') {
            $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        }
        libxml_clear_errors();

        $xpath = new \DOMXPath($dom);

        $title = $this->text($xpath, '//title');
        $metaDescription = $this->attr($xpath, '//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="description"]', 'content');
        $metaRobots = $this->attr($xpath, '//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="robots"]', 'content');
        $canonical = $this->attr($xpath, '//link[translate(@rel,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="canonical"]', 'href');
        $viewport = $this->attr($xpath, '//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="viewport"]', 'content');
        $lang = $dom->documentElement?->getAttribute('lang') ?: null;
        $ogTitle = $this->attr($xpath, '//meta[translate(@property,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="og:title"]', 'content');
        $ogImage = $this->attr($xpath, '//meta[translate(@property,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="og:image"]', 'content');

        $headings = [];
        foreach (['h1', 'h2', 'h3'] as $tag) {
            $headings[$tag] = $xpath->query('//'.$tag)->length;
        }

        $images = $xpath->query('//img');
        $imagesMissingAlt = 0;
        foreach ($images as $image) {
            if (! $image->hasAttribute('alt') || trim($image->getAttribute('alt')) === '') {
                $imagesMissingAlt++;
            }
        }

        $host = parse_url($baseUrl, PHP_URL_HOST);
        $internal = 0;
        $external = 0;
        $internalLinks = [];

        foreach ($xpath->query('//a[@href]') as $anchor) {
            $href = trim($anchor->getAttribute('href'));
            if ($href === '' || str_starts_with($href, '#') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:')) {
                continue;
            }
            $target = parse_url($href, PHP_URL_HOST);
            if (! $target || $target === $host) {
                $internal++;
                $absolute = $this->absoluteUrl($baseUrl, $href);
                if ($absolute) {
                    $internalLinks[$absolute] = true;
                }
            } else {
                $external++;
            }
        }

        $bodyText = $this->text($xpath, '//body');
        $wordCount = $this->wordCount($bodyText);

        $schemaTypes = [];
        foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) {
            $decoded = json_decode($script->textContent, true);
            if (! is_array($decoded)) {
                continue;
            }
            $types = $decoded['@type'] ?? null;
            foreach ((array) $types as $type) {
                if (is_string($type)) {
                    $schemaTypes[] = $type;
                }
            }
        }

        return [
            'title' => $title,
            'title_length' => mb_strlen($title ?? ''),
            'meta_description' => $metaDescription,
            'meta_description_length' => mb_strlen($metaDescription ?? ''),
            'meta_robots' => $metaRobots,
            'canonical' => $canonical,
            'viewport' => $viewport,
            'lang' => $lang,
            'og_title' => $ogTitle,
            'og_image' => $ogImage,
            'headings' => $headings,
            'images_count' => $images->length,
            'images_missing_alt' => $imagesMissingAlt,
            'internal_links' => $internal,
            'external_links' => $external,
            'internal_link_urls' => array_keys($internalLinks),
            'word_count' => $wordCount,
            'schema_types' => array_values(array_unique($schemaTypes)),
        ];
    }

    private function text(\DOMXPath $xpath, string $query): ?string
    {
        $node = $xpath->query($query)->item(0);

        return $node ? trim(preg_replace('/\s+/u', ' ', $node->textContent) ?? '') : null;
    }

    private function attr(\DOMXPath $xpath, string $query, string $attribute): ?string
    {
        $node = $xpath->query($query)->item(0);

        return $node && $node->hasAttribute($attribute) ? trim($node->getAttribute($attribute)) : null;
    }

    private function absoluteUrl(string $base, string $href): ?string
    {
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }

        $parts = parse_url($base);
        if (! $parts || empty($parts['host'])) {
            return null;
        }

        $root = ($parts['scheme'] ?? 'https').'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (str_starts_with($href, '//')) {
            return ($parts['scheme'] ?? 'https').':'.$href;
        }

        if (str_starts_with($href, '/')) {
            return $root.$href;
        }

        $dir = rtrim(dirname($parts['path'] ?? '/'), '/');

        return $root.$dir.'/'.$href;
    }

    private function wordCount(?string $text): int
    {
        if (! $text) {
            return 0;
        }

        return count(preg_split('/\s+/u', trim($text)) ?: []);
    }
}
