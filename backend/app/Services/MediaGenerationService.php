<?php

namespace App\Services;

use App\Models\MediaAsset;
use App\Models\MediaJob;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class MediaGenerationService
{
    public function __construct(
        private readonly ModelGatewayService $gateway,
        private readonly CreditService $credits,
    ) {}

    /**
     * @return list<MediaAsset>
     */
    public function generate(string $organizationId, ?Project $project, ?User $user, string $type, string $prompt): array
    {
        if (! in_array($type, ['image', 'video', 'audio'], true)) {
            throw new RuntimeException('نوع رسانه باید image، video یا audio باشد.');
        }

        $purpose = $type === 'image' ? 'image_generate' : ($type === 'video' ? 'video_generate' : 'tts');
        $credits = $type === 'image' ? 10 : ($type === 'video' ? 60 : 5);

        $job = MediaJob::create([
            'organization_id' => $organizationId,
            'project_id' => $project?->id,
            'type' => $type,
            'status' => 'running',
            'prompt' => $prompt,
            'started_at' => now(),
        ]);

        try {
            $result = $type === 'image'
                ? $this->gateway->image($purpose, $prompt)
                : ($type === 'video' ? $this->gateway->video($purpose, $prompt) : $this->gateway->tts($purpose, $prompt));

            $urls = $type === 'image' ? $result['images'] : ($type === 'video' ? $result['videos'] : []);
            $assets = [];

            if ($type === 'audio') {
                foreach ($result['audios'] as $index => $audio) {
                    $assets[] = $this->storeBytes(
                        $organizationId,
                        $project?->id,
                        $user,
                        'audio',
                        $prompt,
                        (string) $audio['mime'],
                        base64_decode($audio['data'], true) ?: '',
                        $index,
                    );
                }
            } else {
                foreach ($urls as $index => $url) {
                    $assets[] = $this->store($organizationId, $project?->id, $user, $type, $prompt, $url, $index);
                }
            }

            $this->credits->charge(
                \App\Models\Organization::findOrFail($organizationId),
                $credits,
                $type === 'image' ? 'تولید تصویر' : 'تولید ویدئو',
                'media:'.$job->id,
                ['type' => 'media_job', 'id' => $job->id],
                $user,
                $project?->id,
            );

            $job->update([
                'status' => 'completed',
                'asset_id' => $assets[0]->id ?? null,
                'finished_at' => now(),
                'params' => ['model' => $result['model'], 'cost_toman' => $result['cost_toman']],
            ]);

            return $assets;
        } catch (\Throwable $e) {
            $job->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500), 'finished_at' => now()]);
            throw $e;
        }
    }

    private function storeBytes(string $organizationId, ?string $projectId, ?User $user, string $type, string $prompt, string $mime, string $bytes, int $index): MediaAsset
    {
        if ($bytes === '') {
            throw new RuntimeException('فایل تولیدشده خالی است.');
        }

        $extension = match (true) {
            str_contains($mime, 'wav') => 'wav',
            str_contains($mime, 'mpeg') => 'mp3',
            str_contains($mime, 'ogg') => 'ogg',
            str_contains($mime, 'video') => 'mp4',
            default => 'bin',
        };

        $path = 'media/'.$organizationId.'/generated/'.now()->format('Y/m').'/'.Str::ulid().'.'.$extension;
        Storage::disk('local')->put($path, $bytes);

        return MediaAsset::create([
            'organization_id' => $organizationId,
            'project_id' => $projectId,
            'type' => $type,
            'title' => mb_substr($prompt, 0, 120).($index > 0 ? ' ('.($index + 1).')' : ''),
            'disk_path' => $path,
            'mime' => $mime,
            'size_bytes' => strlen($bytes),
            'hash' => hash('sha256', $bytes),
            'created_by' => $user?->id,
        ]);
    }

    private function store(string $organizationId, ?string $projectId, ?User $user, string $type, string $prompt, string $url, int $index): MediaAsset
    {
        $bytes = null;
        $mime = $type === 'image' ? 'image/png' : 'video/mp4';

        if (str_starts_with($url, 'data:')) {
            [$meta, $encoded] = explode(',', $url, 2);
            $mime = str_contains($meta, ';') ? explode(';', explode(':', $meta)[1])[0] : $mime;
            $bytes = base64_decode($encoded, true);
        } else {
            $response = Http::timeout(180)->get($url);
            if (! $response->successful()) {
                throw new RuntimeException('دریافت فایل تولیدشده ناموفق بود.');
            }
            $bytes = $response->body();
            $mime = $response->header('Content-Type') ?: $mime;
        }

        if (! $bytes) {
            throw new RuntimeException('فایل تولیدشده خالی است.');
        }

        $extension = $type === 'image' ? 'png' : 'mp4';
        $path = 'media/'.$organizationId.'/generated/'.now()->format('Y/m').'/'.Str::ulid().'.'.$extension;
        Storage::disk('local')->put($path, $bytes);

        return MediaAsset::create([
            'organization_id' => $organizationId,
            'project_id' => $projectId,
            'type' => $type,
            'title' => mb_substr($prompt, 0, 120).($index > 0 ? ' ('.($index + 1).')' : ''),
            'disk_path' => $path,
            'mime' => $mime,
            'size_bytes' => strlen($bytes),
            'hash' => hash('sha256', $bytes),
            'created_by' => $user?->id,
        ]);
    }
}
