import { useEffect, useState } from 'react'
import { ArrowLeft, ColorSwatch, DocumentDownload, MagicStar, TickCircle } from 'iconsax-react'
import { api } from '../../lib/api'
import { useDemo } from '../../context/DemoContext'
import type { BrandKit } from './types'

interface Props {
  projectId: string
  discoveryId: string | null
  kit: BrandKit
  onDone: (kit: BrandKit) => void
}

const defaultPalettes = [
  { name: 'آرام و قابل اعتماد', colors: ['#2F5D50', '#E9DFC8', '#202522'] },
  { name: 'گرم و انسانی', colors: ['#D97745', '#F4E3D3', '#3A2E2A'] },
  { name: 'مدرن و شفاف', colors: ['#2F6FED', '#EAF0FF', '#1B2430'] },
]

export function BrandVisual({ projectId, discoveryId, kit, onDone }: Props) {
  const { showToast } = useDemo()
  const [colors, setColors] = useState<string[]>(() => Object.values(kit.palette ?? { primary: '#C7F464' }).slice(0, 3))
  const [input, setInput] = useState('')
  const [palettes, setPalettes] = useState(defaultPalettes)
  const [saving, setSaving] = useState(false)
  const [mockup, setMockup] = useState<'stationery' | 'social'>('stationery')
  const [mockupUrl, setMockupUrl] = useState<string | null>(null)

  useEffect(() => {
    api.get<{ url: string }>(`/projects/${projectId}/branding/${kit.id}/mockup`)
      .then((data) => setMockupUrl(data.url))
      .catch(() => setMockupUrl(null))
  }, [projectId, kit.id])
  const logo = kit.selected_logo_url ?? null
  const primary = colors[0] ?? '#C7F464'
  const accent = colors[1] ?? primary

  const addColor = (hex: string) => {
    const value = hex.toUpperCase()
    if (!/^#[0-9A-F]{6}$/.test(value) || colors.includes(value) || colors.length >= 5) return
    setColors((prev) => [...prev, value])
    setInput('')
  }

  const suggest = async () => {
    if (!discoveryId) return
    try {
      const result = await api.post<{ palettes: Array<{ name: string; colors: string[]; why?: string }> }>(
        `/projects/${projectId}/branding/discovery/${discoveryId}/colors`,
        { question_key: 'visual.colors' },
      )
      if (result.palettes?.length) setPalettes(result.palettes.map((palette) => ({ name: palette.name, colors: palette.colors })))
    } catch {
      setPalettes(defaultPalettes)
    }
  }

  const finish = async () => {
    setSaving(true)
    try {
      const result = await api.post<{ kit: BrandKit }>(`/projects/${projectId}/branding/${kit.id}/visual`, {
        colors,
        typography: { heading: 'Kalameh FaNum', body: 'Kalameh FaNum' },
      })
      showToast('هویت بصری ثبت شد. برندبوک نهایی آماده است.', 'success')
      onDone(result.kit)
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setSaving(false)
    }
  }

  return (
    <div className="brand-visual">
      <div className="brand-step-head">
        <span className="brand-eyebrow"><ColorSwatch size={15} variant="Broken" /> قدم ۳ از ۳</span>
        <h1>رنگ سازمانی و هویت بصری</h1>
        <p className="brand-muted">رنگ‌های برند را نهایی کن. همین رنگ‌ها روی موکاپ ست اداری، برندبوک و همهٔ ابزارهای جاریست استفاده می‌شوند.</p>
      </div>

      <div className="brand-visual-grid">
        <div className="brand-card">
          <h3>پالت رنگ</h3>
          <div className="brand-color-row">
            <input className="brand-input" dir="ltr" placeholder="#C7F464" value={input} onChange={(event) => setInput(event.target.value)} />
            <button type="button" className="btn btn-secondary" onClick={() => addColor(input)}>افزودن</button>
            <button type="button" className="btn btn-secondary" onClick={() => void suggest()}><MagicStar size={14} variant="Broken" /> پیشنهاد</button>
          </div>
          <div className="brand-color-picked">
            {colors.map((color) => (
              <button key={color} type="button" className="brand-color-chip" style={{ background: color }} title={color} onClick={() => setColors((prev) => prev.filter((item) => item !== color))} />
            ))}
          </div>
          <div className="brand-palettes">
            {palettes.map((palette) => (
              <button key={palette.name} type="button" className="brand-palette-option" onClick={() => setColors(palette.colors.slice(0, 4))}>
                <span className="brand-palette-swatches">{palette.colors.map((color) => <i key={color} style={{ background: color }} />)}</span>
                <strong>{palette.name}</strong>
              </button>
            ))}
          </div>
          <p className="brand-muted small">تایپوگرافی رسمی برند: <strong>Kalameh FaNum</strong> (برای متن و تیتر).</p>
        </div>

        <div className="brand-card">
          <div className="brand-mockup-head">
            <h3>موکاپ ست اداری</h3>
            <div className="brand-mockup-tabs">
              <button type="button" className={mockup === 'stationery' ? 'active' : ''} onClick={() => setMockup('stationery')}>ست اداری</button>
              <button type="button" className={mockup === 'social' ? 'active' : ''} onClick={() => setMockup('social')}>پست شبکه اجتماعی</button>
            </div>
          </div>

          {mockup === 'stationery' && mockupUrl ? (
            <img className="brand-mockup-image" src={mockupUrl} alt="موکاپ ست اداری" />
          ) : mockup === 'stationery' ? (
            <div className="brand-stationery" style={{ background: `linear-gradient(150deg, ${primary}22, #f7f9f6 60%)` }}>
              <div className="brand-stationery-card" style={{ borderTopColor: primary }}>
                {logo ? <img src={logo} alt="لوگو" /> : <span className="brand-stationery-logo" style={{ background: primary }} />}
                <strong>{String((kit.profile?.basic as Record<string, unknown> | undefined)?.name ?? 'برند شما')}</strong>
                <small>کارت ویزیت</small>
              </div>
              <div className="brand-stationery-letter" style={{ borderTopColor: primary }}>
                <div className="brand-stationery-bar" style={{ background: primary }} />
                <span />
                <span />
                <span />
              </div>
              <div className="brand-stationery-envelope" style={{ background: primary }}>
                {logo ? <img src={logo} alt="" /> : null}
              </div>
              <span className="brand-stationery-pen" style={{ background: accent }} />
            </div>
          ) : (
            <div className="brand-social-mock" style={{ background: `linear-gradient(160deg, ${primary}, ${accent})` }}>
              {logo ? <img src={logo} alt="لوگو" /> : null}
              <strong>{kit.tagline ?? 'شعار برند شما'}</strong>
              <span>@yourbrand</span>
            </div>
          )}
          <p className="brand-muted small">پیش‌نمایش تقریبی؛ خروجی نهایی با موکاپ آپلودی ادمین و کیفیت چاپ ساخته می‌شود.</p>
        </div>
      </div>

      <div className="brand-step-actions">
        <button type="button" className="btn btn-primary btn-lg" onClick={() => void finish()} disabled={saving || colors.length === 0}>
          <TickCircle size={16} variant="Broken" /> {saving ? 'در حال ثبت…' : 'ثبت هویت بصری و ساخت برندبوک'}
        </button>
        <span className="brand-muted"><DocumentDownload size={14} variant="Broken" /> نسخهٔ چاپی CMYK بعد از تأیید ساخته می‌شود.</span>
      </div>
    </div>
  )
}
