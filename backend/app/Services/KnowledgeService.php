<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Project;

class KnowledgeService
{
    public function accountSummary(Organization $organization, ?Project $project): string
    {
        $projects = $organization->projects()->count();
        $threads = $organization->projects()->withCount('threads')->get()->sum('threads_count');
        $approvals = \App\Models\Approval::where('organization_id', $organization->id)->where('status', 'pending')->count();
        $runs = \App\Models\AgentRun::where('organization_id', $organization->id)->count();

        $lines = [
            'وضعیت حساب شما:',
            '- اعتبار فعلی: '.number_format((int) $organization->credit_balance).' واحد',
            '- پروژه‌ها: '.$projects,
            '- گفت‌وگوها: '.$threads,
            '- اجراها: '.$runs,
            '- تأییدهای در انتظار: '.$approvals,
        ];

        if ($project) {
            $lines[] = '';
            $lines[] = 'پروژهٔ فعال: '.$project->name;
            $lines[] = 'سایت‌های متصل: '.$project->sites()->count();
        }

        return implode("\n", $lines);
    }
}
