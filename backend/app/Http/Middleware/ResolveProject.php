<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveProject
{
    public function handle(Request $request, Closure $next): Response
    {
        $project = $request->route('project');
        $organization = $request->attributes->get('organization');

        if (! $project || ! $organization || $project->organization_id !== $organization->id) {
            return response()->json([
                'data' => null,
                'meta' => ['request_id' => $request->attributes->get('request_id')],
                'errors' => [['field' => null, 'code' => 'not_found', 'message' => 'پروژه پیدا نشد.']],
            ], 404);
        }

        $request->attributes->set('project', $project);

        return $next($request);
    }
}
