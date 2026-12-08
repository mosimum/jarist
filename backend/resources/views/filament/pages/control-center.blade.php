<x-filament-panels::page>
    <style>
        .jc { --jc-lime:#C7F464; --jc-ink:#12160f; --jc-card:#1b2118; --jc-line:rgba(255,255,255,.09); color:#EDF2E8; }
        .jc * { box-sizing:border-box; }
        .jc-hero { position:relative; overflow:hidden; border-radius:26px; padding:30px 32px; background:
            radial-gradient(900px 320px at 88% -20%, rgba(199,244,100,.24), transparent 62%),
            radial-gradient(600px 260px at 0% 120%, rgba(138,180,248,.16), transparent 64%),
            linear-gradient(135deg,#141a12,#1d241a 58%,#182015);
            border:1px solid rgba(199,244,100,.22); }
        .jc-hero:after { content:""; position:absolute; inset:0; background-image:linear-gradient(rgba(255,255,255,.035) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.035) 1px,transparent 1px); background-size:34px 34px; mask-image:linear-gradient(90deg,transparent,#000 70%); pointer-events:none; }
        .jc-eyebrow { display:inline-flex; gap:8px; align-items:center; padding:6px 12px; border-radius:999px; background:rgba(199,244,100,.12); color:#D9FF9A; font-size:11px; font-weight:800; letter-spacing:.04em; }
        .jc-hero h1 { margin:14px 0 8px; font-size:30px; line-height:1.35; color:#F7FBEF; }
        .jc-hero p { margin:0; color:#AAB6A3; max-width:640px; line-height:1.9; font-size:13px; }
        .jc-hero-actions { display:flex; gap:10px; margin-top:20px; flex-wrap:wrap; }
        .jc-btn { display:inline-flex; align-items:center; gap:7px; padding:10px 16px; border-radius:12px; font-size:12px; font-weight:800; text-decoration:none; border:1px solid transparent; }
        .jc-btn.primary { background:var(--jc-lime); color:#182013; }
        .jc-btn.ghost { border-color:rgba(255,255,255,.16); color:#DCE5D7; background:rgba(255,255,255,.03); }
        .jc-kpis { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-top:16px; }
        .jc-kpi { border-radius:18px; padding:18px; background:var(--jc-card); border:1px solid var(--jc-line); position:relative; overflow:hidden; }
        .jc-kpi:before { content:""; position:absolute; inset-inline-start:0; top:14px; bottom:14px; width:3px; border-radius:4px; background:var(--tone,#C7F464); }
        .jc-kpi.lime { --tone:#C7F464; } .jc-kpi.sky { --tone:#8AB4F8; } .jc-kpi.violet { --tone:#C4A6FF; } .jc-kpi.amber { --tone:#E8C15A; }
        .jc-kpi span { color:#9FAB98; font-size:11px; }
        .jc-kpi strong { display:block; font-size:23px; margin:7px 0 4px; color:#F5F9EE; letter-spacing:-.2px; }
        .jc-kpi small { color:#7E8A78; font-size:10.5px; }
        .jc-grid { display:grid; grid-template-columns:1.65fr 1fr; gap:14px; margin-top:14px; }
        .jc-card { border-radius:20px; background:var(--jc-card); border:1px solid var(--jc-line); padding:20px; }
        .jc-card h2 { margin:0 0 4px; font-size:15px; color:#F4F8EC; }
        .jc-card .sub { color:#88957F; font-size:11px; margin-bottom:14px; display:block; }
        .jc-alerts { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; }
        .jc-alert { display:block; text-decoration:none; border-radius:12px; padding:10px 12px; background:rgba(255,255,255,.035); border:1px solid rgba(255,255,255,.06); }
        .jc-alert b { display:block; font-size:18px; color:#F4F8EC; }
        .jc-alert span { font-size:10.5px; color:#9AA792; }
        .jc-alert.warn b { color:#E8C15A; } .jc-alert.danger b { color:#FF8B7A; } .jc-alert.ok b { color:#C7F464; }
        .jc-quick { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
        .jc-quick a { display:flex; align-items:center; gap:8px; padding:11px 12px; border-radius:11px; background:rgba(199,244,100,.06); border:1px solid rgba(199,244,100,.12); color:#DDE6D7; text-decoration:none; font-size:11.5px; font-weight:700; }
        .jc-quick a:hover { background:rgba(199,244,100,.13); }
        .jc-quick i { width:6px; height:6px; border-radius:50%; background:var(--jc-lime); display:block; }
        .jc-table { width:100%; border-collapse:collapse; font-size:11.5px; }
        .jc-table th { text-align:right; color:#7E8A78; font-weight:600; padding:7px 0; border-bottom:1px solid rgba(255,255,255,.07); }
        .jc-table td { padding:9px 0; border-bottom:1px solid rgba(255,255,255,.045); color:#CFD8C9; }
        .jc-table tr:last-child td { border-bottom:0; }
        .jc-badge { display:inline-flex; padding:3px 8px; border-radius:999px; font-size:9.5px; font-weight:800; background:rgba(255,255,255,.07); color:#B9C4B2; }
        .jc-badge.completed,.jc-badge.active { background:rgba(199,244,100,.14); color:#D7FF9C; }
        .jc-badge.failed { background:rgba(255,110,90,.14); color:#FF9C8D; }
        .jc-badge.running { background:rgba(138,180,248,.16); color:#B8D4FF; }
        .jc-spend { margin-top:12px; padding:13px; border-radius:13px; background:rgba(138,180,248,.07); border:1px solid rgba(138,180,248,.14); display:flex; justify-content:space-between; color:#B7C4DC; font-size:11px; }
        .jc-spend b { color:#F0F6FF; font-size:15px; }
        .jc-foot { margin-top:14px; display:flex; justify-content:space-between; gap:12px; color:#77836F; font-size:10.5px; }
        @media (max-width:1100px){ .jc-kpis{grid-template-columns:1fr 1fr}.jc-grid{grid-template-columns:1fr} }
        @media (max-width:640px){ .jc-kpis,.jc-alerts,.jc-quick{grid-template-columns:1fr}.jc-hero{padding:22px}.jc-hero h1{font-size:23px} }
    </style>

    <div class="jc">
        <div class="jc-hero">
            <span class="jc-eyebrow">JARIST CONTROL CENTER</span>
            <h1>همه‌چیز در یک نگاه؛ از اعتبار تا اجرا.</h1>
            <p>پول، مشتری، پروژه، ایجنت و سلامت سیستم را از همین‌جا کنترل کنید. هر عدد قابل کلیک است و به جزئیات همان بخش می‌رود.</p>
            <div class="jc-hero-actions">
                <a class="jc-btn primary" href="/admin/payment-receipts">بررسی رسیدها</a>
                <a class="jc-btn ghost" href="/admin/ai-routing-rules">مسیریابی مدل‌ها</a>
                <a class="jc-btn ghost" href="/admin/invoices">مالی</a>
            </div>
        </div>

        <div class="jc-kpis">
            @foreach ($kpis as $kpi)
                <div class="jc-kpi {{ $kpi['tone'] }}">
                    <span>{{ $kpi['label'] }}</span>
                    <strong>{{ $kpi['value'] }}</strong>
                    <small>{{ $kpi['hint'] }}</small>
                </div>
            @endforeach
        </div>

        <div class="jc-grid">
            <div class="jc-card">
                <h2>مرکز هشدار</h2>
                <span class="sub">چیزهایی که امروز به توجه نیاز دارند</span>
                <div class="jc-alerts">
                    @foreach ($alerts as $alert)
                        <a class="jc-alert {{ $alert['tone'] }}" href="{{ $alert['url'] }}">
                            <b>{{ number_format($alert['value']) }}</b>
                            <span>{{ $alert['label'] }}</span>
                        </a>
                    @endforeach
                </div>
                <div class="jc-spend">
                    <span>هزینهٔ هوش مصنوعی این ماه</span>
                    <b>{{ number_format($aiSpend) }} تومان</b>
                </div>
            </div>

            <div class="jc-card">
                <h2>دسترسی سریع</h2>
                <span class="sub">کارهای پرتکرار مدیریتی</span>
                <div class="jc-quick">
                    @foreach ($quickLinks as $link)
                        <a href="{{ $link['url'] }}"><i></i>{{ $link['label'] }}</a>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="jc-grid">
            <div class="jc-card">
                <h2>آخرین اجراهای ایجنت</h2>
                <span class="sub">وضعیت و هزینهٔ اجراها</span>
                <table class="jc-table">
                    <thead><tr><th>اجرا</th><th>پروژه</th><th>وضعیت</th><th>اعتبار</th></tr></thead>
                    <tbody>
                    @forelse ($recentRuns as $run)
                        <tr>
                            <td>{{ \Illuminate\Support\Str::limit($run->title, 34) }}</td>
                            <td>{{ $run->project?->name ?? '—' }}</td>
                            <td><span class="jc-badge {{ $run->status->value }}">{{ $run->status->value }}</span></td>
                            <td>{{ number_format($run->cost_credits) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">هنوز اجرایی ثبت نشده.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="jc-card">
                <h2>پروژه‌های تازه</h2>
                <span class="sub">آخرین مشتریان</span>
                <table class="jc-table">
                    <thead><tr><th>پروژه</th><th>سایت</th><th>سازنده</th></tr></thead>
                    <tbody>
                    @forelse ($recentProjects as $project)
                        <tr>
                            <td>{{ \Illuminate\Support\Str::limit($project->name, 30) }}</td>
                            <td>{{ $project->sites_count }}</td>
                            <td>{{ $project->created_at?->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">هنوز پروژه‌ای ساخته نشده.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="jc-foot">
            <span>جاریست — مرکز کنترل داخلی</span>
            <span>{{ now()->format('Y/m/d H:i') }}</span>
        </div>
    </div>
</x-filament-panels::page>
