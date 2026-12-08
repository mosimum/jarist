<?php

namespace App\Modules\Seo\Services;

use App\Services\WordPressConnectorService;

use App\Models\IndexNowSubmission;
use App\Models\Site;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class IndexNowService
{
    public function __construct(private readonly WordPressConnectorService $wordpress) {}

    /**
     * @param  list<string>  $urls
     */
    public function submit(Site $site, array $urls): IndexNowSubmission
    {
        $urls = array_values(array_unique(array_filter($urls, fn ($url) => is_string($url) && str_starts_with($url, 'http'))));

        if ($urls === []) {
            throw new RuntimeException('هیچ URL معتبری برای ارسال وجود ندارد.');
        }

        $host = parse_url($site->baseUrl(), PHP_URL_HOST);

        if (! $host) {
            throw new RuntimeException('دامنهٔ سایت معتبر نیست.');
        }

        try {
            $key = $this->wordpress->indexNowKey($site);
            $keyLocation = $site->baseUrl().'/wp-json/jarist/v1/indexnow-key';
        } catch (\Throwable $e) {
            throw new RuntimeException('کلید IndexNow از سایت دریافت نشد: '.$e->getMessage());
        }

        $submission = IndexNowSubmission::create([
            'site_id' => $site->id,
            'urls' => array_values($urls),
            'status' => 'pending',
        ]);

        try {
            $response = Http::acceptJson()->timeout(20)->post('https://api.indexnow.org/indexnow', [
                'host' => $host,
                'key' => $key,
                'keyLocation' => $keyLocation,
                'urlList' => array_slice($urls, 0, 10000),
            ]);

            $submission->update([
                'status' => $response->successful() ? 'submitted' : 'failed',
                'response_status' => $response->status(),
                'submitted_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $submission->update(['status' => 'failed', 'submitted_at' => now()]);
            throw new RuntimeException('ارسال به IndexNow ناموفق بود: '.$e->getMessage());
        }

        return $submission->fresh();
    }
}
