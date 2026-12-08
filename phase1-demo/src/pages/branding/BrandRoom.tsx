import { useEffect, useRef, useState } from 'react'
import {
  ArrowRotateLeft,
  Book,
  Brush,
  Category,
  Check,
  CloudAdd,
  ColorSwatch,
  Copy,
  DocumentDownload,
  DocumentText,
  Gallery,
  Layer,
  Link1,
  MagicStar,
  Refresh,
  ShieldTick,
  Star1,
  TickCircle,
  Warning2,
} from 'iconsax-react'
import type { BrandAsset, BrandAudit, BrandKit, BrandVersion, BookSection } from './types'
import { faNum, statusText, statusTone } from './helpers'
import { api } from '../../lib/api'
import { useDemo } from '../../context/DemoContext'
import { Badge } from '../../components/ui'

interface Props {
  projectId: string
  projectName: string
  kit: BrandKit
  versions: BrandVersion[]
  assets: BrandAsset[]
  audit: BrandAudit | null
  busy: boolean
  onApprove: () => void
  onQa: () => void
  onRestore: (version: number) => void
  onNewDiscovery: () => void
  onRefresh: () => void
}

type Tab = 'overview' | 'book' | 'knowledge' | 'versions' | 'logo' | 'applications' | 'import'

const primaryTabs: Array<{ key: Tab; label: string; icon: typeof Book }> = [
  { key: 'overview', label: 'خانه', icon: Category },
  { key: 'book', label: 'برند بوک', icon: Book },
  { key: 'logo', label: 'لوگو و نمونه‌ها', icon: Brush },
]

const moreTabs: Array<{ key: Tab; label: string; icon: typeof Book }> = [
  { key: 'knowledge', label: 'دانش فنی برند', icon: Layer },
  { key: 'versions', label: 'تاریخچهٔ تغییرات', icon: ShieldTick },
  { key: 'import', label: 'به‌روزرسانی اطلاعات', icon: CloudAdd },
]

export function BrandRoom({
  projectId,
  projectName,
  kit,
  versions,
  assets,
  audit,
  busy,
  onApprove,
  onQa,
  onRestore,
  onNewDiscovery,
  onRefresh,
}: Props) {
  const { showToast } = useDemo()
  const [tab, setTab] = useState<Tab>('overview')
  const [moreOpen, setMoreOpen] = useState(false)
  const moreRef = useRef<HTMLDivElement | null>(null)
  const [bookHtml, setBookHtml] = useState('')
  const [downloading, setDownloading] = useState<string | null>(null)
  const [downloadLinks, setDownloadLinks] = useState<Record<string, string>>({})
  const [realMockups, setRealMockups] = useState<Array<{ id: string; name: string; type: string; url: string }>>([])
  const [sections, setSections] = useState<BookSection[]>([])
  const [loadingBook, setLoadingBook] = useState(false)
  const [url, setUrl] = useState('')
  const [importing, setImporting] = useState(false)
  const [fileBusy, setFileBusy] = useState(false)
  const [fileType, setFileType] = useState('logo')
  const [logoBusy, setLogoBusy] = useState(false)
  const [logoAssets, setLogoAssets] = useState<Array<{ asset_id: string; url?: string; style?: string }>>([])

  const profile = (kit.profile ?? {}) as Record<string, Record<string, unknown>>
  const basic = profile.basic ?? {}
  const audience = profile.audience ?? {}
  const strategy = profile.strategy ?? {}
  const personality = profile.personality ?? {}
  const verbal = profile.verbal ?? {}
  const visual = profile.visual ?? {}
  const experience = profile.experience ?? {}
  const governance = profile.governance ?? {}
  const contact = (profile.contact ?? {}) as Record<string, unknown>
  const brandLogo = kit.selected_logo_url ?? ''
  const contactPhone = String(contact.phone ?? '')
  const contactEmail = String(contact.email ?? '')
  const socialHandle = Array.isArray(contact.socials) && contact.socials.length ? String(contact.socials[0]) : ''
  const luminance = (hex: string) => {
    const clean = hex.replace('#', '')
    if (clean.length !== 6) return 0
    const [r, g, b] = [0, 2, 4].map((i) => parseInt(clean.slice(i, i + 2), 16) / 255)
    const f = (c: number) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4)
    return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b)
  }
  const onPrimary = luminance(String(kit.palette?.primary ?? '#C7F464')) > 0.45 ? '#202522' : '#F7F9F6'

  const has = (value: unknown) => {
    const text = String(value ?? '').trim()
    return text !== '' && text !== '—' && text !== 'null' && text !== 'undefined'
  }

  const foundation = [
    { label: 'دلیل وجودی', value: strategy.purpose },
    { label: 'چشم‌انداز', value: strategy.vision },
    { label: 'مأموریت', value: strategy.mission },
    { label: 'وعدهٔ برند', value: strategy.promise },
  ].filter((item) => has(item.value))

  useEffect(() => {
    const raw = kit.logo_variants as
      | { variants?: Array<{ asset_id: string; url?: string; style?: string }>; primary?: { asset_id: string; style?: string } }
      | null
    const variants = [...(raw?.variants ?? [])]
    const primary = raw?.primary
    const selectedId = kit.selected_logo_asset_id ?? primary?.asset_id
    if (selectedId && !variants.some((item) => item.asset_id === selectedId)) {
      variants.unshift({ asset_id: selectedId, url: kit.selected_logo_url ?? undefined, style: primary?.style ?? 'selected' })
    }
    setLogoAssets(variants)
  }, [kit.logo_variants, kit.selected_logo_asset_id, kit.selected_logo_url])

  useEffect(() => {
    if (!moreOpen) return
    const onPointer = (event: MouseEvent) => {
      if (!moreRef.current?.contains(event.target as Node)) setMoreOpen(false)
    }
    const onKey = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setMoreOpen(false)
    }
    document.addEventListener('mousedown', onPointer)
    document.addEventListener('keydown', onKey)
    return () => {
      document.removeEventListener('mousedown', onPointer)
      document.removeEventListener('keydown', onKey)
    }
  }, [moreOpen])

  useEffect(() => {
    let alive = true
    api.get<{ links: Record<string, string> }>(`/projects/${projectId}/branding/${kit.id}/download-links`)
      .then((data) => {
        if (alive && data.links) setDownloadLinks(data.links)
      })
      .catch(() => undefined)
    return () => {
      alive = false
    }
  }, [projectId, kit.id])

  useEffect(() => {
    if (tab !== 'applications' || realMockups.length) return
    api.get<{ mockups: Array<{ id: string; name: string; type: string; url: string }> }>(
      `/projects/${projectId}/branding/${kit.id}/real-mockups`,
    )
      .then((data) => setRealMockups(data.mockups ?? []))
      .catch(() => undefined)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [tab])

  useEffect(() => {
    if (tab !== 'book' || bookHtml) return
    setLoadingBook(true)
    api.get<{ sections: BookSection[]; html?: string }>(`/projects/${projectId}/branding/${kit.id}/book`)
      .then((data) => {
        setSections(data.sections)
        if (data.html) setBookHtml(data.html)
      })
      .catch((error) => showToast((error as Error).message, 'danger'))
      .finally(() => setLoadingBook(false))
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [tab, bookHtml])

  const download = async (format: 'pdf' | 'html' | 'json' | 'zip') => {
    if (downloading) return
    setDownloading(format)
    try {
      let url = downloadLinks[format]
      if (!url) {
        const data = await api.get<{ links: Record<string, string> }>(
          `/projects/${projectId}/branding/${kit.id}/download-links`,
        )
        if (data.links) setDownloadLinks(data.links)
        url = data.links?.[format] ?? ''
      }
      if (!url) throw new Error('لینک دانلود آماده نشد. دوباره تلاش کنید.')
      const link = document.createElement('a')
      link.href = url
      link.rel = 'noopener'
      document.body.appendChild(link)
      link.click()
      link.remove()
      showToast('دانلود شروع شد. اگر شروع نشد، دوباره تلاش کنید.', 'success')
      window.setTimeout(() => setDownloading(null), 4000)
    } catch (error) {
      showToast((error as Error).message, 'danger')
      setDownloading(null)
    }
  }

  const openBook = () => {
    if (!bookHtml) return
    const url = URL.createObjectURL(new Blob([bookHtml], { type: 'text/html;charset=utf-8' }))
    window.open(url, '_blank', 'noopener')
    window.setTimeout(() => URL.revokeObjectURL(url), 60000)
  }

  const copyJson = async () => {
    try {
      await navigator.clipboard.writeText(JSON.stringify(kit.profile, null, 2))
      showToast('پروفایل دانش برند کپی شد.', 'success')
    } catch {
      showToast('کپی ناموفق بود.', 'danger')
    }
  }


  const importUrl = async () => {
    if (!url.trim()) return
    setImporting(true)
    try {
      await api.post(`/projects/${projectId}/branding/import-url`, { url: url.trim() })
      setUrl('')
      showToast('اطلاعات سایت دریافت شد.', 'success')
      onRefresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setImporting(false)
    }
  }

  const importFile = async (event: React.ChangeEvent<HTMLInputElement>) => {
    const file = event.target.files?.[0]
    if (!file) return
    setFileBusy(true)
    const form = new FormData()
    form.append('file', file)
    form.append('type', fileType)
    try {
      await api.upload(`/projects/${projectId}/branding/import-file`, form)
      showToast('فایل ذخیره شد.', 'success')
      onRefresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setFileBusy(false)
      event.target.value = ''
    }
  }

  const generateLogos = async () => {
    if (!window.confirm('برای ۴ کانسپت لوگو ۲۰ اعتبار مصرف می‌شود. ادامه می‌دهید؟')) return
    setLogoBusy(true)
    try {
      const result = await api.post<{ assets: Array<{ id: string; style: string; url: string }> }>(
        `/projects/${projectId}/branding/logo-concepts`,
        { kit_id: kit.id },
      )
      setLogoAssets((prev) => [...result.assets.map((asset) => ({ asset_id: asset.id, url: asset.url, style: asset.style })), ...prev])
      showToast('کانسپت‌های لوگو ساخته شد.', 'success')
      onRefresh()
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setLogoBusy(false)
    }
  }

  const score = audit?.score ?? kit.completeness
  const palette = (kit.palette ?? {}) as Record<string, string>
  const primary = palette.primary || '#C7F464'
  const accent = palette.accent || primary
  const graphite = palette.graphite || '#202522'
  const soft = palette.soft || '#F7F9F6'
  const brandName = String(basic.name ?? projectName)
  const brandTagline = String(kit.tagline ?? '')

  return (
    <div className="brand-room">
      <div className="brand-room-head">
        <div>
          <span className="brand-eyebrow"><MagicStar size={15} variant="Broken" /> اتاق برند</span>
          <h1>{kit.name}</h1>
          <div className="brand-room-meta">
            <Badge tone={kit.status === 'approved' ? 'success' : 'warning'}>{statusText(kit.status)}</Badge>
            <span>نسخه {kit.version}</span>
            <span>{projectName}</span>
            <span>{kit.approved_at ? `تأیید ${new Date(kit.approved_at).toLocaleDateString('fa-IR')}` : 'در انتظار تأیید'}</span>
          </div>
        </div>
        <div className="brand-room-actions">
          {kit.status !== 'approved' ? (
            <button type="button" className="btn btn-primary" onClick={onApprove} disabled={busy}>
              <TickCircle size={16} variant="Broken" />
              تأیید نهایی
            </button>
          ) : null}
          <button type="button" className="btn btn-secondary" onClick={onQa} disabled={busy}>
            <ShieldTick size={16} variant="Broken" />
            بررسی برند
          </button>
          <button type="button" className="btn btn-secondary" onClick={onNewDiscovery} disabled={busy}>
            <Refresh size={16} variant="Broken" />
            بازبینی برند
          </button>
        </div>
      </div>

      <div className="brand-score-row">
        <div className="brand-score-card">
          <div className="brand-score-ring" style={{ ['--score' as string]: `${score}` }}>
            <strong>{faNum(score)}</strong>
            <span>امتیاز</span>
          </div>
          <div>
            <strong>کامل‌بودن برندبوک</strong>
            <p className="brand-muted">{score >= 80 ? 'هویت برند آمادهٔ استفاده در همهٔ ابزارهاست.' : 'با تکمیل موارد باقی‌مانده، امتیاز بالاتر می‌رود.'}</p>
          </div>
        </div>
        <div className="brand-mini-stats">
          <div><span>ارزش‌ها</span><strong>{faNum((kit.values ?? []).length)}</strong></div>
          <div><span>نسخه</span><strong>{faNum(kit.version)}</strong></div>
          <div><span>صفحه‌های کتاب</span><strong>۳۳</strong></div>
          <div><span>فایل‌های برند</span><strong>{faNum(assets.length)}</strong></div>
        </div>
      </div>

      <div className="brand-tabs">
        {primaryTabs.map((item) => (
          <button key={item.key} type="button" className={tab === item.key ? 'active' : ''} onClick={() => { setMoreOpen(false); setTab(item.key) }}>
            <item.icon size={16} variant="Broken" />
            {item.label}
          </button>
        ))}
        <div className="brand-more" ref={moreRef}>
          <button type="button" className={moreTabs.some((item) => item.key === tab) ? 'active' : ''} onClick={() => setMoreOpen((open) => !open)} aria-haspopup="menu" aria-expanded={moreOpen}>
            بیشتر
            <span aria-hidden>⋯</span>
          </button>
          {moreOpen ? (
            <div className="brand-more-menu" role="menu">
              {moreTabs.map((item) => (
                <button key={item.key} type="button" onClick={() => { setMoreOpen(false); setTab(item.key) }}>
                  <item.icon size={15} variant="Broken" />
                  {item.label}
                </button>
              ))}
            </div>
          ) : null}
        </div>
      </div>

      {moreTabs.some((item) => item.key === tab) ? (
        <button type="button" className="brand-back-link" onClick={() => setTab('overview')}>← بازگشت به خانه</button>
      ) : null}

      {tab === 'overview' ? (
        <div className="brand-overview">
          <div className="brand-next-card">
            <div>
              <strong>برند شما آماده است</strong>
              <p>کتاب برند را ببینید، لوگو را روی اشیاء واقعی چک کنید یا فایل‌ها را دانلود کنید.</p>
            </div>
            <div>
              <button type="button" className="btn btn-primary" onClick={() => setTab('book')}>دیدن برندبوک</button>
              <button type="button" className="btn btn-secondary" onClick={() => setTab('logo')}>لوگو و نمونه‌ها</button>
              <button type="button" className="btn btn-ghost" onClick={() => void download('pdf')} disabled={!!downloading}>{downloading === 'pdf' ? 'در حال ساخت PDF…' : 'دانلود PDF'}</button>
            </div>
          </div>
          <div className="brand-card">
            <h3>بنیاد برند</h3>
            <dl className="brand-definition">
              {foundation.length > 0 ? foundation.map((item) => (
                <div key={item.label}><dt>{item.label}</dt><dd>{String(item.value)}</dd></div>
              )) : (
                <div><dt>وضعیت</dt><dd>این بخش پس از تأیید استراتژی برند تکمیل می‌شود.</dd></div>
              )}
            </dl>
          </div>

          <div className="brand-card">
            <h3>ارزش‌ها و شخصیت</h3>
            <div className="brand-chip-row">
              {(kit.values ?? []).map((value) => <span key={value}>{value}</span>)}
            </div>
            {has((personality.archetype as Record<string, unknown> | undefined)?.primary) && (
              <p className="brand-muted">
                کهن‌الگو: <strong>{String((personality.archetype as Record<string, unknown>).primary)}</strong>
                {personality.archetype ? ` — ${String((personality.archetype as Record<string, unknown>).reason ?? '')}` : ''}
              </p>
            )}
            <div className="brand-chip-row soft">
              {((personality.attributes as string[] | undefined) ?? []).map((value) => <span key={value}>{value}</span>)}
            </div>
          </div>

          <div className="brand-card">
            <h3>مخاطب و جایگاه</h3>
            {has(Array.isArray(audience.primary) ? (audience.primary as string[]).join('، ') : audience.primary) && (
              <p><strong>مخاطب:</strong> {Array.isArray(audience.primary) ? (audience.primary as string[]).join('، ') : String(audience.primary)}</p>
            )}
            {has(strategy.positioning_statement ?? strategy.positioning) && (
              <p><strong>بیانیهٔ جایگاه:</strong> {String(strategy.positioning_statement ?? strategy.positioning)}</p>
            )}
            {has(strategy.uvp) && <p><strong>UVP:</strong> {String(strategy.uvp)}</p>}
          </div>

          <div className="brand-card">
            <h3>هویت کلامی</h3>
            {has(verbal.voice ?? kit.voice) && <p><strong>صدای برند:</strong> {String(verbal.voice ?? kit.voice)}</p>}
            {has(verbal.tone) && <p><strong>لحن:</strong> {String(verbal.tone)}</p>}
            {has(verbal.tagline ?? kit.tagline) && <p><strong>شعار:</strong> {String(verbal.tagline ?? kit.tagline)}</p>}
            {has(verbal.core_message) && <p><strong>پیام اصلی:</strong> {String(verbal.core_message)}</p>}
          </div>

          <div className="brand-card">
            <h3>هویت بصری</h3>
            <div className="brand-palette">
              {Object.entries((visual.colors as Record<string, string> | undefined) ?? kit.palette ?? {}).map(([name, color]) => (
                <div key={name} className="brand-swatch">
                  <span style={{ background: color }} />
                  <strong>{name}</strong>
                  <code dir="ltr">{color}</code>
                </div>
              ))}
            </div>
            {has((visual.fonts as Record<string, unknown> | undefined)?.heading ?? kit.typography?.heading) && (
              <p className="brand-muted">
                تایپوگرافی: {String((visual.fonts as Record<string, unknown> | undefined)?.heading ?? kit.typography?.heading)}
              </p>
            )}
          </div>

          <div className="brand-card">
            <h3>تجربه و حاکمیت</h3>
            {has(experience.first_impression) && <p><strong>اولین برخورد:</strong> {String(experience.first_impression)}</p>}
            {Array.isArray(experience.channels) && (experience.channels as string[]).length > 0 && (
              <p><strong>کانال‌ها:</strong> {(experience.channels as string[]).join('، ')}</p>
            )}
            {has(governance.voice_rules) && <p className="brand-muted">{String(governance.voice_rules)}</p>}
          </div>

          <div className="brand-card brand-qa-card">
            <h3>بررسی برند</h3>
            {audit ? (
              <>
                <strong className="brand-qa-score">{faNum(audit.score)}/۱۰۰</strong>
                {audit.issues.length ? (
                  <ul className="brand-qa-issues">
                    {audit.issues.map((issue) => <li key={issue.field}><Warning2 size={14} variant="Broken" /> {issue.message}</li>)}
                  </ul>
                ) : <p className="brand-success"><Check size={15} variant="Broken" /> همهٔ بخش‌های اصلی کامل‌اند.</p>}
              </>
            ) : (
              <p className="brand-muted">برای دیدن جزئیات، بررسی برند را اجرا کنید.</p>
            )}
            <div className="brand-export-row">
              <button type="button" className="btn btn-secondary" onClick={() => void download('pdf')} disabled={!!downloading}>
                <DocumentDownload size={16} variant="Broken" /> {downloading === 'pdf' ? 'در حال ساخت…' : 'PDF'}
              </button>
              <button type="button" className="btn btn-secondary" onClick={() => void download('html')} disabled={!!downloading}>
                <DocumentText size={16} variant="Broken" /> {downloading === 'html' ? 'در حال آماده‌سازی…' : 'HTML'}
              </button>
              <button type="button" className="btn btn-secondary" onClick={() => void download('json')} disabled={!!downloading}>
                <Layer size={16} variant="Broken" /> JSON
              </button>
              <button type="button" className="btn btn-secondary" onClick={() => void download('zip')} disabled={!!downloading}>
                <Gallery size={16} variant="Broken" /> پکیج کامل
              </button>
            </div>
          </div>
        </div>
      ) : null}

      {tab === 'book' ? (
        <div className="brand-book">
          <div className="brand-book-actions">
            <div>
              <strong>برندبوک شما</strong>
              <p className="brand-muted">۳۳ صفحهٔ چاپی، شخصی‌سازی‌شده با لوگو و رنگ برند. همین‌جا ورق بزنید یا دانلود کنید.</p>
            </div>
            <div>
              <button type="button" className="btn btn-secondary" onClick={openBook} disabled={!bookHtml}>تمام‌صفحه</button>
              <button type="button" className="btn btn-secondary" onClick={() => void download('html')} disabled={!!downloading}>{downloading === 'html' ? 'در حال آماده‌سازی…' : 'HTML'}</button>
              <button type="button" className="btn btn-primary" onClick={() => void download('pdf')} disabled={!!downloading}>{downloading === 'pdf' ? 'در حال ساخت PDF…' : 'دانلود PDF'}</button>
            </div>
          </div>
          {loadingBook ? <div className="brand-skeleton" /> : null}
          {bookHtml ? (
            <iframe
              className="brand-book-frame"
              title="پیش‌نمایش کتاب برند"
              srcDoc={bookHtml.replace('</head>', '<style>body{background:#fff}.sheet{zoom:.62;margin-bottom:10px}</style></head>')}
            />
          ) : (
            <div className="brand-empty"><Book size={28} variant="Broken" /><p>پیش‌نمایش کتاب برند در حال آماده‌سازی است.</p></div>
          )}
          <details className="brand-book-raw">
            <summary>فهرست بخش‌ها برای ویرایش سریع</summary>
            <div className="brand-book-sections">
              {sections.map((section, index) => (
                <div className="brand-book-section" key={section.title}>
                  <span className="brand-book-num">{String(index + 1).padStart(2, '0')}</span>
                  <div>
                    <h3>{section.title}</h3>
                    <div dangerouslySetInnerHTML={{ __html: section.content || '<span class="brand-muted">تکمیل نشده</span>' }} />
                  </div>
                </div>
              ))}
            </div>
          </details>
        </div>
      ) : null}

      {tab === 'knowledge' ? (
        <div className="brand-knowledge">
          <div className="brand-card">
            <div className="brand-knowledge-head">
              <div>
                <h3>پروفایل دانش برند</h3>
                <p className="brand-muted">خروجی ماشین‌خوان برای مصرف در سایت، محتوا، سئو، مارکتینگ و پشتیبانی.</p>
              </div>
              <div>
                <button type="button" className="btn btn-secondary" onClick={() => void copyJson()}><Copy size={15} variant="Broken" /> کپی</button>
                <button type="button" className="btn btn-secondary" onClick={() => void download('json')}><DocumentDownload size={15} variant="Broken" /> دانلود</button>
              </div>
            </div>
            <pre className="brand-json" dir="ltr">{JSON.stringify(kit.profile, null, 2)}</pre>
          </div>
          <div className="brand-card">
            <h3>منبع هر بخش</h3>
            <div className="brand-provenance">
              {Object.entries(kit.sources ?? {}).slice(0, 40).map(([key, source]) => (
                <div key={key}><code dir="ltr">{key}</code><span>{source === 'ai' ? 'پیشنهاد AI' : source === 'project' ? 'از پروژه' : source === 'kit' ? 'از برند قبلی' : 'تأیید کاربر'}</span></div>
              ))}
            </div>
          </div>
        </div>
      ) : null}

      {tab === 'versions' ? (
        <div className="brand-versions">
          {(() => {
            const list = versions.length ? versions : [{ id: 'current', version: kit.version, reason: 'نسخهٔ فعال', created_at: kit.updated_at ?? '' }]
            return list.map((version) => (
              <div className={`brand-version ${version.version === kit.version ? 'current' : ''}`} key={version.id}>
                <div>
                  <strong>نسخه {faNum(version.version)}</strong>
                  <p className="brand-muted">{version.reason ?? '—'}</p>
                  {version.created_at ? <small>{new Date(version.created_at).toLocaleString('fa-IR')}</small> : null}
                </div>
                {version.version === kit.version ? (
                  <Badge tone="success">فعال</Badge>
                ) : (
                  <button type="button" className="btn btn-secondary" onClick={() => onRestore(version.version)} disabled={busy}>
                    <ArrowRotateLeft size={15} variant="Broken" /> بازگردانی
                  </button>
                )}
              </div>
            ))
          })()}
        </div>
      ) : null}

      {tab === 'logo' ? (
        <div className="brand-logo">
          <div className="brand-logo-head">
            <div>
              <h3>لوگو و نمونه‌ها</h3>
              <p className="brand-muted">لوگوی انتخاب‌شده، نسخهٔ PNG و نمونهٔ استفاده روی اشیاء واقعی مثل پرچم، لیوان و کارت ویزیت.</p>
            </div>
            <div className="brand-logo-actions">
              <button type="button" className="btn btn-secondary" onClick={() => setTab('applications')}>
                <ColorSwatch size={16} variant="Broken" /> دیدن روی اشیاء
              </button>
              {!logoAssets.length ? (
                <button type="button" className="btn btn-primary" onClick={() => void generateLogos()} disabled={logoBusy}>
                  <MagicStar size={16} variant="Broken" />
                  {logoBusy ? 'در حال ساخت…' : 'ساخت ۳ نمونه (۱۲ اعتبار)'}
                </button>
              ) : null}
            </div>
          </div>
          {logoAssets.length ? (
            <div className="brand-logo-grid">
              {logoAssets.map((asset) => (
                <div className="brand-logo-item" key={asset.asset_id}>
                  {asset.url ? <img src={asset.url} alt={`کانسپت ${asset.style ?? ''}`} loading="lazy" /> : <Gallery size={28} variant="Broken" />}
                  <span>{asset.style ?? 'کانسپت'}</span>
                  {asset.asset_id === kit.selected_logo_asset_id && <small className="brand-logo-selected">انتخاب‌شده</small>}
                  {asset.url && (
                    <a className="btn btn-secondary" href={asset.url} download={`mana-logo-${asset.asset_id}.png`}>
                      <DocumentDownload size={14} variant="Broken" /> PNG
                    </a>
                  )}
                </div>
              ))}
            </div>
          ) : (
            <div className="brand-empty"><Brush size={28} variant="Broken" /><p>هنوز کانسپتی ساخته نشده است.</p></div>
          )}
          <div className="brand-logo-variants">
            {[
              { key: 'cream', label: 'روی کاغذ کرم' },
              { key: 'brand', label: 'روی رنگ برند' },
              { key: 'white', label: 'تک‌رنگ' },
              { key: 'dark', label: 'روی پس‌زمینهٔ تیره' },
            ].map((variant) => (
              <div className={`brand-logo-variant ${variant.key}`} key={variant.key} style={variant.key === 'brand' ? { background: primary } : undefined}>
                {brandLogo ? <img src={brandLogo} alt={`لوگو ${variant.label}`} /> : <span>{brandName.slice(0, 1)}</span>}
                <small style={variant.key === 'brand' ? { color: onPrimary } : undefined}>{variant.label}</small>
              </div>
            ))}
          </div>
          <div className="brand-logo-note">
            <Warning2 size={16} variant="Broken" />
            پیش از استفادهٔ تجاری، شباهت لوگو و وضعیت علامت تجاری را با یک متخصص بررسی کنید.
          </div>
        </div>
      ) : null}

      {tab === 'applications' ? (
        <div className="brand-apps">
          <div className="brand-apps-head">
            <div>
              <h3>لوگو روی اشیاء و کانال‌ها</h3>
              <p className="brand-muted">همین لوگو و رنگ‌ها روی پرچم، لیوان، کارت ویزیت، سوشال و سایت دیده می‌شود. این یعنی برندبوک واقعی.</p>
            </div>
            <div className="brand-logo-actions">
              <button type="button" className="btn btn-secondary" onClick={() => setTab('logo')}>← دیدن لوگو</button>
              <button type="button" className="btn btn-secondary" onClick={() => void download('zip')}>
                <Gallery size={16} variant="Broken" /> دانلود پکیج برند
              </button>
            </div>
          </div>

          <div className="brand-apps-grid">
            <div className="brand-app-wrap">
              <span className="brand-app-label">پست اینستاگرام — ۱۰۸۰×۱۰۸۰</span>
              <div
                className="brand-app brand-app-square"
                style={{ background: `radial-gradient(120% 100% at 100% 0%, ${accent}33, transparent 55%), ${graphite}` }}
              >
                <div className="brand-app-top">
                  {brandLogo ? <img src={brandLogo} alt="" /> : <span className="brand-app-initial">{brandName.slice(0, 1)}</span>}
                  <span style={{ color: accent }}>BRAND SYSTEM</span>
                </div>
                <div className="brand-app-copy">
                  <h3 style={{ color: soft }}>{brandName}</h3>
                  <p style={{ color: accent }}>{brandTagline}</p>
                </div>
                <small style={{ color: '#A9B5A5' }}>{socialHandle || '@brand'}</small>
              </div>
            </div>

            <div className="brand-app-wrap">
              <span className="brand-app-label">بنر کمپین — ۱۲۰۰×۴۰۰</span>
              <div className="brand-app brand-app-banner" style={{ background: primary }}>
                <div>
                  <small style={{ color: onPrimary }}>کمپین معرفی</small>
                  <h3 style={{ color: onPrimary }}>{brandName}</h3>
                  <p style={{ color: onPrimary }}>{brandTagline}</p>
                </div>
                <span className="brand-app-pill" style={{ background: onPrimary, color: primary }}>شروع کنید</span>
              </div>
            </div>

            <div className="brand-app-wrap">
              <span className="brand-app-label">کارت ویزیت — رو و پشت</span>
              <div className="brand-app brand-app-card" style={{ background: soft }}>
                {brandLogo ? <img src={brandLogo} alt="" /> : <strong style={{ color: primary }}>{brandName.slice(0, 1)}</strong>}
                <div>
                  <strong style={{ color: graphite }}>{brandName}</strong>
                  <small style={{ color: '#6B756F' }}>{brandTagline}</small>
                </div>
              </div>
              <div className="brand-app brand-app-card back" style={{ background: graphite }}>
                <span style={{ color: accent }}>{brandName}</span>
                <small style={{ color: '#A9B5A5' }}>{contactPhone || '۰۲۱-۰۰۰۰۰۰۰۰'} · {contactEmail || 'hello@brand.ir'}</small>
              </div>
            </div>

            <div className="brand-app-wrap">
              <span className="brand-app-label">هیرو وب‌سایت</span>
              <div className="brand-app brand-app-hero" style={{ background: graphite }}>
                <div className="brand-app-nav">
                  {brandLogo ? <img src={brandLogo} alt="" /> : <span className="brand-app-initial">{brandName.slice(0, 1)}</span>}
                  <div>
                    <span style={{ background: '#A9B5A5' }} />
                    <span style={{ background: '#A9B5A5' }} />
                    <span style={{ background: primary }} />
                  </div>
                </div>
                <h3 style={{ color: soft }}>{brandTagline || brandName}</h3>
                <p style={{ color: '#A9B5A5' }}>تجربه‌ای که با هویت {brandName} ساخته شده است.</p>
                <span className="brand-app-pill" style={{ background: primary, color: onPrimary }}>شروع کنید</span>
              </div>
            </div>
          </div>

          {realMockups.length ? (
            <div className="brand-real-mockups">
              <div className="brand-real-head">
                <h4>روی اشیاء واقعی</h4>
                <p>لوگوی همین برند روی عکس واقعی کارت، ست اداری، لیوان و پرچم نشسته است.</p>
              </div>
              <div className="brand-real-grid">
                {realMockups.map((mockup) => (
                  <figure className="brand-real-item" key={mockup.id}>
                    <img src={mockup.url} alt={mockup.name} loading="lazy" />
                    <figcaption>{mockup.name}</figcaption>
                  </figure>
                ))}
              </div>
            </div>
          ) : null}
        </div>
      ) : null}

      {tab === 'import' ? (
        <div className="brand-import">
          <div className="brand-card">
            <h3><Link1 size={17} variant="Broken" /> وارد کردن از سایت</h3>
            <p className="brand-muted">عنوان، توضیحات و متن صفحه برای تکمیل خودکار پروفایل برند استفاده می‌شود.</p>
            <div className="brand-import-row">
              <input className="brand-input" dir="ltr" placeholder="https://example.com" value={url} onChange={(event) => setUrl(event.target.value)} />
              <button type="button" className="btn btn-primary" onClick={() => void importUrl()} disabled={importing}>
                {importing ? 'در حال دریافت…' : 'دریافت'}
              </button>
            </div>
          </div>

          <div className="brand-card">
            <h3><CloudAdd size={17} variant="Broken" /> آپلود لوگو یا برندبوک</h3>
            <div className="brand-import-row">
              <select className="brand-input" value={fileType} onChange={(event) => setFileType(event.target.value)}>
                <option value="logo">لوگو</option>
                <option value="book">برندبوک</option>
                <option value="catalog">کاتالوگ</option>
                <option value="file">سایر</option>
              </select>
              <label className="btn btn-secondary brand-file-btn">
                {fileBusy ? 'در حال آپلود…' : 'انتخاب فایل'}
                <input type="file" onChange={(event) => void importFile(event)} disabled={fileBusy} />
              </label>
            </div>
          </div>

          <div className="brand-card">
            <h3>فایل‌ها و منابع برند</h3>
            {assets.length ? (
              <ul className="brand-asset-list">
                {assets.map((asset) => (
                  <li key={asset.id}>
                    <span className="brand-asset-icon">{asset.type === 'url' ? <Link1 size={16} variant="Broken" /> : <DocumentText size={16} variant="Broken" />}</span>
                    <div>
                      <strong>{asset.title}</strong>
                      <small>{asset.type} — {asset.created_at ? new Date(asset.created_at).toLocaleDateString('fa-IR') : ''}</small>
                    </div>
                    {asset.url && asset.type === 'url' ? <a href={asset.url} target="_blank" rel="noreferrer">مشاهده</a> : null}
                  </li>
                ))}
              </ul>
            ) : <p className="brand-muted">هنوز منبعی اضافه نشده است.</p>}
          </div>
        </div>
      ) : null}
    </div>
  )
}
