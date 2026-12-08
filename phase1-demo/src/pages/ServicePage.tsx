import { Link } from 'react-router-dom'
import {
  Chart21,
  Hierarchy,
  MagicStar,
  PenTool,
  VideoPlay,
} from 'iconsax-react'
import { Badge, Button, Card } from '../components/ui'

type ServiceKey = 'branding' | 'web-design' | 'content' | 'marketing' | 'workflow'

const services: Record<
  ServiceKey,
  {
    title: string
    kicker: string
    description: string
    icon: typeof MagicStar
    features: { title: string; body: string }[]
    steps: string[]
  }
> = {
  branding: {
    title: 'برندت را از ایده تا هویت اجرایی کن.',
    kicker: 'برندینگ',
    description:
      'از نام و لوگو تا لحن، رنگ و راهنمای برند؛ یک هویت منسجم که در سایت، محتوا و فروش دیده می‌شود.',
    icon: MagicStar,
    features: [
      { title: 'هویت بصری', body: 'لوگو، رنگ، تایپ و سیستم بصری قابل استفاده در همه کانال‌ها.' },
      { title: 'لحن برند', body: 'واژه‌ها، پیام‌ها و لحنی که مشتری را به برند نزدیک می‌کند.' },
      { title: 'راهنمای برند', body: 'سند کوتاه و عملی برای تیم محتوا، طراحی و فروش.' },
    ],
    steps: ['کشف برند', 'طراحی هویت', 'راهنمای برند', 'اجرای اولیه'],
  },
  'web-design': {
    title: 'سایتی که هم زیبا باشد، هم بفروشد.',
    kicker: 'طراحی وب سایت',
    description:
      'طراحی اختصاصی، سریع و ریسپانسیو؛ با ساختار سئو، فرم‌های کاربردی و تجربه‌ای که مشتری را نگه می‌دارد.',
    icon: PenTool,
    features: [
      { title: 'طراحی اختصاصی', body: 'بر اساس برند و مخاطب، نه قالب آمادهٔ تکراری.' },
      { title: 'سرعت و موبایل', body: 'Core Web Vitals، ریسپانسیو و تجربهٔ موبایل واقعی.' },
      { title: 'آمادهٔ سئو', body: 'ساختار، متا، schema و لینک‌سازی از روز اول.' },
    ],
    steps: ['بریف و کشف', 'سبک و وایرفریم', 'طراحی و ساخت', 'تست و انتشار'],
  },
  content: {
    title: 'محتوایی که خوانده شود و بفروشد.',
    kicker: 'تولید محتوا',
    description:
      'مقاله، پست، ویدیو و کمپین؛ با لحن برند، ساختار سئو و کیفیتی که مخاطب را به اقدام می‌رساند.',
    icon: VideoPlay,
    features: [
      { title: 'محتوای سئو', body: 'از کیورد تا مقالهٔ کامل با ساختار و منابع.' },
      { title: 'محتوای سوشال', body: 'پست، کروسل و ویدیوی کوتاه متناسب با هر پلتفرم.' },
      { title: 'تقویم محتوا', body: 'برنامهٔ منظم و قابل اجرا، نه تولید پراکنده.' },
    ],
    steps: ['استراتژی', 'تقویم', 'تولید', 'بازبینی و انتشار'],
  },
  marketing: {
    title: 'بازار را بشناس، رشد را طراحی کن.',
    kicker: 'مارکتینگ',
    description:
      'تحلیل رقبا، مخاطب و کانال؛ کمپین‌هایی که با داده طراحی می‌شوند و با گزارش اندازه‌گیری می‌شوند.',
    icon: Chart21,
    features: [
      { title: 'تحلیل بازار', body: 'رقبا، قیمت، مخاطب و فرصت‌های واقعی.' },
      { title: 'طراحی کمپین', body: 'پیام، کانال، بودجه و قیف تبدیل.' },
      { title: 'گزارش رشد', body: 'شاخص‌های قابل فهم و اقدام بعدی.' },
    ],
    steps: ['تحقیق', 'استراتژی', 'اجرا', 'اندازه‌گیری'],
  },
  workflow: {
    title: 'ورک‌فلو آماده، از ایده تا اجرا.',
    kicker: 'ورکفلو آماده',
    description:
      'قالب‌های آماده برای کارهای تکراری؛ اتصال ابزارها، اتوماسیون و گزارش، بدون شروع از صفر.',
    icon: Hierarchy,
    features: [
      { title: 'قالب آماده', body: 'ورک‌فلوهای تست‌شده برای سئو، پشتیبانی، محتوا و فروش.' },
      { title: 'اتصال ابزارها', body: 'وردپرس، GSC، تلگرام، پیامک و درگاه پرداخت.' },
      { title: 'اجرای قابل کنترل', body: 'تأیید، لاگ و بازگشت در هر مرحله.' },
    ],
    steps: ['انتخاب ورک‌فلو', 'اتصال', 'اجرا', 'بهینه‌سازی'],
  },
}

export function ServicePage({ service }: { service: ServiceKey }) {
  const data = services[service]
  const Icon = data.icon

  return (
    <div className="product-page">
      <section className="product-hero">
        <div className="container product-hero-grid">
          <div>
            <Badge tone="brand"><Icon size={14} variant="Broken" /> {data.kicker}</Badge>
            <h1>{data.title}</h1>
            <p className="hero-sub">{data.description}</p>
            <div className="hero-actions">
              <Link to="/signup"><Button size="lg">شروع رایگان</Button></Link>
              <Link to="/pricing"><Button size="lg" variant="secondary">مشاهدهٔ پلن‌ها</Button></Link>
            </div>
          </div>
          <Card className="product-visual">
            <div className="pv-head">
              <div>
                <span className="eyebrow">Jarist</span>
                <strong className="pv-score">{data.kicker}</strong>
              </div>
              <Icon size={28} variant="Broken" color="var(--brand)" />
            </div>
            <div className="pv-list">
              {data.features.map((feature) => (
                <div key={feature.title}>
                  <span className="dot" />
                  <span>{feature.title}</span>
                  <em>فعال</em>
                </div>
              ))}
            </div>
            <div className="pv-approval">
              <MagicStar size={15} variant="Broken" />
              <span>آمادهٔ شروع با تأیید شما</span>
            </div>
          </Card>
        </div>
      </section>

      <section className="section">
        <div className="container">
          <div className="section-head">
            <span className="eyebrow">چه چیزی دریافت می‌کنید</span>
            <h2>از ایده تا نتیجه، در یک جریان</h2>
          </div>
          <div className="feature-grid">
            {data.features.map((feature) => (
              <Card key={feature.title} className="feature-card">
                <span className="feature-icon"><Icon size={18} variant="Broken" /></span>
                <h3>{feature.title}</h3>
                <p>{feature.body}</p>
              </Card>
            ))}
          </div>
        </div>
      </section>

      <section className="section section-soft">
        <div className="container">
          <div className="section-head">
            <span className="eyebrow">ورک‌فلو</span>
            <h2>چهار قدم روشن</h2>
          </div>
          <div className="steps-grid">
            {data.steps.map((step, index) => (
              <div className="step-card" key={step}>
                <span className="step-number">{index + 1}</span>
                <span className="step-icon"><Icon size={18} variant="Broken" /></span>
                <h3>{step}</h3>
                <p>با تأیید شما و گزارش شفاف.</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      <section className="cta-section">
        <div className="container cta-inner">
          <div>
            <span className="eyebrow">شروع</span>
            <h2>این جریان را برای کسب‌وکارت راه بینداز.</h2>
            <p>اولین قدم، یک گفت‌وگوی کوتاه دربارهٔ هدف و وضعیت فعلی است.</p>
          </div>
          <Link to="/signup"><Button size="lg">شروع رایگان</Button></Link>
        </div>
      </section>
    </div>
  )
}
