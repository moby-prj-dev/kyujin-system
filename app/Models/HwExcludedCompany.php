<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ハローワーク求人を取り込まない事業所(hellowork:exclude-company で管理)
 */
class HwExcludedCompany extends Model
{
    protected $fillable = ['keyword', 'reason'];

    /** 照合用に、空白を除き・英数字は半角・カタカナは全角にそろえる */
    public static function normalize(?string $name): string
    {
        $s = mb_convert_kana((string) $name, 'asKV');
        return mb_strtolower(preg_replace('/\s+/u', '', $s));
    }

    /** 事業所名を受け取り、リストに当たるかを返す関数(1回の取り込みの間はリストを使い回す) */
    public static function matcher(): \Closure
    {
        $keywords = static::pluck('keyword')->map(fn($k) => static::normalize($k))->filter()->values()->all();

        return function (?string $companyName) use ($keywords): bool {
            $name = static::normalize($companyName);
            foreach ($keywords as $k) {
                if ($name !== '' && str_contains($name, $k)) {
                    return true;
                }
            }
            return false;
        };
    }
}
