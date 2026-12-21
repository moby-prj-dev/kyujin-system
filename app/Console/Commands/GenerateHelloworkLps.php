<?php

namespace App\Console\Commands;

use App\Models\Job;
use App\Models\JobJobType;
use App\Models\MasterArea;
use App\Models\MasterCondition;
use App\Models\MasterEmploymentType;
use App\Models\MasterJobType;
use App\Support\HwJobText;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateHelloworkLps extends Command
{
    protected $signature   = 'hellowork:generate-lps {--limit=5 : 作る求人ページの件数} {--regenerate : 既存のHW求人も含めて全件を作り直す(--limitは無視)}';
    protected $description = 'ハローワーク求人JSONから求人ページを作る(見出し・説明文は求人票の内容だけで作る。AIは使わない)';

    private const JSON_PATH = 'scripts/hellowork_okinawa_kaigo.json';

    public function handle(): int
    {
        $path = base_path(self::JSON_PATH);
        if (! file_exists($path)) {
            $this->error('JSONファイルが見つかりません: ' . $path);
            return self::FAILURE;
        }

        $limit       = (int) $this->option('limit');
        $regenerate  = (bool) $this->option('regenerate');
        $today       = now()->startOfDay();
        $areas       = MasterArea::where('prefecture', '沖縄県')->get();
        $empTypes    = MasterEmploymentType::all();
        $jobTypes    = MasterJobType::all();
        $conditions  = MasterCondition::all();

        // 既にDBに存在するHW求人番号(通常は「これらはスキップ」/再生成モードは対象)
        $existingNos = Job::where('source', 'hellowork')
            ->whereNotNull('hw_job_no')
            ->pluck('hw_job_no')
            ->all();

        // JSON読み込み: 期限内・受付年月日降順
        $all = collect(json_decode(file_get_contents($path), true))
            ->filter(function ($j) use ($today) {
                if (empty($j['紹介期限日'])) return false;
                try {
                    return Carbon::createFromFormat('Y年n月j日', $j['紹介期限日'])->gte($today);
                } catch (\Exception $e) {
                    return false;
                }
            });

        // 通常モードは既存をスキップ、作り直しモードはすでにある求人だけ(新しい求人は通常どおり1日の件数を守って足す)
        if ($regenerate) {
            $all = $all->filter(fn($j) => in_array($j['求人番号'] ?? null, $existingNos, true));
        } else {
            $all = $all->reject(function ($j) use ($existingNos) {
                $no = $j['求人番号'] ?? null;
                return $no !== null && in_array($no, $existingNos, true);
            });
        }

        // 取り込まない事業所(掲載停止の依頼・ケアエントリーに直接掲載している事業所)と、
        // 公開範囲を「ハローワークの求職者に限定」などにしている求人(事業所が一般公開を望んでいない)は除く
        $isExcluded = \App\Models\HwExcludedCompany::matcher();
        $skip = fn($j) => $isExcluded($j['事業所名'] ?? '') || ! HwJobText::isPublic($j);
        $skippedNos = $all->filter($skip)->pluck('求人番号')->filter()->values()->all();
        $all = $all->reject($skip);
        if ($skippedNos) {
            $this->line('取り込まない事業所・公開範囲が限定の求人のため除外: ' . count($skippedNos) . '件');
        }

        $all = $all
            ->sortByDesc(function ($j) {
                try {
                    return Carbon::createFromFormat('Y年n月j日', $j['受付年月日'] ?? '')->timestamp;
                } catch (\Exception $e) {
                    return 0;
                }
            });

        // limit適用は通常モードのみ(再生成は全件)
        if (!$regenerate) {
            $all = $all->take($limit);
        }

        $all = $all->values();

        if ($regenerate) {
            $this->info("【作り直しモード】全HW求人を対象: {$all->count()}件を処理します");

            // 載せない求人がすでにサイトに出ていたら隠す
            $hidden = Job::where('source', 'hellowork')->where('is_admin_hidden', false)
                ->whereIn('hw_job_no', $skippedNos)->update(['is_admin_hidden' => true]);
            // ハローワークのデータにもう無い求人は、求人票の内容で作り直せないので隠す(ほとんどは募集終了で、数日中に自動削除される)
            $jsonNos = collect(json_decode(file_get_contents($path), true))->pluck('求人番号')->filter()->all();
            $gone = Job::where('source', 'hellowork')->where('is_admin_hidden', false)
                ->whereNotIn('hw_job_no', $jsonNos)->update(['is_admin_hidden' => true]);
            $this->line("非表示にした求人: 公開範囲が限定など {$hidden}件 / ハローワークのデータに無い {$gone}件");
        } else {
            $this->info("既存HW求人: " . count($existingNos) . "件 / 今回追加: {$all->count()}件");
        }

        if ($all->isEmpty()) {
            $this->info('新規に追加すべきHW求人がありませんでした(期限切れ削除はcleanup-expiredが行います)。');
            return self::SUCCESS;
        }

        $created = $updated = $failed = 0;

        foreach ($all as $data) {
            try {
            $hwJobNo = $data['求人番号'] ?? null;
            if (! $hwJobNo) { $failed++; continue; }

            $jobTitle = $data['職種']   ?? '(職種不明)';
            $jobComp  = $data['事業所名'] ?? '(事業所不明)';
            $this->line("生成中: {$jobTitle} / {$jobComp}");

            $jobType   = $this->matchJobType($jobTypes, $data['職種'] ?? '');
            $area      = $this->matchArea($areas, $data['就業場所'] ?? '');
            $generated = HwJobText::build($data, $jobType?->name, $area?->name);

            $expiresAt = Carbon::createFromFormat('Y年n月j日', $data['紹介期限日']);
            $hwUrl = 'https://www.hellowork.mhlw.go.jp/kensaku/GECA110010.do'
                   . '?screenId=GECA110010&action=dispDetailBtn'
                   . '&kJNo=' . str_replace('-', '', $hwJobNo)
                   . '&kJKbn=1&fullPart=1';

            [$salaryType, $salaryMin, $salaryMax] = $this->parseSalary($data['賃金'] ?? '');

            $job   = Job::firstOrNew(['hw_job_no' => $hwJobNo]);
            $isNew = ! $job->exists;
            $job->fill([
                    'source'               => 'hellowork',
                    'hw_job_url'           => $hwUrl,
                    'company_name'         => mb_substr($data['事業所名'] ?? '', 0, 100),
                    'title'                => $generated['title'],
                    'seo_title'            => $generated['seo_title'],
                    'meta_description'     => $generated['meta_description'],
                    'description_generated'=> $generated['description'],
                    'work_hours'           => $generated['work_hours'],
                    'holidays'             => $generated['holidays'],
                    'salary_type'          => $salaryType,
                    'salary_min'           => $salaryMin,
                    'salary_max'           => $salaryMax,
                    'salary_note'          => $data['賃金'] ?? '',
                    'status'               => Job::STATUS_ACTIVE,
                    'contact_email'        => '',
                    'contact_phone'        => '',
                    'expires_at'           => $expiresAt,
                    'is_monitor'           => false,
                    'is_permanently_free'  => false,
            ]);
            if ($isNew) {
                // 作り直しのときに、管理画面で隠した求人を表に戻さないよう、新しく作るときだけ設定する
                $job->email_verified_at = now();
                $job->is_admin_hidden   = false;
            }
            $job->save();

            $job->jobAreas()->delete();
            if ($area) $job->jobAreas()->create(['area_id' => $area->id]);

            $job->jobEmploymentTypes()->delete();
            $empType = $this->matchEmploymentType($empTypes, $data['雇用形態'] ?? '');
            if ($empType) $job->jobEmploymentTypes()->create(['employment_type_id' => $empType->id]);

            $job->jobJobTypes()->delete();
            if ($jobType) $job->jobJobTypes()->create(['job_type_id' => $jobType->id]);

            $job->jobConditions()->delete();
            $matchedConditions = $this->matchConditions($conditions, $data);
            foreach ($matchedConditions as $condition) {
                $job->jobConditions()->create(['condition_id' => $condition->id]);
            }

            $isNew ? $created++ : $updated++;
            $this->line("  → 完了: {$generated['seo_title']}");
            } catch (\Throwable $e) {
                $failed++;
                $this->warn("  ✗ 失敗: " . ($data['求人番号'] ?? '?') . " - " . $e->getMessage());
                continue;
            }
        }

        $this->newLine();
        $this->info("完了: 新規{$created}件 / 更新{$updated}件 / 失敗{$failed}件");

        return self::SUCCESS;
    }

    private function parseSalary(string $salary): array
    {
        preg_match_all('/[\d,]+/', $salary, $matches);
        $nums = array_map(fn($n) => (int) str_replace(',', '', $n), $matches[0] ?? []);
        if (empty($nums)) return [null, null, null];
        $min  = $nums[0];
        $max  = $nums[1] ?? null;
        return [$min < 10000 ? 'hourly' : 'monthly', $min, $max];
    }

    private function matchArea($areas, string $location): ?MasterArea
    {
        foreach ($areas as $area) {
            if (str_contains($location, $area->name)) return $area;
        }
        return null;
    }

    private function matchConditions($conditions, array $data): array
    {
        $badges   = $data['こだわり条件'] ?? [];
        if (is_string($badges)) {
            $badges = array_values(array_filter(array_map('trim', preg_split('/[\r\n,、]+/u', $badges))));
        } elseif (!is_array($badges)) {
            $badges = [];
        }
        $holiday  = is_string($data['休日'] ?? null) ? $data['休日'] : '';
        $workTime = is_string($data['就業時間'] ?? null) ? $data['就業時間'] : '';

        // バッジ → MasterCondition名 のマッピング
        $badgeMap = [
            'マイカー通勤可'        => '車通勤OK',
            '通勤手当あり'          => '交通費全額支給',
            '時間外労働なし'        => '残業ほぼなし',
            '駅近（徒歩１０分以内）'=> '駅徒歩10分以内',
            '社会保険完備'          => '社会保険完備',
            '週休二日制（土日休）'  => '土日休み',
        ];

        $matched = [];

        // バッジから条件を特定
        foreach ($badges as $badge) {
            foreach ($badgeMap as $keyword => $condName) {
                if (str_contains($badge, $keyword)) {
                    $cond = $conditions->firstWhere('name', $condName);
                    if ($cond && ! in_array($cond->id, array_column($matched, 'id'))) {
                        $matched[] = $cond;
                    }
                }
            }
        }

        // 休日フィールドから土日休みを判定（バッジにない場合）
        if (str_contains($holiday, '土日') && ! $conditions->firstWhere('name', '土日休み')?->id) {
            $cond = $conditions->firstWhere('name', '土日休み');
            if ($cond && ! in_array($cond->id, array_column($matched, 'id'))) {
                $matched[] = $cond;
            }
        }

        // 就業時間に夜勤があるか判定
        if (preg_match('/00時00分〜|22時|23時|深夜/', $workTime)) {
            $cond = $conditions->firstWhere('name', '夜勤あり');
            if ($cond && ! in_array($cond->id, array_column($matched, 'id'))) {
                $matched[] = $cond;
            }
        }

        return $matched;
    }

    private function matchJobType($jobTypes, string $jobTitle): ?MasterJobType
    {
        $name = \App\Support\HwJobTypeMatcher::match($jobTitle);
        return $name ? $jobTypes->firstWhere('name', $name) : null;
    }

    private function matchEmploymentType($types, string $empType): ?MasterEmploymentType
    {
        $map = ['正社員以外' => '契約社員', '正社員' => '正社員', 'パート' => 'パート', '有期雇用' => '契約社員', '派遣' => '派遣社員'];
        foreach ($map as $keyword => $name) {
            if (str_contains($empType, $keyword)) return $types->firstWhere('name', $name);
        }
        return null;
    }
}
