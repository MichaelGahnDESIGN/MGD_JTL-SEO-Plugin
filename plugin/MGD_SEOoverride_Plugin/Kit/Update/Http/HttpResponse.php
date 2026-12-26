<?php

declare(strict_types=1);

namespace Plugin\MGD_SEOoverride_Plugin\Kit\Update\Http;

final class HttpResponse
{
    /** @param array<string,string> $headers ausgewählte Antwort-Kopfzeilen (klein geschrieben), nur x-mgd-* und x-checksum-sha256 */
    public function __construct(public readonly int $status, public readonly string $body = '', public readonly array $headers = [])
    {
    }
}
