<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Modules\Seo\Services\GscService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class IntegrationController extends Controller
{
    public function googleRedirect(Request $request, GscService $gsc)
    {
        $organization = $request->attributes->get('organization');
        $projectId = (string) $request->query('project_id');

        $project = Project::where('organization_id', $organization->id)->find($projectId);

        if (! $project) {
            return ApiResponse::error('پروژه پیدا نشد.', 'not_found', 404);
        }

        $clientId = app(\App\Services\SettingsService::class)->get('google.client_id') ?: config('services.google.client_id');

        if (! $clientId) {
            return ApiResponse::error('اتصال گوگل روی سرور پیکربندی نشده است.', 'not_configured', 422);
        }

        $state = Str::random(40);
        Cache::put('gsc:state:'.$state, [
            'project_id' => $project->id,
            'organization_id' => $organization->id,
        ], now()->addMinutes(10));

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => config('services.google.redirect'),
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/webmasters.readonly',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]);

        return ApiResponse::ok(['url' => 'https://accounts.google.com/o/oauth2/v2/auth?'.$query]);
    }

    public function googleCallback(Request $request, GscService $gsc)
    {
        $frontend = rtrim((string) config('jarist.frontend_url'), '/');
        $state = (string) $request->query('state');
        $code = (string) $request->query('code');

        $data = Cache::pull('gsc:state:'.$state);

        if (! $data || $code === '') {
            return redirect($frontend.'/app?gsc=error');
        }

        $clientSecret = app(\App\Services\SettingsService::class)->get('google.client_secret') ?: config('services.google.client_secret');

        $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => app(\App\Services\SettingsService::class)->get('google.client_id') ?: config('services.google.client_id'),
            'client_secret' => $clientSecret,
            'redirect_uri' => config('services.google.redirect'),
            'grant_type' => 'authorization_code',
        ]);

        if (! $tokenResponse->successful()) {
            return redirect($frontend.'/app?gsc=token_error');
        }

        $tokens = $tokenResponse->json();
        $project = Project::find($data['project_id']);

        if (! $project) {
            return redirect($frontend.'/app?gsc=project_missing');
        }

        $sitesResponse = Http::withToken($tokens['access_token'])
            ->get('https://searchconsole.googleapis.com/webmasters/v3/sites');

        $property = null;
        $siteHost = $project->mainSite()?->url;

        foreach ($sitesResponse->json('siteEntry', []) as $entry) {
            $candidate = $entry['siteUrl'] ?? null;
            if (! $candidate) {
                continue;
            }
            if ($siteHost && str_contains($candidate, parse_url($siteHost, PHP_URL_HOST) ?: '')) {
                $property = $candidate;
                break;
            }
            $property ??= $candidate;
        }

        if (! $property) {
            return redirect($frontend.'/app?gsc=no_property');
        }

        $record = $gsc->connect($project, $property, $tokens);
        $record->update([
            'access_token' => $tokens['access_token'] ?? null,
            'refresh_token' => $tokens['refresh_token'] ?? null,
        ]);

        try {
            $gsc->sync($record);
        } catch (\Throwable) {
            // token saved; sync can be retried from the UI or scheduler
        }

        return redirect($frontend.'/app/p/'.$project->id.'/seo?gsc=connected');
    }
}
