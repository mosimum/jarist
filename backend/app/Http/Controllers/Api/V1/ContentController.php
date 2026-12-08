<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Approval;
use App\Models\ContentCalendarEntry;
use App\Models\ContentItem;
use App\Models\Project;
use App\Modules\Content\Services\ContentService;
use App\Services\CreditService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function __construct(
        private readonly ContentService $content,
        private readonly CreditService $credits,
    ) {}

    public function index(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $items = ContentItem::where('organization_id', $organization->id)
            ->when($request->query('project_id'), fn ($q, $id) => $q->where('project_id', $id))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->query('q'), fn ($q, $term) => $q->where('title', 'like', '%'.$term.'%'))
            ->orderByDesc('created_at')
            ->paginate(min((int) $request->query('per_page', 20), 100));

        return ApiResponse::paginated($items);
    }

    public function show(Request $request, ContentItem $item)
    {
        if ($item->organization_id !== $request->attributes->get('organization')->id) {
            return ApiResponse::error('محتوا پیدا نشد.', 'not_found', 404);
        }

        return ApiResponse::ok($item);
    }

    public function generate(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $data = $request->validate([
            'prompt' => ['required', 'string', 'max:1000'],
            'project_id' => ['nullable', 'string', 'exists:projects,id'],
        ]);

        $project = null;
        if ($data['project_id'] ?? null) {
            $project = Project::where('organization_id', $organization->id)->find($data['project_id']);
            if (! $project) {
                return ApiResponse::error('پروژه پیدا نشد.', 'not_found', 404);
            }
        }

        try {
            $this->credits->charge($organization, 3, 'تولید محتوا', null, null, $request->user(), $project?->id);
            $item = $this->content->generate($organization->id, $project, $request->user(), $data['prompt']);
        } catch (\RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), 'generation_failed', 422);
        }

        return ApiResponse::created($item);
    }

    public function update(Request $request, ContentItem $item)
    {
        if ($item->organization_id !== $request->attributes->get('organization')->id) {
            return ApiResponse::error('محتوا پیدا نشد.', 'not_found', 404);
        }

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:190'],
            'body' => ['sometimes', 'string'],
            'brief' => ['sometimes', 'string'],
            'meta_title' => ['sometimes', 'nullable', 'string', 'max:190'],
            'meta_description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'status' => ['sometimes', 'in:suggested,in_progress,review,approved,published,archived'],
        ]);

        $item->update($data);

        return ApiResponse::ok($item->fresh());
    }

    public function image(Request $request, ContentItem $item)
    {
        $organization = $request->attributes->get('organization');

        if ($item->organization_id !== $organization->id) {
            return ApiResponse::error('محتوا پیدا نشد.', 'not_found', 404);
        }

        try {
            $assets = app(\App\Services\MediaGenerationService::class)->generate(
                $organization->id,
                $item->project,
                $request->user(),
                'image',
                'Featured image for article: '.$item->title.'. Clean editorial style, Persian-friendly, no text.',
            );
        } catch (\Throwable $e) {
            return ApiResponse::error($e->getMessage(), 'image_failed', 422);
        }

        $meta = $item->meta ?? [];
        $meta['featured_image_id'] = $assets[0]->id ?? null;
        $item->update(['meta' => $meta]);

        return ApiResponse::created([
            'asset_id' => $assets[0]->id ?? null,
            'item' => $item->fresh(),
        ]);
    }

    public function publish(Request $request, ContentItem $item)
    {
        if ($item->organization_id !== $request->attributes->get('organization')->id) {
            return ApiResponse::error('محتوا پیدا نشد.', 'not_found', 404);
        }

        $site = $item->project?->mainSite();

        $approval = Approval::create([
            'organization_id' => $item->organization_id,
            'project_id' => $item->project_id,
            'requested_by' => $request->user()->id,
            'workspace' => 'content',
            'title' => 'انتشار: '.$item->title,
            'description' => 'انتشار محتوا روی سایت',
            'reason' => 'انتشار فقط با تأیید شما انجام می‌شود.',
            'risk' => 'medium',
            'credits' => 2,
            'permissions' => ['wordpress.publish'],
            'rollback_available' => true,
            'status' => 'pending',
            'payload' => [
                'action' => 'content_publish',
                'content_item_id' => $item->id,
                'site_id' => $site?->id,
                'channel' => 'wordpress',
            ],
            'expires_at' => now()->addDays(7),
        ]);

        $item->update(['status' => 'approved']);

        return ApiResponse::created(['approval_id' => $approval->id]);
    }

    public function calendar(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $entries = ContentCalendarEntry::where('organization_id', $organization->id)
            ->when($request->query('project_id'), fn ($q, $id) => $q->where('project_id', $id))
            ->orderBy('scheduled_for')
            ->paginate(50);

        return ApiResponse::paginated($entries);
    }

    public function storeCalendar(Request $request)
    {
        $organization = $request->attributes->get('organization');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'channel' => ['required', 'in:blog,instagram,telegram,linkedin,email'],
            'scheduled_for' => ['required', 'date'],
            'project_id' => ['nullable', 'string', 'exists:projects,id'],
            'content_item_id' => ['nullable', 'string', 'exists:content_items,id'],
        ]);

        $entry = ContentCalendarEntry::create([
            'organization_id' => $organization->id,
            'project_id' => $data['project_id'] ?? null,
            'content_item_id' => $data['content_item_id'] ?? null,
            'title' => $data['title'],
            'channel' => $data['channel'],
            'scheduled_for' => $data['scheduled_for'],
            'status' => 'planned',
        ]);

        return ApiResponse::created($entry);
    }
}
