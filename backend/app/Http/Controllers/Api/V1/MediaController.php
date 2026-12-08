<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\URL;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $assets = MediaAsset::where('organization_id', $organization->id)
            ->when($request->query('project_id'), fn ($q, $id) => $q->where('project_id', $id))
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->latest()
            ->paginate(30);

        return ApiResponse::paginated($assets, fn (MediaAsset $asset) => $this->serialize($asset));
    }

    public function upload(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $data = $request->validate([
            'file' => ['required', 'file', 'max:20480'],
            'project_id' => ['nullable', 'string', 'exists:projects,id'],
            'type' => ['nullable', 'in:image,video,audio,document'],
        ]);

        $file = $request->file('file');
        $mime = (string) $file->getMimeType();

        $type = $data['type'] ?? (str_starts_with($mime, 'image/') ? 'image' : (str_starts_with($mime, 'video/') ? 'video' : (str_starts_with($mime, 'audio/') ? 'audio' : 'document')));

        $allowed = [
            'image' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
            'video' => ['video/mp4', 'video/webm'],
            'audio' => ['audio/mpeg', 'audio/wav', 'audio/ogg'],
            'document' => ['application/pdf'],
        ];

        if (! in_array($mime, $allowed[$type] ?? [], true)) {
            return ApiResponse::error('نوع فایل مجاز نیست.', 'invalid_type', 422);
        }

        $path = $file->store('media/'.$organization->id.'/'.now()->format('Y/m'), 'local');

        $asset = MediaAsset::create([
            'organization_id' => $organization->id,
            'project_id' => $data['project_id'] ?? null,
            'type' => $type,
            'title' => $file->getClientOriginalName(),
            'disk_path' => $path,
            'mime' => $mime,
            'size_bytes' => $file->getSize(),
            'hash' => hash_file('sha256', $file->getRealPath()) ?: null,
            'created_by' => $request->user()->id,
        ]);

        return ApiResponse::created($this->serialize($asset));
    }

    public function show(Request $request, MediaAsset $asset)
    {
        if ($asset->organization_id !== $request->attributes->get('organization')->id) {
            return ApiResponse::error('فایل پیدا نشد.', 'not_found', 404);
        }

        return ApiResponse::ok($this->serialize($asset));
    }

    public function generate(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $data = $request->validate([
            'type' => ['required', 'in:image,video,audio'],
            'prompt' => ['required', 'string', 'max:2000'],
            'project_id' => ['nullable', 'string', 'exists:projects,id'],
        ]);

        $project = null;
        if ($data['project_id'] ?? null) {
            $project = \App\Models\Project::where('organization_id', $organization->id)->find($data['project_id']);
            if (! $project) {
                return ApiResponse::error('پروژه پیدا نشد.', 'not_found', 404);
            }
        }

        try {
            $assets = app(\App\Services\MediaGenerationService::class)->generate(
                $organization->id,
                $project,
                $request->user(),
                $data['type'],
                $data['prompt'],
            );
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'generation_failed', 422);
        }

        return ApiResponse::created(array_map(fn (MediaAsset $asset) => $this->serialize($asset), $assets));
    }

    public function inline(Request $request, MediaAsset $asset)
    {
        $disk = Storage::disk('local');
        if (! $disk->exists($asset->disk_path)) {
            abort(404);
        }

        return response()->file($disk->path($asset->disk_path), [
            'Content-Type' => $asset->mime ?: 'application/octet-stream',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function destroy(Request $request, MediaAsset $asset)
    {
        if ($asset->organization_id !== $request->attributes->get('organization')->id) {
            return ApiResponse::error('فایل پیدا نشد.', 'not_found', 404);
        }

        Storage::disk('local')->delete($asset->disk_path);
        $asset->delete();

        return ApiResponse::ok(['deleted' => true]);
    }

    public function download(Request $request, MediaAsset $asset)
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'لینک منقضی شده است.');
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($asset->disk_path)) {
            abort(404);
        }

        return $disk->download($asset->disk_path, $asset->title);
    }

    private function serialize(MediaAsset $asset): array
    {
        return [
            'id' => $asset->id,
            'project_id' => $asset->project_id,
            'type' => $asset->type,
            'title' => $asset->title,
            'mime' => $asset->mime,
            'size_bytes' => $asset->size_bytes,
            'url' => URL::temporarySignedRoute('media.asset', now()->addMinutes(30), ['asset' => $asset->id]),
            'created_at' => $asset->created_at,
        ];
    }
}
