<?php

namespace App\Console\Commands;

use App\Models\HwExcludedCompany;
use App\Models\Job;
use Illuminate\Console\Command;

/**
 * ハローワーク求人を取り込まない事業所リストの管理
 *   一覧:  php artisan hellowork:exclude-company
 *   追加:  php artisan hellowork:exclude-company "事業所名の一部" --reason="掲載停止の依頼(12/21電話)"
 *   削除:  php artisan hellowork:exclude-company "事業所名の一部" --remove
 * 追加すると、すでに載っているその事業所のHW求人も非表示にする
 */
class ExcludeHelloworkCompany extends Command
{
    protected $signature   = 'hellowork:exclude-company {keyword? : 事業所名の一部} {--reason= : 入れた理由} {--remove : リストから外す}';
    protected $description = 'ハローワーク求人を取り込まない事業所リストの一覧・追加・削除';

    public function handle(): int
    {
        $keyword = trim((string) $this->argument('keyword'));

        if ($keyword === '') {
            $rows = HwExcludedCompany::orderBy('id')->get();
            $this->table(['ID', '事業所名(一部)', '理由', '追加日'], $rows->map(fn($r) => [$r->id, $r->keyword, $r->reason, $r->created_at?->format('Y-m-d')]));
            return self::SUCCESS;
        }

        if ($this->option('remove')) {
            $n = HwExcludedCompany::where('keyword', $keyword)->delete();
            $this->info($n ? "リストから外しました: {$keyword}(非表示にした求人は、次に取り込まれたときに表示に戻ります)" : "リストにありません: {$keyword}");
            return self::SUCCESS;
        }

        HwExcludedCompany::firstOrCreate(['keyword' => $keyword], ['reason' => $this->option('reason')]);

        $isExcluded = HwExcludedCompany::matcher();
        $targets = Job::where('source', 'hellowork')->where('is_admin_hidden', false)->get(['id', 'company_name', 'title'])
            ->filter(fn($j) => $isExcluded($j->company_name));
        foreach ($targets as $job) {
            $job->update(['is_admin_hidden' => true]);
            $this->line("  非表示: #{$job->id} {$job->company_name} / {$job->title}");
        }
        $this->info("リストに入れました: {$keyword}(非表示にした求人 {$targets->count()}件)");

        return self::SUCCESS;
    }
}
