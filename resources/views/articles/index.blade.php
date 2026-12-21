<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $categoryMeta  = \App\Models\ContentArticle::CATEGORIES;
        $categoryLabel = $category ? $categoryMeta[$category]['label'] : null;
    @endphp
    <title>{{ $categoryLabel ? $categoryLabel . 'の記事一覧｜介護・福祉お役立ち情報【沖縄】' : '介護・福祉お役立ち情報【沖縄エリア対応】' }}{{ $articles->currentPage() > 1 ? '（' . $articles->currentPage() . 'ページ目）' : '' }}｜Care Entry</title>
    <meta name="description" content="介護・福祉業界の仕事情報。職種別の仕事内容・給与相場、介護資格の取り方、未経験からの就職など、求職者向けの情報をまとめています(対応エリア:沖縄県)。">
    <link rel="canonical" href="{{ route('articles.index', array_filter(['category' => $category, 'page' => $articles->currentPage() > 1 ? $articles->currentPage() : null])) }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --color-primary: #1a73e8;
            --color-primary-dark: #0d47a1;
            --color-text: #2d2d2d;
            --color-muted: #6c757d;
            --color-border: #dee2e6;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Hiragino Kaku Gothic ProN', 'Hiragino Sans', 'Meiryo', sans-serif;
            color: var(--color-text); margin: 0; background: #f5f7fa;
        }
        .art-nav {
            background: #fff; border-bottom: 1px solid var(--color-border);
            padding: 12px 0; position: sticky; top: 0; z-index: 100;
            box-shadow: 0 1px 4px rgba(0,0,0,.06);
        }
        .art-nav__logo img { height: 40px; }
        .art-nav__link {
            font-size: 0.82rem; color: var(--color-muted); text-decoration: none;
            border: 1px solid var(--color-border); border-radius: 20px; padding: 6px 14px;
        }
        .art-nav__link:hover { background: #f8f9fa; color: var(--color-text); }

        .art-header {
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
            color: #fff; padding: 40px 0 36px;
        }
        .art-header__title { font-size: clamp(1.3rem, 3.5vw, 1.9rem); font-weight: 900; margin-bottom: 8px; }
        .art-header__desc { font-size: 0.93rem; opacity: .88; }

        .art-main { padding: 32px 0 60px; }

        .category-label {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 0.75rem; font-weight: 700;
            padding: 3px 10px; border-radius: 4px; margin-bottom: 14px;
        }
        .category-label--industry    { background: #e8f0fb; color: var(--color-primary); }
        .category-label--job_type    { background: #e8f5e9; color: #2e7d32; }
        .category-label--area        { background: #fff3e0; color: #e65100; }
        .category-label--qualification { background: #f3e5f5; color: #6a1b9a; }
        .category-label--beginner    { background: #e0f7fa; color: #00695c; }
        .category-label--practical   { background: #fff8e1; color: #8d6e00; }

        /* カテゴリの絞り込みボタン(スマホは横にスクロール) */
        .cat-filter { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 6px; margin-bottom: 20px; -webkit-overflow-scrolling: touch; }
        .cat-filter a {
            flex: 0 0 auto; font-size: 0.82rem; font-weight: 700; text-decoration: none;
            padding: 7px 14px; border-radius: 20px; border: 1.5px solid var(--color-border);
            background: #fff; color: var(--color-text); white-space: nowrap;
        }
        .cat-filter a:hover { border-color: var(--color-primary); color: var(--color-primary); }
        .cat-filter a.active { background: var(--color-primary); border-color: var(--color-primary); color: #fff; }
        .cat-filter .cnt { font-weight: 400; opacity: .75; margin-left: 4px; font-size: 0.75rem; }

        .article-card {
            background: #fff; border-radius: 12px; border: 1.5px solid var(--color-border);
            padding: 20px; margin-bottom: 14px; transition: .2s;
            text-decoration: none; color: var(--color-text); display: block;
        }
        .article-card:hover {
            box-shadow: 0 4px 16px rgba(26,115,232,.1);
            transform: translateY(-1px); color: var(--color-text);
            border-color: var(--color-primary);
        }
        .article-card__title { font-size: 1rem; font-weight: 800; margin-bottom: 8px; }
        .article-card__meta  { font-size: 0.8rem; color: var(--color-muted); }

        .section-title {
            font-size: 1rem; font-weight: 800; color: #1a1a2e;
            margin-bottom: 16px; padding-bottom: 8px;
            border-bottom: 2px solid var(--color-border);
        }

        .art-footer {
            background: #1a1a2e; color: #aaa; padding: 28px 0;
            font-size: 0.82rem; text-align: center;
        }
        .art-footer a { color: #aaa; text-decoration: none; }
        .art-footer a:hover { color: #fff; }
        .art-footer__links {
            display: flex; justify-content: center; flex-wrap: wrap;
            gap: 5px 16px; margin-bottom: 12px;
        }
    </style>
</head>
<body>

<nav class="art-nav">
    <div class="container d-flex justify-content-between align-items-center">
        <a href="{{ route('home') }}" class="art-nav__logo">
            <img src="/images/logo.svg" alt="Care Entry ケアエントリー">
        </a>
        <a href="{{ route('home') }}" class="art-nav__link">
            <i class="bi bi-house me-1"></i>トップへ
        </a>
    </div>
</nav>

<div class="art-header">
    <div class="container">
        <p style="font-size:0.78rem;opacity:.8;margin-bottom:10px;">
            <a href="{{ route('home') }}" style="color:rgba(255,255,255,.8);text-decoration:none;">ホーム</a>
            <span class="mx-1">›</span>
            @if($categoryLabel)
                <a href="{{ route('articles.index') }}" style="color:rgba(255,255,255,.8);text-decoration:none;">お役立ち情報</a><span class="mx-1">›</span>{{ $categoryLabel }}
            @else
                お役立ち情報
            @endif
        </p>
        <h1 class="art-header__title">介護・福祉お役立ち情報【沖縄エリア対応】</h1>
        <p class="art-header__desc">職種別の仕事内容・給与相場、資格取得、未経験からの就職など、求職者向けの情報をまとめています。</p>
    </div>
</div>

<div class="art-main">
    <div class="container">

        <nav class="cat-filter" aria-label="カテゴリで絞り込む">
            <a href="{{ route('articles.index') }}" class="{{ $category ? '' : 'active' }}">すべて<span class="cnt">{{ array_sum($categoryCounts) }}</span></a>
            @foreach($categoryMeta as $key => $meta)
                @if(($categoryCounts[$key] ?? 0) > 0)
                <a href="{{ route('articles.index', ['category' => $key]) }}" class="{{ $category === $key ? 'active' : '' }}"><i class="{{ $meta['icon'] }} me-1"></i>{{ $meta['label'] }}<span class="cnt">{{ $categoryCounts[$key] }}</span></a>
                @endif
            @endforeach
        </nav>


        @if($articles->isEmpty())
            <div class="text-center py-5 text-muted">
                <i class="bi bi-file-text" style="font-size:2rem;opacity:.3;display:block;margin-bottom:12px;"></i>
                <p>記事を準備中です</p>
            </div>
        @else
            <div class="row g-3 mb-4">
                @foreach($articles as $article)
                    @php $meta = $categoryMeta[$article->category] ?? ['label' => $article->category, 'icon' => 'bi-file-text']; @endphp
                    <div class="col-md-6">
                        <a href="{{ route('articles.show', $article->slug) }}" class="article-card">
                            <span class="category-label category-label--{{ $article->category }}">
                                <i class="{{ $meta['icon'] }}"></i>{{ $meta['label'] }}
                            </span>
                            <p class="article-card__title">{{ $article->h1 }}</p>
                            <p class="article-card__meta mb-0">
                                <i class="bi bi-calendar3 me-1"></i>{{ $article->published_at->format('Y年m月d日') }}
                            </p>
                        </a>
                    </div>
                @endforeach
            </div>

            <div class="d-flex justify-content-center">
                {{ $articles->links() }}
            </div>
        @endif

    </div>
</div>

<footer class="art-footer">
    <div class="container">
        <div class="mb-2">
            <strong style="color:#fff;">Care Entry（ケアエントリー）</strong>
            <span class="ms-2">介護・福祉専門の求人サービス【対応エリア:沖縄県】</span>
        </div>
        <div class="art-footer__links">
            <a href="{{ route('home') }}">求人を探す</a>
            <a href="{{ route('client') }}">求人掲載をお考えの方</a>
            <a href="{{ route('company') }}">運営者情報</a>
            <a href="{{ route('contact.show') }}">お問い合わせ</a>
            <a href="{{ route('privacy-policy') }}">プライバシーポリシー</a>
            <a href="{{ route('terms') }}">利用規約</a>
        </div>
        <p class="mb-0">&copy; {{ date('Y') }} Care Entry. All rights reserved.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// スマホで選んだカテゴリのボタンが画面の外に隠れないよう、横スクロールの位置を合わせる
(function () {
    var nav = document.querySelector('.cat-filter'), el = nav && nav.querySelector('a.active');
    if (el) nav.scrollLeft = el.offsetLeft - (nav.clientWidth - el.offsetWidth) / 2;
})();
</script>
</body>
</html>
