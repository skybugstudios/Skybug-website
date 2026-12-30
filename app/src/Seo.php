<?php

declare(strict_types=1);

namespace Skybug;

/** Search and sharing data for the public pages. */
final class Seo
{
    public const PATHS = ['home' => '/', 'work' => '/work', 'services' => '/services', 'skybug-ai' => '/skybug-ai', 'about' => '/about', 'contact' => '/contact'];

    public function __construct(private array $content)
    {
    }

    public function url(string $path): string
    {
        return $this->content['seo']['base_url'] . $path;
    }

    /** @return array{title:string,description:string,canonical:string,image:string,noindex:bool} */
    public function page(string $key): array
    {
        $seo = $this->content['seo'];
        $p = array_column($seo['pages'], null, 'page')[$key] ?? null;
        $found = isset(self::PATHS[$key]);
        return [
            'title' => $p['title'] ?? ($found ? $this->content['site']['name'] : 'Page not found | ' . $this->content['site']['name']),
            'description' => $p['description'] ?? '',
            'canonical' => $found ? $this->url(self::PATHS[$key]) : '',
            'image' => $this->url(($p['og_image'] ?? '') ?: $seo['og_image']),
            'noindex' => !$found || !$seo['allow_indexing'] || !empty($p['noindex']),
        ];
    }

    /** @return list<array> */
    public function structuredData(string $key): array
    {
        $s = $this->content['site'];
        $org = [
            '@context' => 'https://schema.org', '@type' => 'Organization', '@id' => $this->url('/#organization'),
            'name' => $s['name'], 'alternateName' => ['Skybug.ai', 'Skybug Studios'], 'url' => $this->url('/'), 'logo' => $this->url($s['favicon']),
            'email' => $s['email'], 'telephone' => $s['phone'],
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => $s['street'], 'addressLocality' => $s['city'], 'postalCode' => $s['postal_code'], 'addressRegion' => $s['region'], 'addressCountry' => $s['country']],
            'knowsAbout' => array_column($this->content['services']['items'], 'title'),
            'sameAs' => array_values(array_filter([$s['instagram'], $s['linkedin'], $s['facebook'], $s['youtube']])),
        ];
        if ($s['founder'] !== '') {
            $org['founder'] = ['@type' => 'Person', 'name' => $s['founder']];
        }
        $out = [$org];
        if ($key === 'home') {
            $out[] = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $s['name'], 'url' => $this->url('/'), 'publisher' => ['@id' => $org['@id']]];
        } elseif (isset(self::PATHS[$key])) {
            $out[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $this->url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $s[$key === 'skybug-ai' ? 'nav_ai' : "nav_$key"], 'item' => $this->url(self::PATHS[$key])],
            ]];
        }
        $faqs = match ($key) {
            'contact' => $this->content['contact']['faqs'],
            'skybug-ai' => $this->content['ai']['faqs'],
            default => [],
        };
        if ($faqs) {
            $out[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(
                static fn (array $f): array => ['@type' => 'Question', 'name' => $f['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['answer']]],
                $faqs
            )];
        }
        return $out;
    }

    public function sitemap(int $modified): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (self::PATHS as $key => $path) {
            if (!$this->page($key)['noindex']) {
                $xml .= '  <url><loc>' . htmlspecialchars($this->url($path), ENT_XML1) . '</loc><lastmod>' . gmdate('Y-m-d', $modified) . "</lastmod></url>\n";
            }
        }
        return $xml . "</urlset>\n";
    }

    public function robots(): string
    {
        return "User-agent: *\nDisallow: /admin\n\nSitemap: " . $this->url('/sitemap.xml') . "\n";
    }
}
