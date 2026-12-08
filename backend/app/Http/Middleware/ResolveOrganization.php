<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveOrganization
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'data' => null,
                'meta' => ['request_id' => $request->attributes->get('request_id')],
                'errors' => [['field' => null, 'code' => 'unauthenticated', 'message' => 'برای ادامه باید وارد حساب شوید.']],
            ], 401);
        }

        $organizationId = $request->header('X-Organization-Id')
            ?: $request->query('organization_id')
            ?: $request->route('organization');

        $organization = $organizationId
            ? Organization::query()->find($organizationId)
            : $user->defaultOrganization();

        if (! $organization || ! $organization->hasMember($user->id)) {
            return response()->json([
                'data' => null,
                'meta' => ['request_id' => $request->attributes->get('request_id')],
                'errors' => [['field' => null, 'code' => 'forbidden', 'message' => 'دسترسی به این حساب مجاز نیست.']],
            ], 403);
        }

        $request->attributes->set('organization', $organization);
        $request->attributes->set('organization_id', $organization->id);

        return $next($request);
    }
}
