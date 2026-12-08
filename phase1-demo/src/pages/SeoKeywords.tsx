import { useMemo, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { ArrowLeft, Bot, Filter, Globe, Layers, Plus, Search, Sparkles, Target } from 'lucide-react'
import { Badge, Button, Card, CardHeader, Progress, Stat } from '../components/ui'
import { SeoNav } from '../components/SeoNav'
import { useDemo } from '../context/DemoContext'
import { useProject } from '../context/ProjectContext'
import { useApiQuery } from '../hooks/useApi'
import { api } from '../lib/api'

const tabs = [
  { id: 'discover', label: 'کشف کلمه' },
  { id: 'gap', label: 'شکاف محتوا' },
  { id: 'competitors', label: 'رقبا' },
] as const

const intentLabel: Record<string, string> = {
  informational: 'اطلاعاتی',
  commercial: 'تجاری',
  transactional: 'خرید',
  navigational: 'ناوبری',
}

const intentTone: Record<string, 'neutral' | 'brand' | 'info' | 'success' | 'warning'> = {
  informational: 'info',
  commercial: 'brand',
  transactional: 'success',
  navigational: 'neutral',
}

const statusLabel: Record<string, string> = {
  new: 'بدون صفحه',
  planned: 'در برنامه',
  in_content: 'در تولید',
  published: 'منتشرشده',
  ignored: 'نادیده',
}

interface KeywordRow {
  id: string
  keyword: string
  intent: string
  volume: number
  difficulty: number
  opportunity: number
  source: string
  position: number | null
  status: string
}

interface CompetitorRow {
  id: string
  domain: string
  shared_keywords: number
  authority: number
  meta?: { title_samples?: string[]; last_analyzed_at?: string; status_code?: number }
}

export function SeoKeywords() {
  const { showToast } = useDemo()
  const { activeProject } = useProject()
  const [params, setParams] = useSearchParams()
  const rawTab = params.get('tab')
  const tab = tabs.some((item) => item.id === rawTab) ? (rawTab as (typeof tabs)[number]['id']) : 'discover'

  const keywords = useApiQuery<KeywordRow[]>(
    activeProject ? `/projects/${activeProject.id}/seo/keywords?per_page=200` : null,
    [activeProject?.id],
  )

  const discover = async () => {
    if (!activeProject) {
      showToast('ابتدا پروژه را انتخاب کنید.', 'warning')
      return
    }
    try {
      const result = await api.post<{ created: number; total: number }>(`/projects/${activeProject.id}/seo/keywords/discover`)
      showToast(`${result.created} کلمهٔ تازه کشف شد.`, 'success')
      await keywords.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  if (!activeProject) {
    return (
      <div className="page">
        <Card><CardHeader title="ابتدا پروژه را انتخاب کنید" subtitle="کشف کلمه روی سایت پروژه اجرا می‌شود." /><Link to="/app"><Button>بازگشت</Button></Link></Card>
      </div>
    )
  }

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">سئو · کلمات کلیدی</span>
          <h1>{tab === 'competitors' ? 'رقبا با چه چیزی رتبه می‌گیرند؟' : tab === 'gap' ? 'کجا جواب نداریم؟' : 'کلماتی که ارزش نوشتن دارند'}</h1>
          <p className="muted">منبع: محتوای سایت، Search Console و رقبا · پروژهٔ {activeProject.name}</p>
        </div>
        <div className="page-actions">
          <Button variant="secondary" onClick={() => void discover()}><Search size={16} /> تحقیق مجدد</Button>
          <Button onClick={() => setParams({ tab: 'gap' })}><Plus size={16} /> برنامهٔ محتوا</Button>
        </div>
      </div>

      <SeoNav />

      <div className="j-seo-tabs" role="tablist" aria-label="بخش‌های کلمات کلیدی">
        {tabs.map((item) => (
          <button
            key={item.id}
            role="tab"
            aria-selected={tab === item.id}
            className={`j-seo-tab ${tab === item.id ? 'active' : ''}`}
            onClick={() => setParams({ tab: item.id })}
          >
            {item.label}
          </button>
        ))}
      </div>

      {tab === 'discover' ? <DiscoverView keywords={keywords.data ?? []} loading={keywords.loading} /> : null}
      {tab === 'gap' ? <GapView keywords={keywords.data ?? []} /> : null}
      {tab === 'competitors' ? <CompetitorsView projectId={activeProject.id} showToast={showToast} /> : null}
    </div>
  )
}

function DiscoverView({ keywords, loading }: { keywords: KeywordRow[]; loading: boolean }) {
  const [intent, setIntent] = useState('all')
  const [onlyMissing, setOnlyMissing] = useState(false)

  const visible = useMemo(
    () =>
      keywords
        .filter((item) => intent === 'all' || item.intent === intent)
        .filter((item) => !onlyMissing || item.status === 'new')
        .sort((a, b) => b.opportunity - a.opportunity),
    [keywords, intent, onlyMissing],
  )

  const missing = keywords.filter((item) => item.status === 'new').length
  const aeo = keywords.filter((item) => item.intent === 'informational').length
  const clusters = new Set(keywords.map((item) => item.keyword.split(' ').slice(0, 2).join(' '))).size

  return (
    <>
      <div className="stat-grid">
        <Stat label="عبارت کشف‌شده" value={keywords.length.toLocaleString('fa-IR')} change="واقعی" tone="brand" hint="از محتوا و GSC" icon={<Search size={18} />} />
        <Stat label="بدون صفحه" value={missing.toLocaleString('fa-IR')} change="فرصت" tone="success" hint="نیازمند محتوا" icon={<Target size={18} />} />
        <Stat label="مناسب پاسخ AI" value={aeo.toLocaleString('fa-IR')} change="AEO" tone="brand" hint="نیت اطلاعاتی" icon={<Bot size={18} />} />
        <Stat label="خوشهٔ تقریبی" value={clusters.toLocaleString('fa-IR')} change="قابل برنامه‌ریزی" tone="neutral" hint="بر اساس عبارت" icon={<Layers size={18} />} />
      </div>

      <Card>
        <div className="audit-toolbar">
          <div className="j-filter-chips" aria-label="فیلتر نیت">
            <button type="button" className={intent === 'all' ? 'active' : ''} onClick={() => setIntent('all')}>همه</button>
            {Object.entries(intentLabel).map(([key, label]) => (
              <button key={key} type="button" className={intent === key ? 'active' : ''} onClick={() => setIntent(key)}>{label}</button>
            ))}
          </div>
          <div className="audit-toolbar-right">
            <button type="button" className={`j-switch-chip ${onlyMissing ? 'active' : ''}`} aria-pressed={onlyMissing} onClick={() => setOnlyMissing((value) => !value)}>
              فقط بدون صفحه
            </button>
            <span className="muted small"><Filter size={14} /> {visible.length.toLocaleString('fa-IR')} عبارت</span>
          </div>
        </div>

        <div className="table-wrap">
          <table className="data-table">
            <thead>
              <tr><th>عبارت</th><th>نیت</th><th>حجم</th><th>سختی</th><th>رتبه</th><th>اولویت</th><th /></tr>
            </thead>
            <tbody>
              {visible.map((item) => (
                <tr key={item.id}>
                  <td>
                    <div className="j-term-cell"><strong>{item.keyword}</strong></div>
                    <span className="j-cell-sub">{statusLabel[item.status] ?? item.status} · {item.source}</span>
                  </td>
                  <td><Badge tone={intentTone[item.intent] ?? 'neutral'}>{intentLabel[item.intent] ?? item.intent}</Badge></td>
                  <td className="mono-cell">{item.volume.toLocaleString('fa-IR')}</td>
                  <td className="mono-cell">{item.difficulty}</td>
                  <td className="mono-cell">{item.position ?? '—'}</td>
                  <td>
                    <div className="j-meter">
                      <Progress value={item.opportunity} tone={item.opportunity >= 85 ? 'success' : item.opportunity >= 70 ? 'brand' : 'warning'} />
                      <span>{item.opportunity}</span>
                    </div>
                  </td>
                  <td><Link to="/app/seo/content" className="j-table-action">ساخت محتوا</Link></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        {loading ? <div className="j-empty-inline">در حال دریافت…</div> : null}
        {!loading && visible.length === 0 ? <div className="j-empty-inline">هنوز عبارتی کشف نشده است. «تحقیق مجدد» را بزنید.</div> : null}
      </Card>

      <Card className="j-agent-suggest">
        <span className="j-agent-suggest-icon"><Sparkles size={18} /></span>
        <div>
          <strong>پیشنهاد ایجنت</strong>
          <p>از میان عبارات بدون صفحه، بالاترین اولویت را انتخاب کنید و بریف مقاله را بسازید. پس از تأیید، محتوا روی سایت منتشر می‌شود.</p>
          <Link to="/app/content"><Button size="sm">ساخت محتوا</Button></Link>
        </div>
      </Card>
    </>
  )
}

function GapView({ keywords }: { keywords: KeywordRow[] }) {
  const groups = [
    { key: 'new', label: 'بدون صفحه', tone: 'danger' as const },
    { key: 'planned', label: 'در برنامه', tone: 'neutral' as const },
    { key: 'in_content', label: 'در تولید', tone: 'brand' as const },
    { key: 'published', label: 'منتشرشده', tone: 'success' as const },
  ]

  return (
    <>
      <div className="stat-grid">
        {groups.map((group) => (
          <Stat
            key={group.key}
            label={group.label}
            value={keywords.filter((item) => item.status === group.key).length.toLocaleString('fa-IR')}
            change={group.key === 'new' ? 'اولویت' : group.key === 'published' ? 'بدون اقدام' : 'در جریان'}
            tone={group.tone}
            hint="عبارت"
            icon={<Layers size={18} />}
          />
        ))}
      </div>

      <Card>
        <CardHeader title="نقشهٔ شکاف محتوا" subtitle="بر اساس وضعیت واقعی کلمات" />
        <div className="j-gap-list">
          {groups.map((group) => {
            const items = keywords.filter((item) => item.status === group.key).sort((a, b) => b.opportunity - a.opportunity)
            const share = keywords.length ? (items.length / keywords.length) * 100 : 0
            return (
              <div key={group.key} className="j-gap-row">
                <div className="j-gap-head">
                  <strong>{group.label}</strong>
                  <span className="muted small">{items.length.toLocaleString('fa-IR')} عبارت · {Math.round(share)}٪</span>
                </div>
                <Progress value={share} tone={group.key === 'new' ? 'danger' : group.key === 'published' ? 'success' : 'brand'} />
                <div className="j-gap-terms">
                  {items.slice(0, 8).map((item) => <span key={item.id} className="j-term-pill">{item.keyword}</span>)}
                  {items.length > 8 ? <span className="j-term-pill">+{items.length - 8}</span> : null}
                </div>
              </div>
            )
          })}
        </div>
      </Card>
    </>
  )
}

function CompetitorsView({ projectId, showToast }: { projectId: string; showToast: (message: string, tone?: 'success' | 'warning' | 'danger' | 'info') => void }) {
  const [domain, setDomain] = useState('')
  const [busy, setBusy] = useState(false)
  const competitors = useApiQuery<CompetitorRow[]>(`/projects/${projectId}/seo/competitors`, [projectId])

  const add = async () => {
    const clean = domain.replace(/^https?:\/\//, '').replace(/\/$/, '').trim()
    if (!clean) {
      showToast('دامنهٔ رقیب را وارد کنید.', 'warning')
      return
    }
    setBusy(true)
    try {
      await api.post(`/projects/${projectId}/seo/competitors`, { domain: clean })
      setDomain('')
      showToast(`«${clean}» تحلیل شد.`, 'success')
      await competitors.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setBusy(false)
    }
  }

  const analyze = async (id: string) => {
    try {
      await api.post(`/projects/${projectId}/seo/competitors/${id}/analyze`)
      showToast('تحلیل رقیب به‌روز شد.', 'success')
      await competitors.refresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    }
  }

  return (
    <>
      <Card className="j-competitor-add">
        <div>
          <strong>رقیب تازه اضافه کنید</strong>
          <p className="muted small">صفحه‌های عمومی رقیب خوانده می‌شود و عنوان‌های آن استخراج می‌شود.</p>
        </div>
        <div className="j-inline-form">
          <input value={domain} onChange={(event) => setDomain(event.target.value)} placeholder="example.ir" dir="ltr" />
          <Button onClick={() => void add()} disabled={busy}><Plus size={16} /> افزودن رقیب</Button>
        </div>
      </Card>

      <div className="j-competitor-grid">
        {(competitors.data ?? []).map((competitor) => (
          <Card key={competitor.id} className="j-competitor-card">
            <div className="j-competitor-head">
              <span className="j-competitor-icon"><Globe size={17} /></span>
              <div>
                <strong dir="ltr">{competitor.domain}</strong>
                <span>{competitor.meta?.last_analyzed_at ? 'تحلیل‌شده' : 'در صف'}</span>
              </div>
              <Badge tone={competitor.authority >= 80 ? 'danger' : competitor.authority > 0 ? 'warning' : 'neutral'}>
                {competitor.authority > 0 ? `قدرت ${competitor.authority}` : 'در صف'}
              </Badge>
            </div>
            <div className="j-competitor-stats">
              <div><span>عبارت مشترک</span><strong>{competitor.shared_keywords.toLocaleString('fa-IR')}</strong></div>
              <div><span>نمونه عنوان</span><strong>{competitor.meta?.title_samples?.length ?? 0}</strong></div>
              <div><span>کد پاسخ</span><strong>{competitor.meta?.status_code ?? '—'}</strong></div>
            </div>
            {(competitor.meta?.title_samples ?? []).slice(0, 2).map((sample) => (
              <p key={sample} className="j-competitor-top"><strong>{sample}</strong></p>
            ))}
            <Button size="sm" variant="secondary" onClick={() => void analyze(competitor.id)}><Search size={15} /> تحلیل عمیق</Button>
          </Card>
        ))}
      </div>

      {(competitors.data ?? []).length === 0 ? (
        <Card><p className="muted">هنوز رقیبی اضافه نشده است. دامنهٔ رقیب را وارد کنید تا به‌صورت واقعی تحلیل شود.</p></Card>
      ) : null}

      <Card>
        <CardHeader title="قدم بعدی" subtitle="از دادهٔ رقیب چه می‌آموزیم؟" />
        <p className="muted small">عبارت‌های مشترک نشان می‌دهد کجا با رقیب رقابت می‌کنید. برای پر کردن شکاف، از تب «شکاف محتوا» برنامهٔ مقاله بسازید.</p>
        <Link to="/app/seo/content"><Button size="sm">ساخت محتوا <ArrowLeft size={15} /></Button></Link>
      </Card>
    </>
  )
}
