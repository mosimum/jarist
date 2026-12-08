import { Link } from 'react-router-dom'
import {
  Activity,
  AlertTriangle,
  ArrowLeft,
  Check,
  Clock,
  Gauge,
  Link2,
  RefreshCw,
  ShieldCheck,
  Sparkles,
} from 'lucide-react'
import { Badge, Button, Card, Progress } from '../components/ui'

const workflow = [
  { title: 'اتصال پلاگین', desc: 'نصب سبک، heartbeat و دسترسی حداقلی.', icon: Link2 },
  { title: 'پایش ۲۴/۷', desc: 'uptime، SSL، بکاپ، نسخه‌ها و خطاها.', icon: Activity },
  { title: 'تشخیص', desc: 'همبستگی هشدار با تغییرات اخیر و شواهد.', icon: Sparkles },
  { title: 'اقدام با تأیید', desc: 'کش، بکاپ، آپدیت یا بازگردانی.', icon: ShieldCheck },
  { title: 'گزارش ارزش', desc: 'چه چیزی بررسی و رفع شد؛ قابل ارائه.', icon: Check },
]

const features = [
  { title: 'Uptime', desc: 'بررسی از دو نقطه، هشدار فوری و تاریخچه.' },
  { title: 'SSL', desc: 'انقضا، زنجیره و هشدار ۱۴ روز قبل.' },
  { title: 'بکاپ', desc: 'بررسی قدمت، اجرای بکاپ و بازیابی.' },
  { title: 'امنیت', desc: 'نسخه‌ها، افزونه‌های پرخطر و پیکربندی.' },
  { title: 'خطاها', desc: 'خلاصهٔ debug log و خطاهای PHP.' },
  { title: 'SLA', desc: 'اولویت، زمان پاسخ و تحویل انسانی.' },
]

export function CareProduct() {
  return (
    <div className="product-page">
      <section className="product-hero">
        <div className="container product-hero-grid">
          <div>
            <Badge tone="info"><ShieldCheck size={14} /> Jarist Care</Badge>
            <h1>سایتت همیشه سالم بماند.</h1>
            <p className="hero-sub">
              پایش، تشخیص و رفع مشکل؛ با تأیید تو، بکاپ قبل از تغییر و پشتیبانی انسانی وقتی لازم است.
            </p>
            <div className="hero-actions">
              <Link to="/signup"><Button size="lg">بررسی رایگان سلامت <ArrowLeft size={18} /></Button></Link>
              <Link to="/app/care"><Button size="lg" variant="secondary">ورود به پنل</Button></Link>
            </div>
            <div className="hero-trust">
              <span><Check size={15} /> uptime</span>
              <span><Check size={15} /> SSL</span>
              <span><Check size={15} /> بکاپ</span>
              <span><Check size={15} /> امنیت</span>
            </div>
          </div>
          <Card className="product-visual care-visual">
            <div className="pv-head">
              <div>
                <span className="eyebrow">سلامت سایت</span>
                <strong className="pv-score">۹۴<small>/۱۰۰</small></strong>
              </div>
              <Badge tone="success">سالم</Badge>
            </div>
            <div className="health-bars">
              <div><span>Uptime</span><Progress value={99} tone="success" /><strong>۹۹.۹۸٪</strong></div>
              <div><span>SSL</span><Progress value={92} tone="success" /><strong>۲۸ روز</strong></div>
              <div><span>بکاپ</span><Progress value={86} tone="brand" /><strong>۲ ساعت پیش</strong></div>
              <div><span>امنیت</span><Progress value={88} tone="brand" /><strong>خوب</strong></div>
            </div>
            <div className="pv-incident">
              <span className="dot warning" />
              <div>
                <strong>هشدار متوسط</strong>
                <span>تمدید خودکار SSL فعال نیست.</span>
              </div>
              <span className="pv-approve">بررسی</span>
            </div>
          </Card>
        </div>
      </section>

      <section className="section">
        <div className="container">
          <div className="section-head">
            <span className="eyebrow">ورک‌فلو</span>
            <h2>از هشدار تا رفع، بدون گیر کردن</h2>
          </div>
          <div className="workflow-grid">
            {workflow.map((item, index) => (
              <div className="workflow-item" key={item.title}>
                <span className="workflow-num">{index + 1}</span>
                <span className="workflow-icon"><item.icon size={20} /></span>
                <h3>{item.title}</h3>
                <p>{item.desc}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      <section className="section section-soft">
        <div className="container">
          <div className="section-head">
            <span className="eyebrow">قابلیت‌ها</span>
            <h2>مراقبت واقعی، نه فقط تیکت</h2>
          </div>
          <div className="feature-grid">
            {features.map((feature) => (
              <Card key={feature.title} className="feature-card">
                <span className="feature-icon"><Check size={18} /></span>
                <h3>{feature.title}</h3>
                <p>{feature.desc}</p>
              </Card>
            ))}
          </div>
        </div>
      </section>

      <section className="section">
        <div className="container split-section">
          <div>
            <span className="eyebrow">ایمنی</span>
            <h2>هیچ تغییر مخربی بدون بکاپ و تأیید انجام نمی‌شود</h2>
            <p className="muted">
              اقدامات پرریسک با تأیید صریح، بکاپ قبلی و تست بعدی انجام می‌شوند. اگر نتیجه درست نبود، بازگردانی می‌شود.
            </p>
            <ul className="check-list">
              <li><Check size={16} /> بکاپ قبل از آپدیت</li>
              <li><Check size={16} /> تست بعد از اقدام</li>
              <li><Check size={16} /> rollback</li>
              <li><Check size={16} /> تحویل انسانی</li>
            </ul>
          </div>
          <Card className="spec-card">
            <div className="spec-row"><span>پایش</span><strong>۲۴/۷ · دو منطقه</strong></div>
            <div className="spec-row"><span>Heartbeat</span><strong>هر ۵ دقیقه</strong></div>
            <div className="spec-row"><span>هشدار SSL</span><strong>۱۴ روز قبل</strong></div>
            <div className="spec-row"><span>SLA اضطراری</span><strong>۲ ساعت</strong></div>
            <div className="spec-row"><span>اقدام</span><strong>با تأیید · قابل بازگشت</strong></div>
          </Card>
        </div>
      </section>

      <section className="cta-section">
        <div className="container cta-inner">
          <div>
            <span className="eyebrow">شروع</span>
            <h2>یک بررسی سلامت رایگان بگیر.</h2>
            <p>ببین سایتت الان در چه وضعیتی است و چه ریسکی را نمی‌بینی.</p>
          </div>
          <Link to="/signup"><Button size="lg">شروع رایگان <ArrowLeft size={18} /></Button></Link>
        </div>
      </section>
    </div>
  )
}
