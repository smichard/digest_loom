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

    public function __construct(
        protected SafeHttp $http,
    ) {
    }

    public function fetchAndStoreForPost(Post $post): bool
    {
        try {
            $imageUrl = $this->getThumbLinkFromUrl($post->url);
            $imageInfo = $imageUrl ? $this->downloadImageFromUrl($imageUrl) : null;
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
     * @throws FetchException
     */
    protected function getThumbLinkFromUrl(string $url): string
    {
        // Only the head matters, so a larger page is read up to the limit instead of being refused
        $pageResponse = $this->http->get($url, (int) config('fetch.max_page_bytes'), truncate: true);
        if (!$pageResponse->successful()) {
            return '';
        }

        $postHead = $pageResponse->body();
        $metaMatches = [];
        $metaPattern = '/<meta [^<>]*property=["\']og:image["\'].*?>/';
        if (!preg_match($metaPattern, $postHead, $metaMatches)) {
            return '';
        }

        $linkMatches = [];
        $linkPattern = '/content=["\'](.*?)["\']/';
        if (!preg_match($linkPattern, $metaMatches[0], $linkMatches)) {
            return '';
        }

        $link = html_entity_decode($linkMatches[1]);

        if (!str_starts_with($link, 'https://') && !str_starts_with($link, 'http://')) {
            return '';
        }

        return $link;
    }
}
