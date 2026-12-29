<?php
declare(strict_types=1);

namespace App\Models;

/** Reads the kind of device and the origin of a visitor from what the browser says about itself. */
final class VisitorInfo
{
    private const ROBOTS = '/bot|crawl|spider|slurp|preview|headless|lighthouse|facebookexternalhit|facebookcatalog|meta-external|^whatsapp|curl|wget|python|go-http|java\/|axios|node-fetch/i';

    /** The browsers inside apps come first, because they also call themselves Chrome or Safari. */
    private const BROWSERS = ['FBAN|FBAV|FB_IAB' => 'Facebook app', 'Instagram' => 'Instagram app', 'musical_ly|BytedanceWebview|TikTok' => 'TikTok app', 'Snapchat' => 'Snapchat app',
        'SamsungBrowser' => 'Samsung Internet', 'Edg(e|A|iOS)?\/' => 'Edge', 'OPR\/|Opera' => 'Opera', 'Firefox|FxiOS' => 'Firefox', 'Chrome|CriOS' => 'Chrome', 'Safari' => 'Safari'];

    private const SYSTEMS = ['iPhone|iPod' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Macintosh' => 'Mac', 'CrOS' => 'Chromebook', 'Linux' => 'Linux'];

    /** The same place under its different names: the short names that ads use, and the addresses of websites */
    private const SOURCES = ['fb|facebook|fbclid|(.+\.)?facebook\.com|fb\.me' => 'Facebook', 'ig|instagram|(.+\.)?instagram\.com' => 'Instagram', 'an|audience_network' => 'Audience Network', 'msg|messenger|(.+\.)?messenger\.com' => 'Messenger',
        'tiktok|ttclid|(.+\.)?tiktok\.com' => 'TikTok', 'google|gclid|(.+\.)?google(\.[a-z]{2,3}){1,2}|com\.google\..+' => 'Google', 'whatsapp|wa|wa\.me|(.+\.)?whatsapp\.com' => 'WhatsApp', 'youtube|(.+\.)?youtube\.com|youtu\.be' => 'YouTube',
        'snapchat|(.+\.)?snapchat\.com' => 'Snapchat', 'bing|(.+\.)?bing\.com' => 'Bing', 'x|twitter|t\.co|x\.com|twitter\.com' => 'X', 'linkedin|(.+\.)?linkedin\.com|lnkd\.in' => 'LinkedIn'];

    public static function robot(string $agent): bool
    {
        return $agent === '' || preg_match(self::ROBOTS, $agent) === 1;
    }

    /** @return string mobile, tablet or computer. A new iPad calls itself a Mac, but it has a touch screen. */
    public static function device(string $agent, bool $touch): string
    {
        return match (true) {
            preg_match('/iPad|Tablet|Android(?!.*Mobile)/i', $agent) === 1 || ($touch && str_contains($agent, 'Macintosh')) => 'tablet',
            preg_match('/Mobi|iPhone|iPod|Android/i', $agent) === 1 => 'mobile',
            default => 'computer',
        };
    }

    /** For example "Android, Chrome" */
    public static function browser(string $agent, bool $touch): string
    {
        $system = $touch && str_contains($agent, 'Macintosh') ? 'iPad' : self::first(self::SYSTEMS, $agent);
        return implode(', ', array_filter([$system, self::first(self::BROWSERS, $agent)]));
    }

    /** @param string $from the name in the link of an ad, or the website with the link. Empty means the visitor came directly. */
    public static function source(string $from, string $agent, string $own): string
    {
        $from = (string) preg_replace('/^www\./', '', strtolower(trim($from)));
        if ($from !== '' && $from !== preg_replace('/^www\./', '', strtolower($own)) && preg_match('/^[a-z0-9][a-z0-9_.\-]{0,59}$/', $from)) {
            foreach (self::SOURCES as $names => $name) {
                if (preg_match("/^($names)$/", $from)) {
                    return $name;
                }
            }
            return substr($from, 0, 40);
        }
        // Apps often hide where the visitor comes from, but their own browser gives it away.
        $app = self::first(self::BROWSERS, $agent);
        return str_ends_with($app, ' app') ? substr($app, 0, -4) : '';
    }

    private static function first(array $names, string $agent): string
    {
        foreach ($names as $re => $name) {
            if (preg_match("/$re/", $agent)) {
                return $name;
            }
        }
        return '';
    }
}
