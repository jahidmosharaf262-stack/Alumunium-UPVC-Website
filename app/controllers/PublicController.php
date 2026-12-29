<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database as DB;
use App\Core\{HttpError, Lang, Session, View};
use App\Models\{Home, Menus, Pages, Quote, QuotePdf, Search, Services, Settings};

final class PublicController
{
    public function handle(string $path): void
    {
        $slug = ltrim($path, '/');
        match ($slug) {
            'sitemap.xml' => $this->sitemap(),
            'robots.txt' => $this->robots(),
            'thank-you' => $this->thanks(),
            'thank-you/whatsapp' => $this->whatsapp(),
            'search' => $this->search(),
            default => preg_match('~^quote/([a-f0-9]{32})$~', $slug, $m) ? $this->quote($m[1]) : $this->page($slug),
        };
    }

    /** The PDF of a quotation, for the customer who has the link. */
    private function quote(string $token): void
    {
        $q = DB::one('SELECT * FROM quotations WHERE token=? AND deleted_at IS NULL', [$token]) ?? throw new HttpError('', 404);
        QuotePdf::send(Quote::open($q), false);
    }

    private function page(string $slug): void
    {
        $page = Pages::bySlug($slug);
        if ($page) {
            echo self::renderPage($page);
            return;
        }
        $service = Services::bySlug($slug);
        if ($service) {
            echo self::renderService($service);
            return;
        }
        $to = DB::val('SELECT to_path FROM redirects WHERE from_path=?', ['/' . $slug]);
        if (in_array(strtolower((string) $to), ['whatsapp', 'call'], true)) {
            redirect(Menus::href($to)); // not 301: the number in Settings can change
        }
        if ($to) {
            redirect(Lang::path((string) $to), 301);
        }
        throw new HttpError('', 404);
    }

    public static function renderPage(array $p, bool $preview = false): string
    {
        $home = $p['template'] === 'home';
        $title = $p['heading'] !== '' ? $p['heading'] : $p['title'];
        $data = ['page' => $p, 'crumbs' => $home ? [] : [[$p['title'], '/' . $p['slug']]], 'title' => $title];
        $body = View::make('pages/' . $p['template'], $data);
        return self::layout($body, [
            'title' => $p['seo_title'] ?: $p['title'] . ' | ' . setting('business_name'),
            'description' => $p['seo_description'] ?: $p['intro'],
            'path' => '/' . $p['slug'],
            'type' => $p['template'],
            'image_id' => (int) $p['seo_image_id'] ?: (int) $p['image_id'],
            'noindex' => $preview || $p['noindex'],
            'schema' => array_filter([in_array($p['template'], ['home', 'contact'], true) ? self::business() : null, $home ? null : self::breadcrumb($data['crumbs'])]),
        ]);
    }

    public static function renderService(array $s, bool $preview = false): string
    {
        $crumbs = [[$s['title'], '/' . $s['slug']]];
        $body = View::make('pages/service', ['s' => $s, 'crumbs' => $crumbs, 'title' => $s['heading'] ?: $s['title']]);
        return self::layout($body, [
            'title' => $s['seo_title'] ?: t('{service} in Doha, Qatar', ['service' => $s['title']]),
            'description' => $s['seo_description'] ?: $s['card_text'],
            'path' => '/' . $s['slug'],
            'image_id' => (int) $s['seo_image_id'] ?: (int) $s['image_id'],
            'noindex' => $preview || $s['noindex'],
            'service' => $s['title'],
            'type' => 'service',
            'service_en' => $s['name_en'] ?? $s['title'],
            'events' => [['service', ['service' => $s['name_en'] ?? $s['title']], '']],
            'schema' => [[
                '@context' => 'https://schema.org', '@type' => 'Service', 'name' => $s['title'], 'description' => $s['seo_description'] ?: $s['card_text'], 'url' => abs_url(Lang::path('/' . $s['slug'])),
                'areaServed' => ['@type' => 'Country', 'name' => 'Qatar'],
                'provider' => ['@type' => 'LocalBusiness', '@id' => abs_url('/') . '#business', 'name' => setting('business_name'), 'telephone' => '+' . phone_digits(setting('phone')), 'address' => self::address()],
            ], self::breadcrumb($crumbs)],
        ]);
    }

    public static function layout(string $body, array $meta): string
    {
        return Lang::links(View::make('layout/public', ['body' => $body, 'meta' => $meta + ['image_id' => 0, 'noindex' => false, 'schema' => [], 'service' => '', 'type' => 'page', 'events' => []]]));
    }

    private static function address(): array
    {
        return ['@type' => 'PostalAddress', 'addressLocality' => 'Doha', 'addressCountry' => 'QA'];
    }

    private static function business(): array
    {
        return array_filter([
            '@context' => 'https://schema.org', '@type' => 'LocalBusiness', '@id' => abs_url('/') . '#business', 'name' => setting('business_name'), 'url' => abs_url('/'),
            'telephone' => '+' . phone_digits(setting('phone')), 'email' => setting('email'), 'image' => share_image(0), 'address' => self::address(),
            'areaServed' => ['@type' => 'Country', 'name' => 'Qatar'],
            'openingHoursSpecification' => ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'], 'opens' => '00:00', 'closes' => '23:59'],
            'sameAs' => array_values(array_filter([setting('facebook'), setting('instagram')])),
        ]);
    }

    private static function breadcrumb(array $crumbs): array
    {
        $items = [];
        foreach ([[t('Home'), '/'], ...$crumbs] as $i => [$name, $url]) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => abs_url(Lang::path($url))];
        }
        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    private function thanks(): void
    {
        header('X-Robots-Tag: noindex');
        $t = Session::exists() ? Session::get('thanks') : null;
        $event = Session::pull('track'); // once, so that a reload does not count again
        echo self::layout(View::make('pages/thanks', ['t' => $t]), ['title' => t('Thank You') . ' | ' . setting('business_name'), 'description' => t('We have received your request.'), 'path' => '/thank-you', 'type' => 'thank_you', 'noindex' => true, 'events' => $event ? [$event] : []]);
    }

    /** Opens WhatsApp with the details of the request. They are not in the page itself, because tracking tools read the links people click. */
    private function whatsapp(): void
    {
        header('X-Robots-Tag: noindex');
        $t = Session::exists() ? Session::get('thanks') : null;
        redirect(wa_link('', $t['whatsapp'] ?? null));
    }

    private function search(): void
    {
        header('X-Robots-Tag: noindex');
        $q = is_string($_GET['q'] ?? null) ? trim(mb_substr(mb_scrub($_GET['q']), 0, 80)) : '';
        echo self::layout(View::make('pages/search', ['q' => $q, 'found' => Search::find($q)]), ['title' => t('Search') . ' | ' . setting('business_name'), 'description' => t('Search the website.'), 'path' => '/search', 'type' => 'search', 'noindex' => true, 'events' => $q !== '' ? [['search', ['search_term' => $q], '']] : []]);
    }

    private function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach (['pages', 'services'] as $t) {
            foreach (DB::all("SELECT slug, updated_at FROM $t WHERE status='published' AND deleted_at IS NULL AND noindex=0 ORDER BY sort, id") as $r) {
                $en = e(abs_url('/' . $r['slug']));
                $ar = e(abs_url(rtrim('/ar/' . $r['slug'], '/')));
                foreach ([$en, $ar] as $u) {
                    echo "  <url><loc>$u</loc><lastmod>" . date('Y-m-d', (int) strtotime($r['updated_at'])) . '</lastmod>'
                        . "<xhtml:link rel=\"alternate\" hreflang=\"en\" href=\"$en\"/><xhtml:link rel=\"alternate\" hreflang=\"ar\" href=\"$ar\"/></url>\n";
                }
            }
        }
        echo '</urlset>';
    }

    private function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\nAllow: /\n\nSitemap: " . abs_url('/sitemap.xml') . "\n";
    }
}
