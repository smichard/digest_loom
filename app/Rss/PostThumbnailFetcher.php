<?php

namespace App\Rss;

use App\Models\Post;
use App\Net\FetchException;
use App\Net\SafeHttp;
use Illuminate\Support\Facades\Storage;

class PostThumbnailFetcher
{
    /**
     * Image types that may be stored, mapped to their file extension.
     * SVG is excluded since it can contain script and is served from our origin.
     */
    protected const array IMAGE_EXTENSIONS = [
        'image/jpeg' => 'jpeg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/avif' => 'avif',
    ];

    /** The lengths of the columns the metadata is stored in. */
    protected const int MAX_TITLE_LENGTH = 1000;
    protected const int MAX_DESCRIPTION_LENGTH = 500;

    public function __construct(
        protected SafeHttp $http,
    ) {
    }

    public function fetchAndStoreForPost(Post $post): bool
    {
        try {
            $head = $this->getPageHead($post->url);
            $imageUrl = $this->imageUrl($head);
            $imageInfo = $imageUrl !== '' ? $this->downloadImageFromUrl($imageUrl) : null;
        } catch (FetchException) {
            // Refused or failed requests are logged by SafeHttp
            return false;
        }

        if (!$imageInfo) {
            return false;
        }

        $path = "thumbs/{$post->feed_id}/{$post->id}.{$imageInfo['extension']}";
        $complete = Storage::disk('public')->put($path, $imageInfo['data']);
        if (!$complete) {
            return false;
        }

        $post->thumbnail = $path;
        $post->save();

        return true;
    }

    /**
     * Read the page once for its title, description and image, and download the image.
     * A refused or failed request gives empty metadata instead of an exception, so the caller can still add the link.
     * @return array{title: string, description: string, image: null|array{extension: string, data: string}}
     */
    public function fetchMetadataForUrl(string $url): array
    {
        try {
            $head = $this->getPageHead($url);
        } catch (FetchException) {
            return ['title' => '', 'description' => '', 'image' => null];
        }

        try {
            $imageUrl = $this->imageUrl($head);
            $image = $imageUrl !== '' ? $this->downloadImageFromUrl($imageUrl) : null;
        } catch (FetchException) {
            $image = null;
        }

        return [
            'title' => $this->limited($this->ogTitle($head) ?: $this->htmlTitle($head), self::MAX_TITLE_LENGTH),
            'description' => $this->limited($this->ogDescription($head) ?: $this->metaDescription($head), self::MAX_DESCRIPTION_LENGTH),
            'image' => $image,
        ];
    }

    /**
     * @return null|array{extension: string, data: string}
     * @param array<string, string> $allowedTypes MIME types mapped to the extension to use
     * @throws FetchException
     */
    public function downloadImageFromUrl(string $url, array $allowedTypes = self::IMAGE_EXTENSIONS): ?array
    {
        $imageResponse = $this->http->get($url, (int) config('fetch.max_image_bytes'));
        if (!$imageResponse->successful()) {
            return null;
        }

        $imageData = $imageResponse->body();
        $tempFile = tmpfile();
        fwrite($tempFile, $imageData);
        $mimeType = mime_content_type($tempFile) ?: '';
        fclose($tempFile);

        $extension = $allowedTypes[$mimeType] ?? null;
        if (!$extension) {
            return null;
        }

        return ['data' => $imageData, 'extension' => $extension];
    }

    /**
     * Only the head matters, so a larger page is read up to the limit instead of being refused.
     * @throws FetchException
     */
    protected function getPageHead(string $url): string
    {
        $pageResponse = $this->http->get($url, (int) config('fetch.max_page_bytes'), truncate: true);

        return $pageResponse->successful() ? $pageResponse->body() : '';
    }

    protected function ogTitle(string $head): string
    {
        return $this->metaContent($head, 'property', 'og:title');
    }

    protected function htmlTitle(string $head): string
    {
        $matches = [];
        if (!preg_match('/<title[^<>]*>(.*?)<\/title>/is', $head, $matches)) {
            return '';
        }

        return $this->cleanText($matches[1]);
    }

    protected function ogDescription(string $head): string
    {
        return $this->metaContent($head, 'property', 'og:description');
    }

    protected function metaDescription(string $head): string
    {
        return $this->metaContent($head, 'name', 'description');
    }

    /**
     * The absolute URL of og:image, or '' when there is none or it is not a web address.
     */
    protected function imageUrl(string $head): string
    {
        $link = $this->metaContent($head, 'property', 'og:image');
        if (!str_starts_with($link, 'https://') && !str_starts_with($link, 'http://')) {
            return '';
        }

        return $link;
    }

    /**
     * The decoded content of the first meta tag whose attribute has the given value.
     */
    protected function metaContent(string $head, string $attribute, string $value): string
    {
        $tags = [];
        if (!preg_match_all('/<meta\s[^<>]*>/i', $head, $tags)) {
            return '';
        }

        $attributePattern = '/\b' . $attribute . '\s*=\s*["\']' . preg_quote($value, '/') . '["\']/i';
        $contentPattern = '/\bcontent\s*=\s*(["\'])(.*?)\1/is';
        foreach ($tags[0] as $tag) {
            if (!preg_match($attributePattern, $tag) || !preg_match($contentPattern, $tag, $content)) {
                continue;
            }

            return html_entity_decode($content[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return '';
    }

    /**
     * Untrusted page text: tags stripped, entities decoded and whitespace collapsed.
     */
    protected function cleanText(string $value): string
    {
        $text = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    protected function limited(string $value, int $length): string
    {
        return mb_substr($this->cleanText($value), 0, $length);
    }
}
