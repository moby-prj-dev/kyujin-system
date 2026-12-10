<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 似たアピールポイント・勤務条件をまとめる(2026-12-10)
 * まとめられる側は削除せず非表示(is_active=0)にし、求人・応募の紐付けはまとめ先へ移す。
 * 求人ページに出す表示用タグ(job_listings.lp_tags)の名前も付けかえる。
 */
return new class extends Migration
{
    /** [まとめられる側のslug => まとめ先のslug] */
    private const APPEAL_MERGES = [
        'long_blank_ok'              => 'blank_ok',               // ブランク3年以上OK → ブランクOK
        'double_work'                => 'side_job_ok',            // Wワーク歓迎 → 副業・WワークOK
        'small_team'                 => 'home_like',              // 少人数職場 → 少人数でアットホームな職場
        'initial_training_support'   => 'license_support_appeal', // 初任者研修取得支援 → 資格取得支援あり
        'practical_training_support' => 'license_support_appeal', // 実務者研修取得支援 → 資格取得支援あり
    ];

    private const CONDITION_MERGES = [
        'mycar_commute'  => 'car_commute', // マイカー通勤OK → 車通勤OK
        'four_hours_day' => 'short_hours', // 1日4時間〜OK → 短時間勤務OK
    ];

    /** 非表示にするだけの勤務条件(使っている求人なし) */
    private const CONDITION_HIDE = [
        'bike_commute',    // バイク通勤OK
        'license_support', // 資格取得支援あり(アピールポイント側と重複)
    ];

    private const APPEAL_RENAMES = [
        'side_job_ok' => '副業・WワークOK',
        'home_like'   => '少人数でアットホームな職場',
    ];

    public function up(): void
    {
        DB::transaction(function () {
            $tagRenames = [];

            foreach (self::APPEAL_RENAMES as $slug => $name) {
                $old = DB::table('master_appeals')->where('slug', $slug)->value('name');
                if ($old && $old !== $name) {
                    $tagRenames[$old] = $name;
                    DB::table('master_appeals')->where('slug', $slug)->update(['name' => $name]);
                }
            }

            foreach (self::APPEAL_MERGES as $from => $to) {
                $tagRenames += $this->merge('master_appeals', 'appeal_id', ['job_appeals' => 'job_id', 'form_desired_appeals' => 'application_id'], $from, $to);
            }
            foreach (self::CONDITION_MERGES as $from => $to) {
                $tagRenames += $this->merge('master_conditions', 'condition_id', ['job_conditions' => 'job_id', 'form_desired_conditions' => 'application_id', 'line_condition_answers' => 'application_id'], $from, $to);
            }
            DB::table('master_conditions')->whereIn('slug', self::CONDITION_HIDE)->update(['is_active' => false]);

            $this->renameTags($tagRenames);
        });
    }

    /** @return array<string,string> 表示用タグの付けかえ [旧名 => 新名] */
    private function merge(string $master, string $fk, array $pivots, string $fromSlug, string $toSlug): array
    {
        $from = DB::table($master)->where('slug', $fromSlug)->first();
        $to   = DB::table($master)->where('slug', $toSlug)->first();
        if (! $from || ! $to) {
            return [];
        }

        foreach ($pivots as $table => $owner) {
            // まとめ先がすでに付いているものは重複になるので消し、残りをまとめ先へ移す
            $already = DB::table($table)->where($fk, $to->id)->pluck($owner);
            DB::table($table)->where($fk, $from->id)->whereIn($owner, $already)->delete();
            DB::table($table)->where($fk, $from->id)->update([$fk => $to->id]);
        }

        DB::table($master)->where('id', $from->id)->update(['is_active' => false]);

        return [$from->name => $to->name];
    }

    private function renameTags(array $renames): void
    {
        if (! $renames) {
            return;
        }
        $jobs = DB::table('job_listings')->whereNotNull('lp_tags')->where(function ($q) use ($renames) {
            foreach (array_keys($renames) as $old) {
                $q->orWhereRaw('JSON_CONTAINS(lp_tags, ?)', [json_encode($old, JSON_UNESCAPED_UNICODE)]);
            }
        })->get(['id', 'lp_tags']);

        foreach ($jobs as $job) {
            $tags = json_decode($job->lp_tags, true) ?: [];
            $new  = array_values(array_unique(array_map(fn($t) => $renames[$t] ?? $t, $tags)));
            DB::table('job_listings')->where('id', $job->id)->update(['lp_tags' => json_encode($new, JSON_UNESCAPED_UNICODE)]);
        }
    }

    public function down(): void
    {
        // 紐付けの付けかえは戻せない(どの求人が旧項目だったか記録していない)ので、表示・名前だけ戻す
        DB::table('master_appeals')->whereIn('slug', array_keys(self::APPEAL_MERGES))->update(['is_active' => true]);
        DB::table('master_conditions')->whereIn('slug', [...array_keys(self::CONDITION_MERGES), ...self::CONDITION_HIDE])->update(['is_active' => true]);
        DB::table('master_appeals')->where('slug', 'side_job_ok')->update(['name' => '副業OK']);
        DB::table('master_appeals')->where('slug', 'home_like')->update(['name' => 'アットホームな職場']);
    }
};
