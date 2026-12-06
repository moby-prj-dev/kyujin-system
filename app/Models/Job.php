<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Job extends Model
{
    use SoftDeletes;
    protected $table = 'job_listings';
    protected $fillable = ['source','hw_job_no','hw_job_url','company_name','title','seo_title','subtitle','lp_tags','meta_description','description_generated','free_text','salary_type','salary_min','salary_max','salary_note','work_hours','holidays','requirements','photo_path','status','is_admin_hidden','is_monitor','is_permanently_free','is_featured','featured_started_at','plan','plan_started_at','plan_locked_until','free_downgrade_used_at','monitor_ends_at','admin_memo','admin_memo_updated_at','token','contact_email','secondary_emails','screener_questions','contact_phone','expires_at','paused_at','email_verification_token','email_verified_at','trial_warning_sent_at','expired_notified_at','continued_at','continue_notified_at','recruiting_checked_at'];

    const SALARY_TYPES = [
        'monthly' => '月給',
        'hourly'  => '時給',
        'daily'   => '日給',
        'yearly'  => '年収',
        'other'   => 'その他',
    ];

    // 管理ページの鍵なので、配列・JSON化したときに出さない
    protected $hidden = ['manage_token'];

    protected $casts = [
        'expires_at'            => 'datetime',
        'paused_at'             => 'datetime',
        'email_verified_at'     => 'datetime',
        'continued_at'          => 'datetime',
        'continue_notified_at'  => 'datetime',
        'recruiting_checked_at' => 'datetime',
        'plan_started_at'       => 'datetime',
        'plan_locked_until'     => 'datetime',
        'free_downgrade_used_at' => 'datetime',
        'lp_tags'               => 'array',
        'secondary_emails'      => 'array',
        'screener_questions'    => 'array',
        'is_monitor'            => 'boolean',
        'is_permanently_free'   => 'boolean',
        'is_featured'           => 'boolean',
        'featured_started_at'   => 'datetime',
        'monitor_ends_at'       => 'datetime',
    ];

    const STATUS_PENDING = 'pending';
    const STATUS_DRAFT   = 'draft';
    const STATUS_ACTIVE  = 'active';
    const STATUS_PAUSED  = 'paused';
    const STATUS_CLOSED  = 'closed';
    const STATUS_EXPIRED = 'expired';

    const PLAN_BASIC    = 'basic';
    const PLAN_STANDARD = 'standard';
    const STANDARD_MAX_JOBS = 3;

    public function isStandard(): bool { return $this->plan === self::PLAN_STANDARD; }

    /**
     * スタンダード「露出拡大」(おすすめ求人・PR表記)の対象か
     * 自社求人・スタンダード・公開中・メール認証済・非表示でない・掲載期限内
     * ※ scopePrEligible と条件を揃えること
     */
    public function isPrEligible(): bool
    {
        return $this->source === 'care_entry'
            && $this->isStandard()
            && $this->isActive()
            && $this->email_verified_at !== null
            && !$this->is_admin_hidden
            && (!$this->expires_at || $this->expires_at->isFuture());
    }

    /** isPrEligible() のクエリ版 */
    public function scopePrEligible($q)
    {
        return $q->where('status', self::STATUS_ACTIVE)
            ->where('source', 'care_entry')
            ->where('plan', self::PLAN_STANDARD)
            ->whereNotNull('email_verified_at')
            ->where('is_admin_hidden', false)
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /**
     * カード・一覧・メール等に表示する求人タイトル
     * seo_title はページの<title>用で末尾に「｜Care Entry」が付くため、表示時は省く
     */
    public function displayTitle(): string
    {
        $title = $this->seo_title ?: $this->title;
        return trim(preg_replace('/\s*[｜|]\s*Care Entry\s*$/u', '', (string) $title));
    }

    /**
     * 求人カード用のタイトル(カードには会社名と勤務地が別の行に出るので、タイトルで繰り返さない)
     * 直接掲載の求人は掲載者が付けたタイトルをそのまま出す。
     * ハローワーク求人は「会社名 職種求人｜市町村」の方が職種が分かりやすいので displayTitle() のまま
     */
    public function cardTitle(): string
    {
        if ($this->source !== 'hellowork' && $this->title && $this->title !== '（生成中）') {
            return $this->title;
        }
        return $this->displayTitle();
    }

    /** カードで目立たせるアピールポイント(求職者に響きやすい順) */
    private const HIGHLIGHT_TAGS = [
        '未経験OK', '無資格OK', '日勤のみ', '残業ほぼなし', '土日休み', '高時給', '賞与あり',
        'ブランクOK', '扶養内勤務OK', '短時間勤務OK', 'シフト相談OK', '週1日〜OK', '週2日〜OK', '週3日〜OK',
        '車通勤OK', 'マイカー通勤OK', '寮・社宅あり', '資格取得支援あり', '処遇改善手当あり', '新規オープン施設',
        '正社員登用あり', '研修充実', '交通費全額支給', '社会保険完備',
    ];

    /**
     * PRカード等に出すアピールポイント(最大$limit個)。優先リストに一致するものを先に、足りなければ登録順で補う
     *
     * @return string[]
     */
    public function highlightTags(int $limit = 3): array
    {
        $tags = array_values(array_filter((array) ($this->lp_tags ?? []), 'is_string'));
        if (empty($tags)) {
            return [];
        }
        $picked = array_values(array_intersect(self::HIGHLIGHT_TAGS, $tags));
        $rest   = array_values(array_diff($tags, $picked));
        return array_slice(array_merge($picked, $rest), 0, $limit);
    }

    /** LINE応募は全プランで利用可(ハローワーク求人は対象外) */
    public function canUseLine(): bool { return $this->source !== 'hellowork'; }

    public function notificationEmails(): array
    {
        $primary = $this->contact_email ? [$this->contact_email] : [];
        $extras  = is_array($this->secondary_emails) ? $this->secondary_emails : [];
        return array_values(array_unique(array_filter(array_merge($primary, $extras))));
    }

    /**
     * スタンダード月額請求の初回請求日(翌月1日起算)
     * 案A: 翌月起算ルール - plan_started_at の翌月1日から月額料金が発生
     */
    public function nextBillingDate(): ?\Carbon\Carbon
    {
        if (!$this->isStandard() || !$this->plan_started_at) {
            return null;
        }
        return $this->plan_started_at->copy()->addMonthNoOverflow()->startOfMonth();
    }

    /**
     * プラン変更ロック中か(悪用防止:30日クールダウン)
     */
    public function isPlanLocked(): bool
    {
        return $this->plan_locked_until && $this->plan_locked_until->isFuture();
    }

    /**
     * スタンダードの無料期間中(月額がかかり始める前)に、ロック中でもベーシックへ戻せるか。
     * お試しで使って合わなかった場合に料金をかけずにやめられるようにする。1回だけ(繰り返して無料で使い続けるのを防ぐ)
     */
    public function canFreeDowngrade(): bool
    {
        $billingStart = $this->nextBillingDate();
        if ($billingStart === null || now()->gte($billingStart) || $this->free_downgrade_used_at !== null) {
            return false;
        }
        // 1つの掲載主につき1回限り(同じ連絡先の別の求人で使っていないか)
        return ! static::where('contact_email', $this->contact_email)
            ->whereNotNull('free_downgrade_used_at')
            ->exists();
    }

    /**
     * プラン変更後の再ロック期間(日数)
     */
    const PLAN_LOCK_DAYS = 30;

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (Job $job) {
            if (empty($job->token)) { $job->token = Str::random(32); }
            // 管理ページ専用(公開の求人ページURLの token とは別にする)
            if (empty($job->manage_token)) { $job->manage_token = Str::random(48); }
        });
    }

    public function jobAreas(): HasMany { return $this->hasMany(JobArea::class); }
    public function jobJobTypes(): HasMany { return $this->hasMany(JobJobType::class); }
    public function jobEmploymentTypes(): HasMany { return $this->hasMany(JobEmploymentType::class); }
    public function jobConditions(): HasMany { return $this->hasMany(JobCondition::class); }
    public function jobAppeals(): HasMany { return $this->hasMany(JobAppeal::class); }
    public function billingAgreement(): HasOne { return $this->hasOne(BillingAgreement::class); }
    public function applications(): HasMany { return $this->hasMany(Application::class); }
    public function billings(): HasMany { return $this->hasMany(Billing::class); }
    public function emailVerificationTokens(): HasMany { return $this->hasMany(EmailVerificationToken::class); }
    public function lineEntryTokens(): HasMany { return $this->hasMany(LineEntryToken::class); }

    public function salaryText(): string
    {
        if (!$this->salary_type || !$this->salary_min) return '';

        $label = self::SALARY_TYPES[$this->salary_type] ?? 'その他';
        $min   = number_format($this->salary_min) . '円';

        if ($this->salary_max) {
            return $label . ' ' . $min . '〜' . number_format($this->salary_max) . '円';
        }

        return $label . ' ' . $min . '〜';
    }

    public function scopeActive($q) { return $q->where('status', self::STATUS_ACTIVE); }
    public function scopeByToken($q, string $token) { return $q->where('token', $token); }
    public function isActive(): bool { return $this->status === self::STATUS_ACTIVE; }
    public function hasValidAgreement(): bool { return $this->billingAgreement()->exists(); }
}
