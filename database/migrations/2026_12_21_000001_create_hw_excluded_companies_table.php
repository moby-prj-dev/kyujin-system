<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ハローワーク求人を取り込まない事業所のリスト
 * 掲載停止を頼まれた事業所や、ケアエントリーに直接掲載している事業所(同じ求人がHW経由と直接応募の2つ並ばないように)を入れる
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hw_excluded_companies', function (Blueprint $table) {
            $table->id();
            $table->string('keyword', 100)->comment('HWの事業所名に含まれる文字(空白・全角半角の違いは無視して照合)');
            $table->string('reason', 255)->nullable()->comment('入れた理由');
            $table->timestamps();
        });

        DB::table('hw_excluded_companies')->insert([
            'keyword'    => '訪問介護やすらぎ',
            'reason'     => 'ケアエントリーに直接掲載している事業所(合同会社やすらぎ・読谷村)',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('hw_excluded_companies');
    }
};
