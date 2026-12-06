<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 掲載フォームに「勤務時間」「休日・休暇」「応募資格」(いずれも任意)を追加
 * ほかの求人サイトでは必ずある項目で、求職者が最初に確かめる情報のため
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            $table->text('work_hours')->nullable()->after('salary_note')->comment('勤務時間(任意)');
            $table->text('holidays')->nullable()->after('work_hours')->comment('休日・休暇(任意)');
            $table->text('requirements')->nullable()->after('holidays')->comment('応募資格(任意)');
        });
    }

    public function down(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            $table->dropColumn(['work_hours', 'holidays', 'requirements']);
        });
    }
};
