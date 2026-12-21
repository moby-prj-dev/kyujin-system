<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentArticle extends Model
{
    /** 記事のカテゴリ(記事一覧の絞り込みボタンはこの順に並ぶ) */
    public const CATEGORIES = [
        'beginner'      => ['label' => '未経験・転職',       'icon' => 'bi-person-plus-fill'],
        'practical'     => ['label' => '介護・福祉の仕事術', 'icon' => 'bi-lightbulb-fill'],
        'job_type'      => ['label' => '職種別情報',         'icon' => 'bi-briefcase-fill'],
        'qualification' => ['label' => '資格・研修',         'icon' => 'bi-award-fill'],
        'area'          => ['label' => 'エリア情報',         'icon' => 'bi-geo-alt-fill'],
        'industry'      => ['label' => '業界情報',           'icon' => 'bi-bar-chart-fill'],
    ];

    protected $fillable = [
        'slug', 'category', 'title', 'h1', 'meta_description', 'body',
        'image_url', 'area_id', 'job_type_id', 'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    public function area(): BelongsTo
    {
        return $this->belongsTo(MasterArea::class, 'area_id');
    }

    public function jobType(): BelongsTo
    {
        return $this->belongsTo(MasterJobType::class, 'job_type_id');
    }

    public function scopePublished($query)
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }
}
