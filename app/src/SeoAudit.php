<?php

declare(strict_types=1);

namespace Skybug;

/** Checks the search settings and says what to fix. */
final class SeoAudit
{
    /** @return list<array{id:string,page:string,ok:bool,label:string,fix:string}> */
    public static function run(array $content, string $publicDir): array
    {
        $seo = $content['seo'];
        $pages = array_column($seo['pages'], null, 'page');
        $titles = array_count_values(array_map('mb_strtolower', array_column($seo['pages'], 'title')));
        $descriptions = array_count_values(array_map('mb_strtolower', array_column($seo['pages'], 'description')));
        $checks = [];
        $add = static function (string $page, string $name, bool $ok, string $label, string $fix) use (&$checks): void {
            $checks[] = ['id' => "$page-$name", 'page' => $page, 'ok' => $ok, 'label' => $label, 'fix' => $fix];
        };
        foreach (array_keys(Seo::PATHS) as $key) {
            $title = $pages[$key]['title'] ?? '';
            $text = $pages[$key]['description'] ?? '';
            [$t, $d] = [mb_strlen($title), mb_strlen($text)];
            $add($key, 'title-length', $t >= 30 && $t <= 60, "Title is $t characters", 'Aim for 30 to 60 characters, so Google shows all of it.');
            $add($key, 'title-unique', ($titles[mb_strtolower($title)] ?? 0) === 1, 'Title is used on one page only', 'Give this page its own title.');
            $add($key, 'description-length', $d >= 70 && $d <= 160, "Description is $d characters", 'Aim for 70 to 160 characters.');
            $add($key, 'description-unique', ($descriptions[mb_strtolower($text)] ?? 0) === 1, 'Description is used on one page only', 'Give this page its own description.');
            $add($key, 'visible', empty($pages[$key]['noindex']), 'Search engines may list this page', 'This page is hidden from search. Turn that off if it was not on purpose.');
        }
        $image = $seo['og_image'];
        $add('site', 'indexing', $seo['allow_indexing'], 'The website is open to search engines', 'Turn on “Let search engines list the website” when you are ready to go live.');
        $add('site', 'https', str_starts_with($seo['base_url'], 'https://'), 'The website address uses https', 'Use an address that starts with https://.');
        $add('site', 'sharing-image', is_file($publicDir . $image) && preg_match('/\.(jpe?g|png)$/i', $image) === 1, 'Links show a picture when shared', 'Choose a JPG or PNG, 1200 × 630.');
        $add('site', 'address', $content['site']['street'] !== '' && $content['site']['phone'] !== '', 'Address and phone are filled in', 'Google uses these for local results.');
        return $checks;
    }

    public static function score(array $checks): int
    {
        return (int) floor(count(array_filter(array_column($checks, 'ok'))) / count($checks) * 100);
    }
}
