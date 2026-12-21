<!DOCTYPE html>
<html lang="ja">
<head>
@if(app()->environment('production'))
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','GTM-KLXGD5FL');</script>
    <!-- End Google Tag Manager -->
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=AW-18106143411"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', 'AW-18106143411');
    </script>
@endif
    <meta charset="UTF-8">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $job->seo_title }}</title>
    <meta name="description" content="{{ $job->meta_description }}">
    <meta property="og:title" content="{{ $job->seo_title }}">
    <meta property="og:description" content="{{ $job->meta_description }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ url('/images/ogp.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ url('/images/ogp.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/css/lp.css?v=20261221b">
    @php
        $empTypeMap = ['正社員' => 'FULL_TIME', 'パート' => 'PART_TIME', '契約社員' => 'CONTRACTOR', '派遣社員' => 'TEMPORARY'];
        $empTypesSchema = $job->jobEmploymentTypes->map(fn($e) => $empTypeMap[$e->employmentType->name] ?? 'OTHER')->values()->toArray();
        $areaName = $job->jobAreas->first()?->area?->name ?? '沖縄県';
        $salaryUnitMap = ['hourly' => 'HOUR', 'monthly' => 'MONTH'];
        $schema = [
            '@' . 'context'    => 'https://schema.org/',
            '@' . 'type'       => 'JobPosting',
            'title'       => $job->title,
            'description' => $job->source === 'hellowork'
                // ハローワーク求人: 求人票の仕事の内容・就業時間・休日をそのまま並べる
                ? mb_substr(collect([
                    $job->description_generated,
                    filled($job->work_hours) ? "【就業時間】\n" . $job->work_hours : null,
                    filled($job->holidays) ? "【休日】\n" . $job->holidays : null,
                    '※ハローワークインターネットサービスに公開されている求人情報をもとに掲載しています。',
                  ])->filter()->implode("\n\n"), 0, 1500)
                : mb_substr(strip_tags($job->description_generated ?? $job->meta_description ?? ''), 0, 500),
            'datePosted'  => $job->created_at->toDateString(),
            'employmentType' => count($empTypesSchema) ? $empTypesSchema : ['OTHER'],
            'hiringOrganization' => ['@' . 'type' => 'Organization', 'name' => $job->company_name],
            'jobLocation' => ['@' . 'type' => 'Place', 'address' => [
                '@' . 'type' => 'PostalAddress',
                'addressRegion'   => '沖縄県',
                'addressLocality' => $areaName,
                'addressCountry'  => 'JP',
            ]],
        ];
        if (filled($job->work_hours)) $schema['workHours'] = mb_substr($job->work_hours, 0, 200);
        if (filled($job->requirements)) $schema['qualifications'] = mb_substr($job->requirements, 0, 300);
        if ($job->expires_at) $schema['validThrough'] = $job->expires_at->toIso8601String();
        if ($job->salary_type && $job->salary_min) {
            $salaryValue = ['@' . 'type' => 'QuantitativeValue', 'minValue' => $job->salary_min, 'unitText' => $salaryUnitMap[$job->salary_type] ?? 'MONTH'];
            if ($job->salary_max) $salaryValue['maxValue'] = $job->salary_max;
            $schema['baseSalary'] = ['@' . 'type' => 'MonetaryAmount', 'currency' => 'JPY', 'value' => $salaryValue];
        }
    @endphp
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}</script>

    {{-- BreadcrumbList JSON-LD --}}
    @php
        $areaSlug = $job->jobAreas->first()?->area?->slug ?? null;
        $breadcrumb = [
            '@' . 'context' => 'https://schema.org',
            '@' . 'type'    => 'BreadcrumbList',
            'itemListElement' => array_values(array_filter([
                ['@' . 'type' => 'ListItem', 'position' => 1, 'name' => 'ホーム', 'item' => url('/')],
                ['@' . 'type' => 'ListItem', 'position' => 2, 'name' => '沖縄の求人一覧', 'item' => url('/jobs/okinawa')],
                $areaSlug ? ['@' . 'type' => 'ListItem', 'position' => 3, 'name' => $areaName . 'の求人', 'item' => url('/jobs/okinawa/' . $areaSlug)] : null,
                ['@' . 'type' => 'ListItem', 'position' => $areaSlug ? 4 : 3, 'name' => $job->title],
            ])),
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($breadcrumb, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}</script>

    {{-- FAQ JSON-LD (求人LPで頻出のQ&Aで検索リッチスニペット狙い) --}}
    @php
        $faqs = [];
        // Q1: 給与について
        if ($job->salaryText()) {
            $faqs[] = [
                '@' . 'type' => 'Question',
                'name'  => 'この求人の給与はいくらですか?',
                'acceptedAnswer' => ['@' . 'type' => 'Answer', 'text' => $job->salaryText() . ($job->salary_note ? '(' . mb_substr($job->salary_note, 0, 100) . ')' : '') . '(応募前に条件は必ずご確認ください)'],
            ];
        }
        // Q2: 応募方法
        if ($job->source === 'hellowork') {
            $faqs[] = [
                '@' . 'type' => 'Question',
                'name'  => 'この求人への応募方法は?',
                'acceptedAnswer' => ['@' . 'type' => 'Answer', 'text' => 'この求人はハローワーク経由で応募いただけます。ハローワークインターネットサービスの求人詳細ページよりお申込みください。'],
            ];
        } else {
            $applyMethod = 'LINE応募またはWebフォーム応募が可能です。';
            $faqs[] = [
                '@' . 'type' => 'Question',
                'name'  => 'この求人への応募方法は?',
                'acceptedAnswer' => ['@' . 'type' => 'Answer', 'text' => $applyMethod . '応募前に希望条件を確認するため、条件がマッチしない場合は代替求人をご案内しています。'],
            ];
        }
        // Q3: 事業所について
        $faqs[] = [
            '@' . 'type' => 'Question',
            'name'  => '事業所はどこにありますか?',
            'acceptedAnswer' => ['@' . 'type' => 'Answer', 'text' => $job->company_name . 'は沖縄県' . $areaName . 'に所在する事業所です。詳細な住所は応募後にお伝えいたします。'],
        ];
        // Q4: 雇用形態
        $empList = $job->jobEmploymentTypes->map(fn($e) => $e->employmentType?->name)->filter()->join('、');
        if ($empList) {
            $faqs[] = [
                '@' . 'type' => 'Question',
                'name'  => '雇用形態は何ですか?',
                'acceptedAnswer' => ['@' . 'type' => 'Answer', 'text' => $empList . 'の雇用形態で募集しています。' . ($job->source === 'hellowork' ? 'ハローワークで詳細をご確認ください。' : '')],
            ];
        }

        if (!empty($faqs)) {
            $faqSchema = [
                '@' . 'context' => 'https://schema.org',
                '@' . 'type'    => 'FAQPage',
                'mainEntity' => $faqs,
            ];
        }
    @endphp
    @if(!empty($faqSchema))
    <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}</script>
    @endif

    {{-- LocalBusiness JSON-LD (事業所ローカル検索対策) --}}
    @php
        $localBiz = [
            '@' . 'context' => 'https://schema.org',
            '@' . 'type'    => 'LocalBusiness',
            'name'     => $job->company_name,
            'address'  => [
                '@' . 'type' => 'PostalAddress',
                'addressRegion'   => '沖縄県',
                'addressLocality' => $areaName,
                'addressCountry'  => 'JP',
            ],
            'areaServed' => ['@' . 'type' => 'AdministrativeArea', 'name' => $areaName . '(沖縄県)'],
        ];
        // 業種分類(介護福祉・保育など)
        $jobTypeName = $job->jobJobTypes->first()?->jobType?->name ?? '';
        if (str_contains($jobTypeName, '看護') || str_contains($jobTypeName, '医療')) {
            $localBiz['@' . 'type'] = ['LocalBusiness', 'MedicalBusiness'];
        } elseif (str_contains($jobTypeName, '保育')) {
            $localBiz['@' . 'type'] = ['LocalBusiness', 'ChildCare'];
        }
    @endphp
    <script type="application/ld+json">{!! json_encode($localBiz, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}</script>
</head>
<body>
@if(app()->environment('production'))
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-KLXGD5FL"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
@endif

{{-- ナビ --}}
<nav class="site-nav">
    <div class="container d-flex justify-content-between align-items-center">
        <a href="/" class="brand">
            <img src="/images/logo.svg" alt="Care Entry ケア・エントリー" height="52">
        </a>
    </div>
</nav>

{{-- LPヘッダー --}}
<div class="lp-header">
    <div class="lp-wrap">
        {{-- パンくずリスト(画面表示。JSON-LDのBreadcrumbListと同じ階層) --}}
        <nav aria-label="パンくずリスト" style="font-size:0.75rem;opacity:0.9;margin-bottom:8px;line-height:1.6;">
            <a href="/" style="color:inherit;">ホーム</a>
            <span class="mx-1">›</span>
            @if(!empty($browse['area']))
                <a href="{{ route('seo.jobs.area', $browse['area']['slug']) }}" style="color:inherit;">{{ $browse['area']['name'] }}の求人</a>
            @else
                <a href="{{ route('seo.jobs.okinawa') }}" style="color:inherit;">沖縄の求人</a>
            @endif
            <span class="mx-1">›</span><span>この求人</span>
        </nav>
        <div class="area-badge"><i class="bi bi-geo-alt-fill"></i>{{ $job->jobAreas->first()?->area?->name ?? '未設定' }}</div>
        <h1>{{ $job->title }}</h1>
        @if($job->subtitle)
        <p class="mb-2 opacity-90" style="font-size:0.9rem;">{{ $job->subtitle }}</p>
        @endif
        <div class="meta-badges">
            @if($job->lp_tags)
                @foreach(array_slice($job->lp_tags, 0, 4) as $tag)
                    <span class="meta-badge badge-job-type">{{ $tag }}</span>
                @endforeach
            @endif
        </div>
    </div>
</div>

{{-- コンテンツ --}}
<div class="lp-content">
    <div class="lp-wrap">

        @if($job->photo_path)
        <img src="{{ asset('storage/' . $job->photo_path) }}" alt="{{ $job->company_name }}" class="job-photo" loading="lazy" width="800" height="450">
        @endif

        @if($job->source === 'hellowork')
        <div class="hw-source-note">
            <i class="bi bi-info-circle me-1"></i>この求人は、ハローワークインターネットサービスに公開されている求人情報{{ $job->hw_job_no ? '（求人番号 ' . $job->hw_job_no . '）' : '' }}をもとに掲載しています。内容は変わることがあるため、応募の前にハローワークの求人票で最新の情報をご確認ください。
            {{-- 事業所の人向け: 直接掲載の案内と、掲載をやめてほしいときの連絡先(控えめなバッジ) --}}
            <div class="hw-owner">
                <span class="hw-owner__label">この求人の事業所の方へ</span>
                <a href="{{ route('client') }}" class="hw-owner__badge">直接掲載について（無料）</a>
                <a href="{{ route('contact.show', ['subject' => '掲載停止のご依頼' . ($job->hw_job_no ? '（求人番号 ' . $job->hw_job_no . '）' : ''), 'company' => $job->company_name]) }}" class="hw-owner__badge" rel="nofollow">掲載の停止を希望する</a>
            </div>
        </div>
        @endif

        <div class="section-card">
            <div class="section-title"><i class="bi bi-briefcase-fill"></i> 求人情報</div>
            <div class="info-row">
                <span class="info-label"><i class="bi bi-building me-1 text-primary"></i>会社名</span>
                <span class="info-value">{{ $job->company_name }}</span>
            </div>
            @if($job->salary_type && $job->salary_min)
            <div class="info-row">
                <span class="info-label"><i class="bi bi-cash-stack me-1 text-primary"></i>給与</span>
                <span class="info-value">
                    {{ $job->salaryText() }}
                    @if($job->salary_note)
                    <div class="text-muted" style="font-size:0.85rem;font-weight:400;margin-top:2px;">{{ $job->salary_note }}</div>
                    @endif
                </span>
            </div>
            @endif
            @php $areaNames = $job->jobAreas->map(fn($a) => $a->area->name)->filter()->implode('・'); @endphp
            @if($areaNames)
            <div class="info-row">
                <span class="info-label"><i class="bi bi-geo-alt me-1 text-primary"></i>勤務地</span>
                <span class="info-value">{{ $areaNames }}</span>
            </div>
            @endif
            @php $jobTypeNames = $job->jobJobTypes->map(fn($j) => $j->jobType->name)->filter()->implode('・'); @endphp
            @if($jobTypeNames)
            <div class="info-row">
                <span class="info-label"><i class="bi bi-person-badge me-1 text-primary"></i>職種</span>
                <span class="info-value">{{ $jobTypeNames }}</span>
            </div>
            @endif
            @php $empNames = $job->jobEmploymentTypes->map(fn($e) => $e->employmentType->name)->filter()->implode('・'); @endphp
            @if($empNames)
            <div class="info-row">
                <span class="info-label"><i class="bi bi-building me-1 text-primary"></i>雇用形態</span>
                <span class="info-value">{{ $empNames }}</span>
            </div>
            @endif
            @if(filled($job->work_hours))
            <div class="info-row">
                <span class="info-label"><i class="bi bi-clock me-1 text-primary"></i>勤務時間</span>
                <span class="info-value" style="white-space:pre-line;">{{ $job->work_hours }}</span>
            </div>
            @endif
            @if(filled($job->holidays))
            <div class="info-row">
                <span class="info-label"><i class="bi bi-calendar-check me-1 text-primary"></i>休日・休暇</span>
                <span class="info-value" style="white-space:pre-line;">{{ $job->holidays }}</span>
            </div>
            @endif
            @if(filled($job->requirements))
            <div class="info-row">
                <span class="info-label"><i class="bi bi-patch-check me-1 text-primary"></i>応募資格</span>
                <span class="info-value" style="white-space:pre-line;">{{ $job->requirements }}</span>
            </div>
            @endif
        </div>

        @if($job->jobConditions->isNotEmpty())
        <div class="section-card">
            <div class="section-title"><i class="bi bi-check2-circle"></i> 勤務条件</div>
            <div class="tag-list">
                @foreach($job->jobConditions as $jc)
                    <span class="tag-item tag-condition">{{ $jc->condition->name }}</span>
                @endforeach
            </div>
        </div>
        @endif

        @php
            // 勤務条件・職種にすでに出ている項目は、アピールポイントに重ねて出さない
            $shownNames = $job->jobConditions->map(fn($jc) => $jc->condition?->name)
                ->merge($job->jobJobTypes->map(fn($j) => $j->jobType?->name))
                ->filter()->all();
            $appealTags = array_values(array_diff($job->lp_tags ?? [], $shownNames));
        @endphp
        @if(count($appealTags) > 0)
        <div class="section-card">
            <div class="section-title"><i class="bi bi-star-fill"></i> アピールポイント</div>
            <div class="tag-list">
                @foreach($appealTags as $tag)
                    <span class="tag-item tag-appeal">{{ $tag }}</span>
                @endforeach
            </div>
        </div>
        @endif

        @if($job->description_generated)
        <div class="section-card">
            <div class="section-title"><i class="bi bi-file-text"></i> {{ $job->source === 'hellowork' ? '仕事の内容（ハローワーク求人票より）' : '仕事内容・詳細' }}</div>
            <div class="seo-body-text">{{ $job->description_generated }}</div>
        </div>
        @endif

        @php
            // 「はい・いいえ」の質問(資格・免許など、応募できるかの確認)だけを出す。入社時期など自由に書く質問は応募のときだけ聞く
            $screenerTexts = collect($job->screener_questions ?? [])
                ->filter(fn($q) => ($q['type'] ?? 'yesno') === 'yesno')
                ->map(fn($q) => trim((string) ($q['q'] ?? '')))->filter()->values();
        @endphp
        @if($job->source !== 'hellowork' && $screenerTexts->isNotEmpty() && blank($job->requirements))
        {{-- 応募フォーム・LINEで聞かれる質問を先に見せる(応募できる人かどうか、応募前にわかるように)。応募資格が書かれている求人では、そちらを出すので出さない --}}
        <div class="section-card">
            <div class="section-title"><i class="bi bi-clipboard-check"></i> 応募の前にご確認ください</div>
            <p class="mb-2" style="font-size:0.85rem;color:#666;">応募の際に、次のことをお聞きします。</p>
            <ul class="screener-list">
                @foreach($screenerTexts as $text)
                <li>{{ $text }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        @if($job->source !== 'hellowork')
        <div class="section-card">
            <div class="section-title"><i class="bi bi-send-fill"></i> 応募方法</div>
            @if($job->canUseLine())
            <div class="apply-method-item">
                <div class="apply-icon apply-icon-line">
                    <svg class="line-icon" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.477 2 2 6.057 2 11.08c0 4.512 3.996 8.29 9.39 9.04.366.078.862.24.987.551.113.281.074.722.036 1.007l-.16.957c-.05.28-.228 1.098.964.599 1.193-.5 6.43-3.785 8.77-6.48C23.24 14.87 24 13.06 24 11.08 24 6.057 19.523 2 12 2z"/></svg>
                </div>
                <div>
                    <div class="apply-method-title">LINEで応募する</div>
                    <div class="apply-method-desc">普段お使いのLINEで、案内に沿ってお名前と電話番号を送るだけで応募できます。</div>
                </div>
            </div>
            @endif
            <div class="apply-method-item">
                <div class="apply-icon apply-icon-form"><i class="bi bi-pencil-square"></i></div>
                <div>
                    <div class="apply-method-title">フォームで応募する</div>
                    <div class="apply-method-desc">お名前・電話番号を入力するだけで応募完了。LINEを使わない方にも対応しています。</div>
                </div>
            </div>
            <div class="apply-flow">
                <div class="apply-flow-title">応募したあとの流れ</div>
                <ol>
                    <li>LINEかフォームで応募（お名前と電話番号を送ります）</li>
                    <li>事業所の担当者から、お電話などで連絡があります</li>
                    <li>面接の日程などを相談します。勤務時間やお休みなど、気になることはこのときに聞けます</li>
                </ol>
            </div>
            <p class="mb-0 mt-3" style="font-size:0.78rem;color:#aaa;text-align:center;">
                <i class="bi bi-shield-check me-1"></i>応募は無料です。個人情報は適切に管理されます。
            </p>
        </div>
        @endif

        {{-- おすすめ求人(PR) ※HW求人ページのみ・同エリアのスタンダード求人(自社求人ページには他社広告を出さない) --}}
        @if($job->source === 'hellowork')
            @include('partials.recommended_jobs', ['jobs' => $recommendedJobs ?? collect(), 'heading' => 'この地域のおすすめ求人', 'wrap' => 'section-card'])
            {{-- 直接応募できる求人(ベーシック・PRなし) ※PR枠の下 --}}
            @include('partials.recommended_jobs', ['jobs' => $directJobs ?? collect(), 'heading' => 'この地域で直接応募できる求人', 'wrap' => 'section-card', 'pr' => false, 'lead' => 'LINEやフォームから、事業所に直接応募できる求人です。'])
        @endif

        {{-- ほかの求人を探す(Google検索から直接来た人がサイト内の一覧に移れるように)
             ※ハローワーク求人のページのみ。直接掲載(有料顧客)のページから求職者を他社の求人へ流さない --}}
        @if(!empty($browse) && $job->source === 'hellowork')
        <div class="section-card">
            <div class="section-title"><i class="bi bi-search"></i> ほかの求人を探す</div>
            <div class="d-flex flex-column gap-2 mt-2">
                @if($browse['area'])
                <a href="{{ route('seo.jobs.area', $browse['area']['slug']) }}" style="display:flex;justify-content:space-between;align-items:center;padding:12px 14px;border:1px solid #d6e4f7;border-radius:8px;text-decoration:none;color:#1a1a2e;font-weight:700;font-size:0.92rem;">
                    <span><i class="bi bi-geo-alt-fill me-1" style="color:#1a73e8;"></i>{{ $browse['area']['name'] }}の介護・福祉求人を見る<span class="text-muted fw-normal ms-1">（{{ number_format($browse['area']['count']) }}件）</span></span>
                    <i class="bi bi-chevron-right" style="color:#1a73e8;"></i>
                </a>
                @endif
                @if($browse['type'])
                <a href="{{ route('seo.jobs.area_jobtype', [$browse['area']['slug'], $browse['type']['slug']]) }}" style="display:flex;justify-content:space-between;align-items:center;padding:12px 14px;border:1px solid #d6e4f7;border-radius:8px;text-decoration:none;color:#1a1a2e;font-weight:700;font-size:0.92rem;">
                    <span><i class="bi bi-briefcase-fill me-1" style="color:#1a73e8;"></i>{{ $browse['area']['name'] }}の{{ $browse['type']['name'] }}の求人を見る<span class="text-muted fw-normal ms-1">（{{ number_format($browse['type']['count']) }}件）</span></span>
                    <i class="bi bi-chevron-right" style="color:#1a73e8;"></i>
                </a>
                @endif
                <a href="{{ route('seo.jobs.okinawa') }}" style="display:flex;justify-content:space-between;align-items:center;padding:12px 14px;border:1px solid #d6e4f7;border-radius:8px;text-decoration:none;color:#1a1a2e;font-weight:700;font-size:0.92rem;">
                    <span><i class="bi bi-list-ul me-1" style="color:#1a73e8;"></i>沖縄の求人をすべて見る<span class="text-muted fw-normal ms-1">（{{ number_format($browse['total']) }}件）</span></span>
                    <i class="bi bi-chevron-right" style="color:#1a73e8;"></i>
                </a>
            </div>
        </div>
        @endif

        {{-- 関連記事(SEO内部リンク+滞在時間UP) --}}
        @if(!empty($relatedArticles) && $relatedArticles->count() > 0)
        <div class="section-card">
            <div class="section-title"><i class="bi bi-book-fill"></i> この求人に関連する情報記事</div>
            <div class="d-flex flex-column gap-2 mt-2">
                @foreach($relatedArticles as $art)
                    <a href="{{ route('articles.show', $art->slug) }}"
                       style="display:flex;align-items:center;gap:0.6rem;padding:10px 12px;background:#fff;border:1px solid #e5e9f0;border-radius:8px;text-decoration:none;color:#1a1a2e;transition:.15s;"
                       onmouseover="this.style.background='#f0f7ff';this.style.borderColor='#1a73e8';"
                       onmouseout="this.style.background='#fff';this.style.borderColor='#e5e9f0';">
                        <i class="bi bi-file-text-fill text-primary" style="flex-shrink:0;"></i>
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:700;font-size:0.88rem;line-height:1.35;">{{ $art->h1 ?: $art->title }}</div>
                            @if($art->area || $art->jobType)
                            <div style="font-size:0.72rem;color:#888;margin-top:2px;">
                                @if($art->area)<i class="bi bi-geo-alt-fill me-1"></i>{{ $art->area->name }}@endif
                                @if($art->jobType)・{{ $art->jobType->name }}@endif
                            </div>
                            @endif
                        </div>
                        <i class="bi bi-chevron-right text-muted" style="flex-shrink:0;font-size:0.78rem;"></i>
                    </a>
                @endforeach
            </div>
        </div>
        @endif

    </div>
</div>

{{-- フッター --}}
<footer class="site-footer" style="margin-bottom:160px;">
    <div class="container">
        <div class="mb-2">
            <strong style="color:#fff;">Care Entry</strong>
            <span class="ms-2">介護・福祉専門の成果報酬型求人サービス</span>
        </div>
        <div class="mb-3 d-flex justify-content-center gap-3 flex-wrap" style="font-size:0.8rem;">
            <a href="/company">運営者情報</a>
            <a href="{{ route('contact.show') }}">お問い合わせ</a>
            <a href="/privacy-policy">プライバシーポリシー</a>
            <a href="/terms">利用規約</a>
            <a href="/legal">特定商取引法に基づく表記</a>
        </div>
        <p class="mb-0">&copy; {{ date('Y') }} Care Entry. All rights reserved.</p>
    </div>
</footer>

{{-- 固定CTAバー --}}
<div class="cta-bar">
    <div class="cta-inner">
        @php $qs = request()->getQueryString() ? '?' . request()->getQueryString() : ''; @endphp
        @if($job->source === 'hellowork' && $job->hw_job_url)
            <a href="{{ $job->hw_job_url }}" target="_blank" rel="noopener"
               class="btn-line-apply" style="background:#e65100;" data-track="hw_apply">
                <i class="bi bi-box-arrow-up-right"></i>
                ハローワークで応募する
            </a>
            <p class="cta-note"><i class="bi bi-info-circle me-1"></i>ハローワークインターネットサービスのページに移動します</p>
        @else
            @if($job->canUseLine() && config('line.liff_id'))
                <a href="https://liff.line.me/{{ config('line.liff_id') }}/{{ $job->token }}" class="btn-line-apply" data-track="line_apply">
                    <svg class="line-icon" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.477 2 2 6.057 2 11.08c0 4.512 3.996 8.29 9.39 9.04.366.078.862.24.987.551.113.281.074.722.036 1.007l-.16.957c-.05.28-.228 1.098.964.599 1.193-.5 6.43-3.785 8.77-6.48C23.24 14.87 24 13.06 24 11.08 24 6.057 19.523 2 12 2z"/></svg>
                    LINEで応募する
                </a>
            @endif
            <a href="{{ route('lp.apply', $job->token) }}{{ $qs }}" class="btn-form-apply" data-track="form_apply">
                <i class="bi bi-pencil-square"></i>フォームで応募する
            </a>
            <p class="cta-note"><i class="bi bi-lock-fill me-1"></i>個人情報は安全に管理されます</p>
        @endif
    </div>
</div>

<script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<span hidden data-page-type="lp" data-page-job="{{ $job->id }}"></span>
@include('partials.click_tracker')
</body>
</html>
