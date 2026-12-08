import { Link } from 'react-router-dom'
import {
  ArrowLeft,
  BarChart3,
  Check,
  FileText,
  Gauge,
  Globe,
  Link2,
  Search,
  Sparkles,
  TrendingUp,
} from 'lucide-react'
import { Badge, Button, Card, Sparkline } from '../components/ui'

const workflow = [
  { title: 'اتصال سایت و GSC', desc: 'با پلاگین وردپرس یا URL؛ داده جست‌وجو هم وصل می‌شود.', icon: Globe },
  { title: 'بررسی فنی و محتوایی', desc: '۵۰+ قاعده، ۵۰۰ صفحه، شواهد برای هر یافته.', icon: Search },
  { title: 'برنامهٔ اقدام', desc: 'اولویت بر اساس اثر، تلاش و ریسک.', icon: BarChart3 },
  { title: 'تولید محتوا', desc: 'brief، پیش‌نویس، انسان‌سازی، QA و پیش‌نویس وردپرس.', icon: FileText },
  { title: 'پایش و گزارش', desc: 'رتبه، ترافیک، هشدار افت و گزارش ماهانه.', icon: TrendingUp },
]

const features = [
  { title: 'Audit فنی', desc: 'عنوان، متا، canonical، schema، sitemap، لینک شکسته، سرعت و ایندکس.' },
  { title: 'تحقیق کلمات کلیدی', desc: 'Suggest، GSC، ترند و ورودی دستی؛ با خوشه‌بندی و امتیاز فرصت.' },
  { title: 'تولید محتوای فارسی', desc: 'از brief تا پیش‌نویس ۸۰۰–۱۲۰۰ کلمه‌ای با QA و انسان‌سازی.' },
  { title: 'لینک داخلی', desc: 'پیشنهاد لینک مرتبط بدون اسپم؛ قابل تأیید.' },
  { title: 'رتبه و GSC', desc: 'روند کلیک، impression، CTR و رتبه؛ هشدار افت.' },
  { title: 'گزارش قابل ارائه', desc: 'PDF ماهانه با اقدامات انجام‌شده و نتیجه.' },
]

export function SeoProduct() {
  return (
    <div className="product-page">
      <section className="product-hero">
        <div className="container product-hero-grid">
          <div>
            <Badge tone="brand"><Search size={14} /> Jarist SEO</Badge>
            <h1>سئوی سایتت را به ایجنت بسپار.</h1>
            <p className="hero-sub">
              از پیدا کردن مشکل تا نوشتن مقاله و دیدن نتیجه. با داده واقعی، شواهد و تأیید تو. بدون هزینهٔ پنهان.
            </p>
            <div className="hero-actions">
              <Link to="/signup"><Button size="lg">بررسی رایگان سایت <ArrowLeft size={18} /></Button></Link>
              <Link to="/app/seo"><Button size="lg" variant="secondary">ورود به پنل</Button></Link>
            </div>
            <div className="hero-trust">
              <span><Check size={15} /> اتصال به وردپرس</span>
              <span><Check size={15} /> GSC</span>
              <span><Check size={15} /> Rank Math</span>
            </div>
          </div>
          <Card className="product-visual">
            <div className="pv-head">
              <div>
                <span className="eyebrow">امتیاز سئو</span>
                <strong className="pv-score">۶۸<small>/۱۰۰</small></strong>
              </div>
              <Badge tone="warning">۳ اقدام اول</Badge>
            </div>
            <Sparkline points={[35, 38, 34, 42, 45, 44, 52, 55, 58, 62, 60, 68]} width={300} height={70} />
            <div className="pv-list">
              <div><span className="dot danger" /><span>عنوان تکراری در ۵ محصول</span><em>بالا</em></div>
              <div><span className="dot warning" /><span>LCP موبایل ۴.۸ ثانیه</span><em>بالا</em></div>
              <div><span className="dot warning" /><span>۹ لینک شکسته</span><em>متوسط</em></div>
            </div>
            <div className="pv-approval">
              <Sparkles size={15} />
              <span>پیشنهاد: اصلاح ۵ عنوان · ۵ اعتبار</span>
              <span className="pv-approve">تأیید</span>
            </div>
          </Card>
        </div>
      </section>

      <section className="section">
        <div className="container">
          <div className="section-head">
            <span className="eyebrow">ورک‌فلو</span>
            <h2>از مشکل تا نتیجه، در یک جریان</h2>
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
            <h2>هر چیزی که برای رشد ارگانیک لازم داری</h2>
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
            <span className="eyebrow">شفافیت</span>
            <h2>قبل از هر تغییر، همه‌چیز را می‌بینی</h2>
            <p className="muted">
              ایجنت برای هر اقدام پلن، هزینه، مجوز، ریسک و امکان بازگشت را نشان می‌دهد. اگر تأیید نکنی، هیچ تغییری اعمال نمی‌شود.
            </p>
            <ul className="check-list">
              <li><Check size={16} /> diff قبل و بعد</li>
              <li><Check size={16} /> تایم‌لاین هر مرحله</li>
              <li><Check size={16} /> گزارش شواهد</li>
              <li><Check size={16} /> rollback با revision</li>
            </ul>
          </div>
          <Card className="spec-card">
            <div className="spec-row"><span>زمان audit ۱۰۰ صفحه</span><strong>کمتر از ۵ دقیقه</strong></div>
            <div className="spec-row"><span>حداکثر صفحات</span><strong>۵۰۰</strong></div>
            <div className="spec-row"><span>قواعد بررسی</span><strong>۵۰+</strong></div>
            <div className="spec-row"><span>اتصال</span><strong>وردپرس · GSC · Rank Math</strong></div>
            <div className="spec-row"><span>انتشار</span><strong>فقط پیش‌نویس · با تأیید</strong></div>
          </Card>
        </div>
      </section>

      <section className="cta-section">
        <div className="container cta-inner">
          <div>
            <span className="eyebrow">شروع</span>
            <h2>اولین audit سایتت رایگان است.</h2>
            <p>ببین کجا مشکل داری و اولین اقدام چه باید باشد.</p>
          </div>
          <Link to="/signup"><Button size="lg">شروع رایگان <ArrowLeft size={18} /></Button></Link>
        </div>
      </section>
    </div>
  )
}
