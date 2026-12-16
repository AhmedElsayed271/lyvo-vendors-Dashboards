<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductVideo extends Model
{
    use HasFactory;

    protected $table = 'product_videos';

    public $guarded = [];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public const PROVIDER_YOUTUBE = 'youtube';
    public const PROVIDER_VIMEO = 'vimeo';

    //relations
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    //helpers
    public function getEmbedUrlAttribute()
    {
        if ($this->provider === self::PROVIDER_YOUTUBE) {
            return 'https://www.youtube.com/embed/' . $this->video_id;
        }

        if ($this->provider === self::PROVIDER_VIMEO) {
            return 'https://player.vimeo.com/video/' . $this->video_id;
        }

        return null;
    }

    /**
     * Parse a YouTube or Vimeo URL.
     *
     * Supports youtube.com watch/embed/shorts/live, youtu.be short links and
     * vimeo.com/{id} / player.vimeo.com/video/{id} links.
     *
     * @return array{provider:string, video_id:string}|null
     */
    public static function parse($url)
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $host = preg_replace('/^(www\.|m\.)/', '', $host) ?? $host;
        $path = trim((string) ($parts['path'] ?? ''), '/');
        $segments = $path === '' ? [] : explode('/', $path);

        if (in_array($host, ['youtube.com', 'youtube-nocookie.com'], true)) {
            $videoId = null;

            if (($segments[0] ?? '') === 'watch' && !empty($parts['query'])) {
                parse_str((string) $parts['query'], $query);
                $videoId = $query['v'] ?? null;
            } elseif (in_array($segments[0] ?? '', ['embed', 'shorts', 'live'], true)) {
                $videoId = $segments[1] ?? null;
            }

            if ($videoId && preg_match('/^[A-Za-z0-9_-]{6,20}$/', (string) $videoId)) {
                return [
                    'provider' => self::PROVIDER_YOUTUBE,
                    'video_id' => (string) $videoId,
                ];
            }

            return null;
        }

        if ($host === 'youtu.be') {
            $videoId = $segments[0] ?? null;

            if ($videoId && preg_match('/^[A-Za-z0-9_-]{6,20}$/', (string) $videoId)) {
                return [
                    'provider' => self::PROVIDER_YOUTUBE,
                    'video_id' => (string) $videoId,
                ];
            }

            return null;
        }

        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true)) {
            // The numeric id is the last path segment (before player.vimeo.com/video/{id}).
            $videoId = null;

            foreach (array_reverse($segments) as $segment) {
                if (ctype_digit((string) $segment)) {
                    $videoId = (string) $segment;
                    break;
                }
            }

            if ($videoId !== null && $videoId !== '') {
                return [
                    'provider' => self::PROVIDER_VIMEO,
                    'video_id' => $videoId,
                ];
            }

            return null;
        }

        return null;
    }
}
