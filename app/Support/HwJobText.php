<?php

namespace App\Support;

/**
 * ハローワーク求人の見出し・説明文を、求人票の内容だけで作る(AIで文章を足さない)。
 * 以前はAIが「アットホームな職場」など求人票にないことまで書いていたため、2026-12-21 にこちらへ切り替えた。
 */
class HwJobText
{
    /** 事業所名を出さない設定の求人で、HW側に入っている文字 */
    public const HIDDEN_COMPANY = '公開していません';

    /**
     * 誰でも見られる公開範囲か(「１．事業所名等を含む求人情報を公開する」だけ)。
     * 「２．ハローワークの求職者に限定」「３．事業所名等を含まない」は、事業所が一般公開を望んでいないので載せない
     */
    public static function isPublic(array $data): bool
    {
        $scope = mb_convert_kana((string) ($data['公開範囲'] ?? ''), 'n');
        if ($scope === '') return true; // 項目がない古いデータは従来どおり
        return str_starts_with($scope, '1');
    }

    /**
     * @return array{title:string, seo_title:string, meta_description:string, description:string, work_hours:?string, holidays:?string}
     */
    public static function build(array $data, ?string $jobTypeName = null, ?string $areaName = null): array
    {
        $company = self::clean($data['事業所名'] ?? '');
        if (str_contains($company, self::HIDDEN_COMPANY)) $company = '';
        $job     = self::clean($data['職種'] ?? '') ?: '求人';
        $place   = $areaName ?: self::place($data['就業場所'] ?? '');
        $emp     = self::employment($data['雇用形態'] ?? '');
        $salary  = self::clean($data['賃金'] ?? '');

        // ページの見出し: 「介護職員（那覇市・正社員）」
        $paren = implode('・', array_filter([$place, $emp]));
        $title = $job . ($paren !== '' ? "（{$paren}）" : '');

        // ブラウザのタブ・求人カード用: 「〇〇苑 介護福祉士求人｜那覇市・正社員｜Care Entry」
        $seoJob   = $jobTypeName ?: $job;
        $seoTitle = trim(($company !== '' ? $company . ' ' : '') . $seoJob . '求人')
            . ($paren !== '' ? "｜{$paren}" : '') . '｜Care Entry';

        $meta = ($company !== '' ? "{$company}の" : '') . "{$job}の求人です"
            . ($paren !== '' ? "（{$paren}" . ($salary !== '' ? "・賃金 {$salary}" : '') . '）' : '')
            . '。ハローワークインターネットサービスに公開されている求人情報をもとに掲載しています。';

        return [
            'title'            => mb_substr($title, 0, 100),
            'seo_title'        => mb_substr($seoTitle, 0, 100),
            'meta_description' => mb_substr($meta, 0, 300),
            'description'      => trim((string) ($data['仕事の内容'] ?? '')),
            'work_hours'       => self::multiline($data['就業時間'] ?? null),
            'holidays'         => self::multiline($data['休日'] ?? null),
        ];
    }

    /** 「沖縄県国頭郡恩納村」→「恩納村」 */
    public static function place(?string $s): string
    {
        // 複数の勤務地が並んでいるときは最初の1つ
        $s = explode(' ', self::clean($s))[0];
        $s = preg_replace('/^沖縄県/u', '', $s);
        $s = preg_replace('/^[^郡市]{1,4}郡/u', '', $s);
        return mb_substr($s, 0, 20);
    }

    /** 「正社員/フル」→「正社員」、「有期雇用パート/パート」→「有期雇用パート」 */
    public static function employment(?string $s): string
    {
        return self::clean(explode('/', (string) $s)[0]);
    }

    /** 1行の項目: 空白をそろえる */
    private static function clean(?string $s): string
    {
        return trim(preg_replace('/[\s　]+/u', ' ', (string) $s));
    }

    /** 複数行の項目: 行はそのまま・前後の空白だけ取る */
    private static function multiline(?string $s): ?string
    {
        $s = trim((string) $s);
        return $s === '' ? null : mb_substr($s, 0, 1000);
    }
}
