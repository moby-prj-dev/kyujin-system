<?php

namespace App\Support;

use App\Models\Job;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * 沖縄全体×職種ページへのリンク一覧(沖縄で掲載中の求人がある職種のみ・件数の多い順)。
 * トップページ・沖縄の求人一覧・職種ページで共用する。1時間キャッシュ(プリミティブのみ)
 */
class JobTypeLinks
{
    /** @return array<int, array{name: string, slug: string, count: int}> */
    public static function get(): array
    {
        return Cache::remember('seo_jobs_jobtype_links:v1', now()->addHour(), function () {
            $jobIds = Job::active()
                ->whereNotNull('email_verified_at')
                ->where('is_admin_hidden', false)
                ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->whereHas('jobAreas.area', fn($q) => $q->where('prefecture', '沖縄県'))
                ->pluck('job_listings.id');

            return DB::table('job_job_types')
                ->join('master_job_types', 'job_job_types.job_type_id', '=', 'master_job_types.id')
                ->whereIn('job_job_types.job_id', $jobIds)
                ->where('master_job_types.is_active', true)
                ->groupBy('master_job_types.id', 'master_job_types.name', 'master_job_types.slug')
                ->orderByDesc(DB::raw('COUNT(*)'))
                ->select('master_job_types.name', 'master_job_types.slug', DB::raw('COUNT(*) as count'))
                ->get()
                ->map(fn($r) => ['name' => (string) $r->name, 'slug' => (string) $r->slug, 'count' => (int) $r->count])
                ->all();
        });
    }
}
