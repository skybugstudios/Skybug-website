<?php

declare(strict_types=1);

namespace Skybug\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Skybug\Request;
use Skybug\Tests\AppTestCase;

final class SiteTest extends AppTestCase
{
    private const PAGES = ['home' => '/', 'work' => '/work', 'services' => '/services', 'skybug-ai' => '/skybug-ai', 'about' => '/about', 'contact' => '/contact'];

    public static function pages(): array
    {
        return array_map(static fn (string $k, string $p): array => [$k, $p], array_keys(self::PAGES), self::PAGES);
    }

    #[DataProvider('pages')]
    public function test_each_page_has_its_own_seo_tags(string $key, string $path): void
    {
        $r = $this->get($path);
        self::assertSame(200, $r->status);
        $x = self::dom($r->body);
        $seo = array_column(self::defaults()['seo']['pages'], null, 'page')[$key];
        self::assertSame($seo['title'], $x->evaluate('string(//title)'));
        self::assertSame($seo['description'], $x->evaluate('string(//meta[@name="description"]/@content)'));
        self::assertSame('https://skybugfilms.com' . $path, $x->evaluate('string(//link[@rel="canonical"]/@href)'));
        self::assertSame('https://skybugfilms.com' . $path, $x->evaluate('string(//meta[@property="og:url"]/@content)'));
        self::assertSame('https://skybugfilms.com/assets/img/og.jpg', $x->evaluate('string(//meta[@property="og:image"]/@content)'));
        self::assertSame(1.0, $x->evaluate('count(//h1)'));
        self::assertSame(0.0, $x->evaluate('count(//img[not(@alt)])'));
        self::assertSame(0.0, $x->evaluate('count(//meta[@name="robots"][contains(@content,"noindex")])'));
    }

    #[DataProvider('pages')]
    public function test_local_links_and_files_on_each_page_exist(string $key, string $path): void
    {
        $x = self::dom($this->get($path)->body);
        foreach ($x->query('//@href|//@src|//@poster') as $a) {
            $url = $a->nodeValue;
            if ($url[0] === '#') {
                self::assertSame(1.0, $x->evaluate('count(//*[@id="' . substr($url, 1) . '"])'), "$path $url");
            } elseif ($url[0] === '/') {
                [$file, $hash] = explode('#', strtok($url, '?')) + [1 => ''];
                if (str_starts_with($file, '/assets/')) {
                    self::assertFileExists($this->dir . '/public' . $file);
                    continue;
                }
                $target = $this->get($file);
                self::assertSame(200, $target->status, "$path $url");
                if ($hash !== '') {
                    self::assertSame(1.0, self::dom($target->body)->evaluate("count(//*[@id=\"$hash\"])"), "$path $url");
                }
            }
        }
    }

    public function test_every_line_of_the_original_website_is_still_there(): void
    {
        $all = '';
        foreach ([...self::PAGES, '/nope'] as $p) {
            $all .= ' ' . self::text($this->get($p)->body);
        }
        $x = self::dom((string) file_get_contents(self::root() . '/tests/fixtures/original-index.html'));
        $missing = [];
        foreach ($x->query('//body//text()[not(ancestor::script) and not(ancestor::style)]') as $n) {
            $line = self::squash($n->nodeValue);
            // Placeholder note for frames that had no photos; the section now hides instead.
            if ($line !== '' && !str_contains($all, $line) && !str_starts_with($line, 'Placeholder frames')
                && !in_array($line, ['Behind the scenes', 'Where the work gets made.', 'Cranes, cables, long nights and a lot of “one more take”.', 'The work behind the work.', 'Shoot days, sets and the crew that makes it happen.'], true)) {
                $missing[] = $line;
            }
        }
        self::assertSame([], $missing);
        $d = self::defaults();
        foreach ([...array_column($d['services']['items'], 'title'), ...array_column($d['team']['members'], 'name'), ...array_column($d['featured']['items'], 'title')] as $name) {
            if ($name !== 'Skybug AI Lab' && $name !== 'WAFF') { // the original only listed the first eight in its slider
                self::assertStringContainsString($name, $all);
            }
        }
    }

    public function test_unknown_pages_are_not_found_and_not_indexed(): void
    {
        $r = $this->get('/wp-login.php');
        self::assertSame(404, $r->status);
        self::assertStringContainsString("This scene didn&#039;t make the final cut.", $r->body);
        self::assertStringContainsString('noindex', $r->body);
        self::assertStringNotContainsString('rel="canonical"', $r->body);
    }

    public static function moved(): array
    {
        return [['/about/', '/about'], ['/services/', '/services'], ['/index.php', '/'], ['/index.html', '/'], ['/home', '/']];
    }

    #[DataProvider('moved')]
    public function test_old_addresses_move_permanently(string $from, string $to): void
    {
        $r = $this->get($from);
        self::assertSame([301, $to], [$r->status, $r->headers['Location'] ?? null]);
    }

    public function test_a_doubled_slash_cannot_redirect_to_another_site(): void
    {
        self::assertStringStartsNotWith('//', $this->get('//evil.example/')->headers['Location'] ?? '');
        self::assertStringStartsNotWith('/\\', $this->get('/\\evil.example/')->headers['Location'] ?? '');
    }

    public function test_redirects_set_in_the_panel_work_but_never_hide_a_real_page(): void
    {
        $this->change('seo', ['redirects' => [['from' => '/portfolio', 'to' => '/work'], ['from' => '/about', 'to' => '/work']]]);
        self::assertSame('/work', $this->get('/portfolio/')->headers['Location']);
        self::assertSame(200, $this->get('/about')->status);
    }

    public function test_an_address_redirected_to_itself_does_not_loop(): void
    {
        $this->change('seo', ['redirects' => [['from' => '/a', 'to' => '/a'], ['from' => '/b', 'to' => '/B/']]]);
        self::assertSame([404, 404], [$this->get('/a')->status, $this->get('/b')->status]);
    }

    public function test_edited_content_appears_and_is_escaped(): void
    {
        $this->change('home', ['hero_title' => '<script>alert(1)</script>']);
        $html = $this->get('/')->body;
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        self::assertStringNotContainsString('<script>alert(1)', $html);
    }

    public function test_structured_data_cannot_break_out_of_its_script_tag(): void
    {
        $this->change('site', ['name' => '</script><script>alert(1)</script>']);
        $html = $this->get('/')->body;
        self::assertStringNotContainsString('<script>alert(1)', $html);
        self::assertSame('</script><script>alert(1)</script>', self::jsonLd($html)[0]['name']);
    }

    public function test_structured_data_describes_the_business(): void
    {
        $org = self::jsonLd($this->get('/')->body)[0];
        self::assertSame('Skybug Films', $org['name']);
        self::assertSame('+91 83203 38296', $org['telephone']);
        self::assertSame('380015', $org['address']['postalCode']);
        self::assertContains('https://linkedin.com/company/skybugfilms', $org['sameAs']);
        self::assertNotContains('', $org['sameAs']);
    }

    public function test_question_pages_have_faq_data_and_inner_pages_have_breadcrumbs(): void
    {
        $types = fn (string $p): array => array_column(self::jsonLd($this->get($p)->body), '@type');
        self::assertContains('FAQPage', $types('/contact'));
        self::assertContains('FAQPage', $types('/skybug-ai'));
        self::assertNotContains('FAQPage', $types('/'));
        self::assertContains('BreadcrumbList', $types('/work'));
        self::assertNotContains('BreadcrumbList', $types('/'));
    }

    public function test_films_open_their_own_video(): void
    {
        $x = self::dom($this->get('/work')->body);
        $link = static fn (string $t): string => $x->evaluate("string(//a[contains(@class,'wcard')][.//h3[text()='$t']]/@href)");
        self::assertSame('https://youtu.be/uD_TIbJluYM', $link('IFFCO'));
        self::assertSame('https://instagram.com/skybug__studios', $link('Namotsav'), 'a film without a video goes to Instagram');
    }

    public function test_a_film_with_nowhere_to_go_is_not_a_link(): void
    {
        $this->change('site', ['instagram' => '']);
        $html = $this->get('/work')->body . $this->get('/')->body;
        self::assertStringNotContainsString('href=""', $html);
        self::assertStringContainsString('Namotsav', $html);
    }

    public function test_clients_show_a_logo_or_their_name(): void
    {
        $x = self::dom($this->get('/about')->body);
        self::assertSame(1.0, $x->evaluate('count(//img[@alt="Amul"][contains(@src,"/assets/logos/amul.webp")])'));
        self::assertSame(1.0, $x->evaluate('count(//span[@class="wm"][text()="Artham Oil"])'));
        self::assertSame(36.0, $x->evaluate('count(//div[contains(@class,"logo-grid")]/div)'));
    }

    public function test_behind_the_scenes_appears_with_its_first_photo(): void
    {
        self::assertStringNotContainsString('Where the work gets made.', $this->get('/')->body);
        self::assertStringNotContainsString('href="#bts"', $this->get('/work')->body);
        $this->change('bts', ['items' => [['media' => '/uploads/x.jpg', 'caption' => 'Drone unit', 'size' => 'wide'], ['media' => '/uploads/y.mp4', 'caption' => 'Clip', 'size' => 'normal']]]);
        $home = $this->get('/')->body;
        self::assertStringContainsString('Where the work gets made.', $home);
        self::assertStringContainsString('src="/uploads/x.jpg"', $home);
        self::assertMatchesRegularExpression('~<video[^>]+src="/uploads/y.mp4"~', $home);
        self::assertStringContainsString('href="#bts"', $this->get('/work')->body);
    }

    public function test_coming_soon_frames_can_be_turned_off(): void
    {
        self::assertStringContainsString('Film coming soon', $this->get('/work')->body);
        $this->change('work', ['show_coming_soon' => false]);
        self::assertStringNotContainsString('Film coming soon', $this->get('/work')->body);
    }

    public function test_the_brief_goes_to_the_number_in_business_details(): void
    {
        $this->change('site', ['whatsapp' => '911234567890']);
        $html = $this->get('/contact')->body;
        self::assertStringContainsString('https://wa.me/911234567890', $html);
        self::assertStringNotContainsString('918320338296', $html);
    }

    public function test_sitemap_lists_public_pages_only(): void
    {
        $pages = self::defaults()['seo']['pages'];
        $pages[4]['noindex'] = true;
        $this->change('seo', ['pages' => $pages]);
        $r = $this->get('/sitemap.xml');
        self::assertStringStartsWith('application/xml', $r->headers['Content-Type']);
        $xml = simplexml_load_string($r->body);
        $urls = [];
        foreach ($xml->url as $u) {
            $urls[] = (string) $u->loc;
        }
        self::assertCount(5, $urls);
        self::assertContains('https://skybugfilms.com/', $urls);
        self::assertNotContains('https://skybugfilms.com/about', $urls);
        self::assertStringContainsString('noindex', $this->get('/about')->body);
    }

    public function test_robots_file_points_to_the_sitemap_and_hides_the_panel(): void
    {
        $b = $this->get('/robots.txt')->body;
        self::assertStringContainsString("Disallow: /admin\n", $b);
        self::assertStringContainsString('Sitemap: https://skybugfilms.com/sitemap.xml', $b);
    }

    public function test_the_whole_site_can_be_hidden_from_search(): void
    {
        $this->change('seo', ['allow_indexing' => false]);
        self::assertStringContainsString('noindex', $this->get('/')->body);
    }

    public function test_analytics_and_verification_load_only_when_set(): void
    {
        $r = $this->get('/');
        self::assertStringNotContainsString('googletagmanager', $r->body . $r->headers['Content-Security-Policy']);
        $this->change('seo', ['ga_id' => 'G-ABC123', 'google_verification' => 'tok']);
        $r = $this->get('/');
        self::assertStringContainsString('googletagmanager.com/gtag/js?id=G-ABC123', $r->body);
        self::assertStringContainsString('googletagmanager', $r->headers['Content-Security-Policy']);
        self::assertStringContainsString('<meta name="google-site-verification" content="tok">', $r->body);
    }

    public function test_pages_only_answer_reads(): void
    {
        self::assertSame(405, $this->app->handle(new Request('POST', '/work'), $this->session)->status);
        self::assertSame(200, $this->app->handle(new Request('HEAD', '/work'), $this->session)->status);
    }

    public function test_pages_send_security_headers(): void
    {
        $h = $this->get('/')->headers;
        self::assertSame('nosniff', $h['X-Content-Type-Options']);
        self::assertStringContainsString("script-src 'self'", $h['Content-Security-Policy']);
        self::assertStringContainsString("frame-ancestors 'self'", $h['Content-Security-Policy']);
    }

    private function film(array $values): array
    {
        return $values + ['title' => 'My film', 'format' => 'Ad', 'line' => 'Line', 'video' => '', 'shape' => 'wide', 'image' => '', 'gradient' => '#111111,#222222'];
    }

    private function card(string $path, string $title): \DOMElement
    {
        $n = self::dom($this->get($path)->body)->query("//*[contains(@class,'wcard')][.//h3[text()='$title']]")->item(0);
        self::assertInstanceOf(\DOMElement::class, $n);
        return $n;
    }

    public function test_films_play_on_the_website_itself(): void
    {
        $drive = 'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz_-0123/view';
        $categories = self::defaults()['work']['categories'];
        $categories[1]['films'] = [
            $this->film(['title' => 'Tube', 'video' => 'https://youtu.be/uD_TIbJluYM', 'shape' => 'tall']),
            $this->film(['title' => 'Drive', 'video' => $drive]),
            $this->film(['title' => 'Clip', 'video' => '/uploads/a-1a2b3c4d.mp4']),
            $this->film(['title' => 'Away', 'video' => 'https://vimeo.com/1']),
        ];
        $this->change('work', ['categories' => $categories]);
        $a = fn (string $title): array => array_map(fn (string $k): string => $this->card('/work', $title)->getAttribute($k), ['href', 'data-play', 'data-kind', 'data-shape']);
        self::assertSame(['https://youtu.be/uD_TIbJluYM', 'https://www.youtube-nocookie.com/embed/uD_TIbJluYM', 'youtube', 'tall'], $a('Tube'));
        self::assertSame([$drive, 'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz_-0123/preview', 'drive', 'wide'], $a('Drive'));
        self::assertSame(['/uploads/a-1a2b3c4d.mp4', '/uploads/a-1a2b3c4d.mp4', 'file', 'wide'], $a('Clip'));
        self::assertSame(['https://vimeo.com/1', '', '', ''], $a('Away'));
        self::assertStringContainsString('drive.google.com/thumbnail?id=1AbCdEfGhIjKlMnOpQrStUvWxYz_-0123', self::dom($this->get('/work')->body)->evaluate("string(//a[.//h3[text()='Drive']]//img/@src)"));
        $csp = $this->get('/work')->headers['Content-Security-Policy'];
        self::assertStringContainsString("frame-src https://www.youtube-nocookie.com https://drive.google.com;", $csp);
        self::assertStringContainsString('https://lh3.googleusercontent.com', $csp);
    }

    public function test_behind_the_scenes_takes_photos_clips_and_links(): void
    {
        $item = static fn (string $media, string $caption): array => ['media' => $media, 'caption' => $caption, 'size' => 'normal'];
        $this->change('bts', ['items' => [$item('/uploads/p.jpg', 'Photo'), $item('/uploads/c-1a2b3c4d.mp4', 'Clip'), $item('https://youtu.be/uD_TIbJluYM', 'Tube')]]);
        $x = self::dom($this->get('/work')->body);
        self::assertSame(1.0, $x->evaluate("count(//figure//img[@src='/uploads/p.jpg'])"));
        self::assertSame(1.0, $x->evaluate("count(//figure//video[@src='/uploads/c-1a2b3c4d.mp4'])"));
        self::assertSame('https://www.youtube-nocookie.com/embed/uD_TIbJluYM', $x->evaluate("string(//figure[.//figcaption[text()='Tube']]//a/@data-play)"));
    }

    public function test_empty_categories_disappear_when_coming_soon_is_off(): void
    {
        self::assertStringContainsString('Film coming soon', $this->get('/work')->body);
        $this->change('work', ['show_coming_soon' => false]);
        $work = $this->get('/work')->body;
        self::assertStringNotContainsString('coming soon', strtolower($work));
        self::assertStringNotContainsString('id="testimonials"', $work);
        self::assertStringNotContainsString('href="#testimonials"', $work);
        self::assertStringContainsString('id="music-videos"', $work);
        $home = $this->get('/')->body;
        self::assertStringNotContainsString('/work#testimonials', $home);
        self::assertStringNotContainsString('id="ai-showcase"', $this->get('/skybug-ai')->body);
        self::assertStringNotContainsString('#ai-showcase', $this->get('/skybug-ai')->body);
        self::assertStringNotContainsString('coming soon', strtolower($home));
    }

    public function test_the_showreel_takes_drive_and_uploaded_videos_too(): void
    {
        $reel = fn (): \DOMXPath => self::dom($this->get('/')->body);
        self::assertSame('youtube', $reel()->evaluate("string(//*[@id='reelBox']/@data-reel-kind)"));
        self::assertSame('https://www.youtube-nocookie.com/embed/Zp5-TKsk9n4', $reel()->evaluate("string(//*[@id='reelPlay']/@data-play)"));
        $this->change('home', ['reel_video' => 'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz_-0123/view']);
        self::assertSame('https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz_-0123/preview', $reel()->evaluate("string(//*[@id='reelPlay']/@data-play)"));
        $this->change('home', ['reel_video' => '']);
        self::assertSame(0.0, $reel()->evaluate("count(//*[@id='reelPlay'])"));
    }
}
