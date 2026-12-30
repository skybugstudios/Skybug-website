<?php

/**
 * The panel's menu and pages.
 *
 * `section` is a section of config/schema.php. `groups` picks some of its field
 * groups; a page without `groups` shows the ones no other page shows.
 */

declare(strict_types=1);

$page = static fn (string $section, string $title, string $icon, string $view, string $summary, ?array $groups = null): array =>
    ['section' => $section, 'title' => $title, 'icon' => $icon, 'view' => $view, 'summary' => $summary] + ($groups ? ['groups' => $groups] : []);

return [
    'Media' => [
        'showreel' => $page('home', 'Showreel', 'video', '/#reel', 'The big video on the home page.', ['Showreel']),
        'films' => $page('work', 'Films', 'film', '/work', 'Every film on the Work page. Choose a category, then add a film or click one to change it.', ['Films']),
        'ai-films' => $page('ai', 'Skybug.ai films', 'spark', '/skybug-ai#ai-showcase', 'The films on the Skybug.ai page.', ['AI films']),
        'featured' => $page('featured', 'Featured on Home', 'star', '/#ctrack', 'The home page films. The first 6 float under the showreel and the first 8 are in the slider.'),
        'bts' => $page('bts', 'Behind the scenes', 'camera', '/work#bts', 'Shoot photos and clips, on the Home and Work pages. The section stays hidden until you add the first one.'),
        'team' => $page('team', 'Team', 'users', '/about', 'The people on the About page.'),
        'clients' => $page('clients', 'Client logos', 'badge', '/about', 'The logo wall. Use white logos on a transparent background.'),
    ],
    'Page text' => [
        'home' => $page('home', 'Home', 'home', '/', 'Headings and text on the home page.'),
        'work' => $page('work', 'Work', 'film', '/work', 'Headings and text on the Work page. The films are under Media.'),
        'services' => $page('services', 'Services', 'layers', '/services', 'What you offer and how a film happens.'),
        'ai' => $page('ai', 'Skybug.ai', 'spark', '/skybug-ai', 'Text on the Skybug.ai page. Its films are under Media.'),
        'about' => $page('about', 'About', 'info', '/about', 'Studio story and beliefs. People and logos are under Media.'),
        'contact' => $page('contact', 'Contact', 'mail', '/contact', 'The WhatsApp brief form and common questions.'),
    ],
    'Settings' => [
        'site' => $page('site', 'Business details', 'settings', '/contact', 'Contact details, social links, logo, menu and footer.'),
        'seo' => $page('seo', 'Google and SEO', 'search', '/', 'Search titles, sharing picture, analytics and redirects.'),
    ],
];
