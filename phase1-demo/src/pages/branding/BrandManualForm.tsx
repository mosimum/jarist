import { useState } from 'react'
import { ArrowLeft, MagicStar, TickCircle } from 'iconsax-react'
import { api } from '../../lib/api'
import { useDemo } from '../../context/DemoContext'
import type { BrandKit } from './types'

interface Props {
  projectId: string
  onCreated: (kit: BrandKit) => void
  onUseAgent: () => void
}

export function BrandManualForm({ projectId, onCreated, onUseAgent }: Props) {
  const { showToast } = useDemo()
  const [busy, setBusy] = useState(false)
  const [form, setForm] = useState({
    name: '',
    entity: 'company',
    industry: '',
    products: '',
    audience: '',
    purpose: '',
    values: '',
    colors: '#C7F464, #202522',
    style: 'minimal',
    phone: '',
    email: '',
    website: '',
    address: '',
    socials: '',
  })

  const update = (key: keyof typeof form, value: string) => setForm((prev) => ({ ...prev, [key]: value }))

  const submit = async () => {
    if (!form.name.trim()) return
    setBusy(true)
    try {
      const result = await api.post<{ kit: BrandKit }>(`/projects/${projectId}/branding/manual`, {
        name: form.name,
        entity: form.entity,
        industry: form.industry,
        products: form.products,
        audience: form.audience,
        purpose: form.purpose,
        values: form.values.split(/[،,]/).map((item) => item.trim()).filter(Boolean),
        colors: form.colors.split(/[،,]/).map((item) => item.trim().toUpperCase()).filter((item) => /^#[0-9A-F]{6}$/.test(item)),
        style: [form.style],
        phone: form.phone,
        email: form.email,
        website: form.website,
        address: form.address,
        socials: form.socials.split(/[،,]/).map((item) => item.trim()).filter(Boolean),
      })
      showToast('اطلاعات برند ثبت شد. حالا لوگو را انتخاب کنیم.', 'success')
      onCreated(result.kit)
    } catch (error) {
      showToast((error as Error).message, 'danger')
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="brand-manual">
      <div className="brand-step-head">
        <span className="brand-eyebrow"><MagicStar size={15} variant="Broken" /> مسیر بدون ایجنت</span>
        <h1>اطلاعات کسب‌وکارت را وارد کن</h1>
        <p className="brand-muted">فقط چند فیلد مهم را پر کن. بعد از آن می‌توانی لوگو و رنگ را انتخاب کنی و برندبوک ساده بگیری.</p>
      </div>

      <div className="brand-manual-grid">
        <label>نام برند<input className="brand-input" value={form.name} onChange={(event) => update('name', event.target.value)} placeholder="مثلاً کافه آرام" /></label>
        <label>نوع برند
          <select className="brand-input" value={form.entity} onChange={(event) => update('entity', event.target.value)}>
            <option value="personal">برند شخصی</option>
            <option value="company">شرکت / کسب‌وکار</option>
            <option value="organization">سازمان</option>
          </select>
        </label>
        <label>صنعت<input className="brand-input" value={form.industry} onChange={(event) => update('industry', event.target.value)} placeholder="مثلاً کافه و رستوران" /></label>
        <label>محصول / خدمت<input className="brand-input" value={form.products} onChange={(event) => update('products', event.target.value)} placeholder="چه می‌فروشی؟" /></label>
        <label>مخاطب<input className="brand-input" value={form.audience} onChange={(event) => update('audience', event.target.value)} placeholder="مشتری اصلی کیست؟" /></label>
        <label>هدف برند<input className="brand-input" value={form.purpose} onChange={(event) => update('purpose', event.target.value)} placeholder="چرا برند وجود دارد؟" /></label>
        <label>ارزش‌ها<input className="brand-input" value={form.values} onChange={(event) => update('values', event.target.value)} placeholder="اعتماد، کیفیت، سادگی" /></label>
        <label>رنگ‌ها<input className="brand-input" dir="ltr" value={form.colors} onChange={(event) => update('colors', event.target.value)} placeholder="#C7F464, #202522" /></label>
        <label>تلفن<input className="brand-input" dir="ltr" value={form.phone} onChange={(event) => update('phone', event.target.value)} /></label>
        <label>ایمیل<input className="brand-input" dir="ltr" value={form.email} onChange={(event) => update('email', event.target.value)} /></label>
        <label>وب‌سایت<input className="brand-input" dir="ltr" value={form.website} onChange={(event) => update('website', event.target.value)} /></label>
        <label>آدرس<input className="brand-input" value={form.address} onChange={(event) => update('address', event.target.value)} /></label>
        <label className="brand-manual-wide">شبکه‌های اجتماعی<input className="brand-input" value={form.socials} onChange={(event) => update('socials', event.target.value)} placeholder="اینستاگرام، تلگرام، لینکدین" /></label>
      </div>

      <div className="brand-step-actions">
        <button type="button" className="btn btn-primary btn-lg" onClick={() => void submit()} disabled={busy || !form.name.trim()}>
          <TickCircle size={16} variant="Broken" /> {busy ? 'در حال ثبت…' : 'ثبت و ادامه به لوگو'}
        </button>
        <button type="button" className="btn btn-secondary" onClick={onUseAgent}>
          <MagicStar size={15} variant="Broken" /> ترجیح می‌دهم با ایجنت انجام دهم
          <ArrowLeft size={15} variant="Broken" />
        </button>
      </div>
    </div>
  )
}
