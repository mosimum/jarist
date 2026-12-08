import { ArrowLeft, Clock, DocumentText, MagicStar, ShieldTick, TickCircle, Wallet } from 'iconsax-react'
import { faNum } from './helpers'

interface Props {
  projectName: string
  busy: boolean
  onStart: (mode: 'new' | 'existing') => void
}

const steps = [
  'شناخت کسب‌وکار شما',
  'شناخت مشتریان و بازار',
  'شخصیت‌سازی و جایگاه برند',
  'تعیین هویت کلامی و بصری',
  'ساخت برندبوک اختصاصی',
]

const outputs = [
  'برندبوک اختصاصی کسب‌وکار شما',
  'شخصیت و جایگاه مشخص برند',
  'راهنمای لحن و ارتباطات برند',
  'دستورالعمل هویت بصری',
  'پروفایل هوشمند برند برای سایر ابزارهای جاریست',
]

export function BrandWelcome({ projectName, busy, onStart }: Props) {
  return (
    <div className="brand-welcome">
      <div className="brand-welcome-hero">
        <span className="brand-eyebrow">
          <MagicStar size={15} variant="Broken" />
          مشاور و دستیار هوشمند برندینگ شما
        </span>
        <h1>بیایید برند شما را بسازیم</h1>
        <p className="brand-lead">
          برای ساخت یک برند قدرتمند، ابتدا باید کسب‌وکار شما را بشناسم. من به عنوان دستیار شما در این مسیر
          همراه شما هستم تا هویت برندتان را مشخص و مستند کنم.
        </p>

        <div className="brand-welcome-actions">
          <button type="button" className="btn btn-primary btn-lg" onClick={() => onStart('new')} disabled={busy}>
            <MagicStar size={17} variant="Broken" />
            شروع ساخت برند من
          </button>
          <button type="button" className="btn btn-secondary btn-lg" onClick={() => onStart('existing')} disabled={busy}>
            <DocumentText size={17} variant="Broken" />
            برند دارم، می‌خواهم کامل کنم
          </button>
        </div>

        <div className="brand-welcome-meta">
          <span><Clock size={15} /> حدود ۲۰ تا ۳۰ دقیقه</span>
          <span><ShieldTick size={15} /> ذخیرهٔ خودکار و ادامه در زمان دیگر</span>
          <span><Wallet size={15} /> مصرف اعتبار شفاف، قبل از هر مرحله</span>
        </div>
      </div>

      <div className="brand-welcome-grid">
        <div className="brand-welcome-card">
          <h2>در این فرآیند چه اتفاقی می‌افتد؟</h2>
          <ol className="brand-step-list">
            {steps.map((step, index) => (
              <li key={step}>
                <span>{faNum(index + 1).padStart(2, '۰')}</span>
                {step}
              </li>
            ))}
          </ol>
        </div>

        <div className="brand-welcome-card">
          <h2>در پایان چه چیزی دریافت می‌کنید؟</h2>
          <ul className="brand-check-list">
            {outputs.map((item) => (
              <li key={item}><TickCircle size={16} variant="Broken" /> {item}</li>
            ))}
          </ul>
        </div>
      </div>

      <div className="brand-assurance">
        <strong>نگران پاسخ‌ها نباشید.</strong>
        اگر پاسخ سؤالی را نمی‌دانید، من به شما پیشنهاد می‌دهم؛ می‌توانید گزینه را انتخاب کنید، پاسخ خودتان را
        بنویسید یا از پیشنهادهای من کمک بگیرید. در پایان همه‌چیز را قبل از نهایی شدن بررسی و تأیید می‌کنید.
      </div>

      <div className="brand-welcome-foot">
        <div>
          <span className="brand-muted">پروژهٔ فعال</span>
          <strong>{projectName}</strong>
        </div>
        <button type="button" className="btn btn-primary" onClick={() => onStart('new')} disabled={busy}>
          شروع
          <ArrowLeft size={16} variant="Broken" />
        </button>
      </div>
    </div>
  )
}
