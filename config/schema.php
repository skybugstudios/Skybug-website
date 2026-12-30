<?php

/**
 * Admin panel configuration: every section and field the panel can edit.
 *
 * To make something new editable, add a field here, give it a value in
 * content/default.json, and print it in app/views. The editor builds itself
 * from this file.
 *
 * Field types: text, textarea, email, url, link, image, media, youtube, number,
 * bool, select, slug, path, gradient, tags, list.
 */

declare(strict_types=1);

$text = static fn (string $label, int $max = 120, bool $required = true, string $help = ''): array =>
    ['type' => 'text', 'label' => $label, 'max' => $max, 'required' => $required, 'help' => $help];
$area = static fn (string $label, int $max = 600, bool $required = true, string $help = ''): array =>
    ['type' => 'textarea', 'label' => $label, 'max' => $max, 'required' => $required, 'help' => $help];
$of = static fn (string $type, string $label, bool $required = false, string $help = '', array $more = []): array =>
    ['type' => $type, 'label' => $label, 'required' => $required, 'help' => $help] + $more;
$list = static fn (string $label, string $item, string $itemLabel, array $fields, int $max = 60, int $min = 0, string $help = ''): array =>
    ['type' => 'list', 'label' => $label, 'item' => $item, 'item_label' => $itemLabel, 'fields' => $fields, 'max' => $max, 'min' => $min, 'help' => $help];
$group = static fn (string $name, array $fields): array =>
    array_map(static fn (array $f): array => $f + ['group' => $name], $fields);

$media = [
    'youtube' => $of('youtube', 'YouTube link', false, 'Paste any YouTube link or video ID.'),
    'link' => $of('url', 'Other link', false, 'Used only when there is no YouTube link.'),
    'image' => $of('image', 'Still image', false, 'Leave empty to use the YouTube thumbnail, or the colours below.'),
    'gradient' => $of('gradient', 'Background colours', true, 'Shown when there is no image.'),
];
$film = [
    'title' => $text('Film or client name', 80),
    'format' => $text('Format', 60),
    'line' => $text('One line', 160),
] + $media;
$point = ['title' => $text('Title', 80), 'text' => $area('Text', 300)];
$faq = ['question' => $text('Question', 160), 'answer' => $area('Answer', 800)];

return [
    'home' => [
        'title' => 'Home', 'nav' => 'Pages', 'icon' => 'home', 'view' => '/', 'summary' => 'Hero, showreel, numbers and section headings.',
        'fields' => $group('Hero', [
            'hero_title' => $text('Headline', 90),
            'hero_text' => $area('Text', 200),
            'hero_hint' => $text('Hint at the bottom', 60, false),
        ]) + $group('Showreel', [
            'reel_title' => $text('Title', 60),
            'reel_youtube' => $of('youtube', 'Showreel on YouTube', false, 'Plays muted on a loop. Leave empty to show film stills.'),
        ]) + $group('Introduction', [
            'intro_label' => $text('Small label', 80), 'intro_title' => $text('Heading', 120), 'intro_text' => $area('Text'),
            'statement_title' => $area('Statement', 240), 'statement_text' => $area('Statement text'),
        ]) + $group('Numbers', [
            'stats' => $list('Numbers', 'number', 'label', [
                'number' => $of('number', 'Number', true), 'suffix' => $text('After the number', 4, false), 'label' => $text('Label', 60),
            ], 8),
        ]) + $group('Selected work', [
            'cases_label' => $text('Small label', 80), 'cases_title' => $text('Heading'),
            'cases_work_button' => $text('Work button', 40), 'cases_services_button' => $text('Services button', 40),
        ]) + $group('Film formats', [
            'formats_label' => $text('Small label', 80), 'formats_title' => $text('Heading'), 'formats_text' => $area('Text'),
        ]) + $group('Skybug.ai band', [
            'ai_label' => $text('Small label', 80), 'ai_title' => $text('Heading'), 'ai_title_glow' => $text('Glowing end of the heading', 60, false),
            'ai_text' => $area('Text'), 'ai_tags' => $of('tags', 'Tags'), 'ai_button' => $text('Button', 40),
        ]) + $group('Services', [
            'services_label' => $text('Small label', 80), 'services_title' => $text('Heading'), 'services_text' => $area('Text'),
        ]) + $group('Behind the scenes', [
            'bts_label' => $text('Small label', 80), 'bts_title' => $text('Heading'), 'bts_text' => $area('Text'),
        ]) + $group('Clients', [
            'clients_label' => $text('Small label', 80), 'clients_title' => $text('Heading'), 'clients_text' => $area('Text'),
        ]) + $group('Closing', [
            'quote' => $area('Quote', 200), 'cta_label' => $text('Small label', 80), 'cta_title' => $text('Heading'),
            'cta_text' => $area('Text'), 'cta_button' => $text('Button', 40),
        ]),
    ],
    'work' => [
        'title' => 'Work and films', 'nav' => 'Pages', 'icon' => 'film', 'view' => '/work', 'summary' => 'Film categories and every film in them.',
        'fields' => $group('Page header', [
            'label' => $text('Small label', 80), 'title' => $text('Heading'), 'text' => $area('Text'),
        ]) + $group('Films', [
            'show_coming_soon' => $of('bool', 'Fill short rows with “Film coming soon” frames'),
            'categories' => $list('Categories', 'category', 'name', [
                'name' => $text('Name', 60),
                'slug' => $of('slug', 'Link name', true, 'Used in links, like /work#music-videos. Lowercase letters, numbers and dashes.'),
                'line' => $area('Description', 240),
                'deliverables' => $of('tags', 'What it includes'),
                'films' => $list('Films', 'film', 'title', $film, 60),
            ], 20),
        ]) + $group('Behind the scenes', [
            'bts_label' => $text('Small label', 80), 'bts_title' => $text('Heading'), 'bts_text' => $area('Text'),
        ]) + $group('Closing', ['quote' => $area('Quote', 200), 'button' => $text('Button', 40)]),
    ],
    'services' => [
        'title' => 'Services', 'nav' => 'Pages', 'icon' => 'layers', 'view' => '/services', 'summary' => 'What you offer and how a film happens.',
        'fields' => $group('Page header', [
            'label' => $text('Small label', 80), 'title' => $text('Heading'), 'text' => $area('Text'),
        ]) + $group('Services', [
            'items' => $list('Services', 'service', 'title', [
                'title' => $text('Name', 60), 'text' => $area('Line', 200), 'detail' => $area('Detail', 200, false),
            ], 40, 1, 'Also used on the home page and in the contact form.'),
        ]) + $group('Process', [
            'process_label' => $text('Small label', 80), 'process_title' => $text('Heading'), 'steps' => $list('Steps', 'step', 'title', $point, 9),
        ]) + $group('Closing', ['quote' => $area('Quote', 200), 'button' => $text('Button', 40)]),
    ],
    'ai' => [
        'title' => 'Skybug.ai', 'nav' => 'Pages', 'icon' => 'spark', 'view' => '/skybug-ai', 'summary' => 'The AI filmmaking page and showcase.',
        'fields' => $group('Page header', [
            'label' => $text('Small label', 80), 'title' => $text('Heading'), 'text' => $area('Text'),
            'button' => $text('Main button', 40), 'showcase_button' => $text('Showcase button', 40),
        ]) + $group('What we make', [
            'make_label' => $text('Small label', 80), 'make_title' => $text('Heading'), 'make_text' => $area('Text'),
            'makes' => $list('Offers', 'offer', 'title', $point, 12),
        ]) + $group('Showcase', [
            'showcase_label' => $text('Small label', 80), 'showcase_title' => $text('Heading'), 'showcase_text' => $area('Text'),
            'showcase' => $list('AI films', 'AI film', 'title', $film, 60),
        ]) + $group('Why Skybug.ai', [
            'why_label' => $text('Small label', 80), 'why_title' => $text('Heading'),
            'whys' => $list('Reasons', 'reason', 'title', $point, 8), 'steps' => $list('Steps', 'step', 'title', $point, 9),
        ]) + $group('Questions', [
            'faq_label' => $text('Small label', 80), 'faq_title' => $text('Heading'), 'faqs' => $list('Questions', 'question', 'question', $faq, 30),
        ]) + $group('Closing', ['quote' => $area('Quote', 200), 'quote_button' => $text('Button', 40)]),
    ],
    'about' => [
        'title' => 'About', 'nav' => 'Pages', 'icon' => 'info', 'view' => '/about', 'summary' => 'Studio story and beliefs.',
        'fields' => $group('Page header', [
            'label' => $text('Small label', 80), 'title' => $text('Heading'), 'text' => $area('Text'),
        ]) + $group('Team heading', [
            'team_label' => $text('Small label', 80), 'team_title' => $text('Heading'), 'team_text' => $area('Text', 200, false),
        ]) + $group('Studio', [
            'studio_label' => $text('Small label', 80), 'studio_title' => $text('Heading'), 'studio_text' => $area('Text'), 'studio_button' => $text('Button', 40),
        ]) + $group('Beliefs', [
            'beliefs_label' => $text('Small label', 80), 'beliefs_title' => $text('Heading'), 'beliefs' => $list('Beliefs', 'belief', 'title', $point, 9),
        ]) + $group('Clients', [
            'clients_label' => $text('Small label', 80), 'clients_title' => $text('Heading'),
        ]) + $group('Closing', ['quote' => $area('Quote', 200), 'quote_button' => $text('Button', 40)]),
    ],
    'contact' => [
        'title' => 'Contact', 'nav' => 'Pages', 'icon' => 'mail', 'view' => '/contact', 'summary' => 'The WhatsApp brief form and questions.',
        'fields' => $group('Page header', [
            'label' => $text('Small label', 80), 'title' => $text('Heading'), 'text' => $area('Text'),
        ]) + $group('Brief form', [
            'name_label' => $text('Name label', 60), 'company_label' => $text('Company label', 60), 'need_label' => $text('Services label', 60),
            'stage_label' => $text('Stage label', 60), 'stages' => $of('tags', 'Stages'), 'message_label' => $text('Message label', 60),
            'message_hint' => $text('Message hint', 120, false), 'button' => $text('Button', 40), 'note' => $area('Note under the button', 200, false),
            'greeting' => $text('First line of the WhatsApp message'),
        ]) + $group('Questions', ['faqs' => $list('Questions', 'question', 'question', $faq, 30)]),
    ],
    'featured' => [
        'title' => 'Featured films', 'nav' => 'Library', 'icon' => 'star', 'view' => '/', 'summary' => 'Films in the home page slider and floating frames.',
        'fields' => $group('Featured films', [
            'items' => $list('Films', 'film', 'title', array_slice($film, 0, 3) + ['story' => $area('Short story', 300)] + $media, 20, 1,
                'The first 6 float under the showreel and the first 8 are in the slider.'),
        ]),
    ],
    'team' => [
        'title' => 'Team', 'nav' => 'Library', 'icon' => 'users', 'view' => '/about', 'summary' => 'Crew photos, names and roles.',
        'fields' => $group('Team', [
            'members' => $list('People', 'person', 'name', [
                'name' => $text('Name', 60), 'role' => $text('Role', 120), 'line' => $area('One line', 160, false),
                'photo' => $of('image', 'Photo', false, 'Portrait, 4:5. Initials show when there is no photo.'),
            ], 40),
        ]),
    ],
    'clients' => [
        'title' => 'Clients', 'nav' => 'Library', 'icon' => 'badge', 'view' => '/about', 'summary' => 'The client logo wall.',
        'fields' => $group('Clients', [
            'items' => $list('Clients', 'client', 'name', [
                'name' => $text('Name', 80),
                'logo' => $of('image', 'White logo', false, 'White on transparent. The name shows as text when there is no logo.'),
            ], 120),
        ]),
    ],
    'bts' => [
        'title' => 'Behind the scenes', 'nav' => 'Library', 'icon' => 'camera', 'view' => '/work', 'summary' => 'Shoot photos and clips.',
        'fields' => $group('Behind the scenes', [
            'items' => $list('Photos and clips', 'photo or clip', 'caption', [
                'media' => $of('media', 'Photo or video', true), 'caption' => $text('Caption', 60),
                'size' => $of('select', 'Size', true, '', ['options' => ['normal' => 'Normal', 'wide' => 'Wide', 'tall' => 'Tall', 'large' => 'Large']]),
            ], 40, 0, 'The section stays hidden on the website until you add the first one.'),
        ]),
    ],
    'site' => [
        'title' => 'Business details', 'nav' => 'Settings', 'icon' => 'settings', 'view' => '/contact', 'summary' => 'Contact details, social links, menu and footer.',
        'fields' => $group('Brand', [
            'name' => $text('Business name', 60), 'founder' => $text('Founder', 60, false),
            'logo' => $of('image', 'Logo', true), 'favicon' => $of('image', 'Browser icon', true),
        ]) + $group('Contact', [
            'email' => $of('email', 'Email', true), 'phone' => $text('Phone', 30),
            'whatsapp' => $of('text', 'WhatsApp number', true, 'Digits only, with the country code.', ['max' => 15, 'pattern' => '/^[1-9][0-9]{7,14}$/', 'pattern_message' => 'Use 8 to 15 digits with the country code, like 918320338296.']),
            'street' => $text('Street address', 160), 'city' => $text('City', 60), 'region' => $text('State', 60),
            'postal_code' => $text('PIN code', 12),
            'country' => $of('text', 'Country code', true, 'Two letters, like IN.', ['max' => 2, 'pattern' => '/^[A-Z]{2}$/', 'pattern_message' => 'Use two capital letters, like IN.']),
        ]) + $group('Social links', [
            'instagram' => $of('url', 'Instagram'), 'linkedin' => $of('url', 'LinkedIn'), 'youtube' => $of('url', 'YouTube'), 'facebook' => $of('url', 'Facebook'),
        ]) + $group('Menu', [
            'nav_work' => $text('Work', 24), 'nav_services' => $text('Services', 24), 'nav_ai' => $text('Skybug.ai', 24),
            'nav_about' => $text('About', 24), 'nav_contact' => $text('Contact', 24), 'nav_button' => $text('Button', 30),
        ]) + $group('Footer', [
            'footer_title' => $text('Line under the logo'), 'footer_place' => $text('Place', 60),
            'copyright' => $text('Copyright', 120, true, '{year} becomes the current year.'), 'footer_note' => $text('Closing note', 80, false),
        ]),
    ],
    'seo' => [
        'title' => 'SEO settings', 'nav' => 'Settings', 'icon' => 'search', 'view' => '/', 'summary' => 'Search titles, sharing image, analytics and redirects.',
        'fields' => $group('Pages', [
            'pages' => $list('Pages', 'page', 'page', [
                'page' => $of('select', 'Page', true, '', ['options' => ['home' => 'Home', 'work' => 'Work', 'services' => 'Services', 'skybug-ai' => 'Skybug.ai', 'about' => 'About', 'contact' => 'Contact']]),
                'title' => $text('Search title', 70, true, 'Aim for 30 to 60 characters.'),
                'description' => $area('Search description', 200, true, 'Aim for 70 to 160 characters.'),
                'og_image' => $of('image', 'Sharing image', false, 'JPG or PNG, 1200 × 630. Leave empty to use the default.'),
                'noindex' => $of('bool', 'Hide this page from search engines'),
            ], 6, 6) + ['fixed' => true],
        ]) + $group('Whole website', [
            'allow_indexing' => $of('bool', 'Let search engines list the website'),
            'base_url' => $of('url', 'Website address', true, 'No slash at the end.', ['pattern' => '~^https?://[^/?#]+$~', 'pattern_message' => 'Use the address only, like https://skybugfilms.com.']),
            'og_image' => $of('image', 'Default sharing image', true, 'JPG or PNG, 1200 × 630.'),
            'keywords' => $of('tags', 'Keywords', false, 'Google ignores these; some other search engines read them.'),
        ]) + $group('Tracking and verification', [
            'google_verification' => $of('text', 'Google Search Console code', false, 'Only the content value of the meta tag.', ['max' => 100, 'pattern' => '/^[\w-]+$/', 'pattern_message' => 'Paste only the code, not the whole tag.']),
            'bing_verification' => $of('text', 'Bing Webmaster code', false, 'Only the content value of the meta tag.', ['max' => 100, 'pattern' => '/^[\w-]+$/', 'pattern_message' => 'Paste only the code, not the whole tag.']),
            'ga_id' => $of('text', 'Google Analytics ID', false, 'Looks like G-XXXXXXXXXX.', ['max' => 20, 'pattern' => '/^G-[A-Z0-9]{4,}$/', 'pattern_message' => 'Use the ID that starts with G-.']),
        ]) + $group('Redirects', [
            'redirects' => $list('Redirects', 'redirect', 'from', [
                'from' => $of('path', 'Old address', true, 'Like /old-page.'), 'to' => $of('link', 'New address', true, 'Like /work or a full link.'),
            ], 200, 0, 'Send visitors from old addresses to new ones.'),
        ]),
    ],
];
