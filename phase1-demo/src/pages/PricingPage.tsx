import { useMemo, useState } from 'react'
import { Link } from 'react-router-dom'
import {
  ArrowLeft,
  Check,
  Minus,
  Plus,
  ShieldCheck,
  SlidersHorizontal,
  Sparkles,
} from 'lucide-react'
import { Badge, Button, Card } from '../components/ui'

const plans = [
  {
    id: 'launch',
    name: 'راه‌اندازی',
    price: 2.9,
    credits: 700,
    desc: 'برای کسب‌وکار تازه؛ برند + لندینگ + سئوی پایه.',
    features: [
      'برندینگ کامل + Brand Kit',
      'لندینگ تک‌صفحه',
      'audit + ۵ اصلاح سئو',
      '۲۰ عکس در ماه',
      'پایش سایت',
      'پشتیبانی ۴۸ ساعته',
    ],
  },
  {
    id: 'grow',
    name: 'رشد',
    price: 6.9,
    credits: 2000,
    desc: 'برای کسب‌وکار فعال؛ همهٔ ابزارها، یک تیم.',
    features: [
      'همهٔ ۸ ورک‌اسپیس',
      'سایت ۵ صفحه + ۲ بازبینی',
      'ویدیوی کوتاه',
      'اقدامات امن Care',
      'کمپین مارکتینگ',
      '۲ بازبینی انسانی در ماه',
      'پشتیبانی ۲۴ ساعته',
    ],
    featured: true,
  },
  {
    id: 'agency',
    name: 'آژانس',
    price: 18.9,
    credits: 6000,
    desc: 'برای آژانس‌ها و تیم‌های چندمشتری.',
    features: [
      '۱۰ پروژه / ۱۰ سایت',
      'وایت‌لیبل گزارش',
      'سایت اختصاصی + مدیر پروژه',
      'SLA ۸ ساعته',
      '۵ بازبینی انسانی',
      'API و Webhook',
      'مدیر موفقیت اختصاصی',
    ],
  },
]

const bundles = [
  { credits: 500, price: 2.9 },
  { credits: 1000, price: 4.3 },
  { credits: 2000, price: 7.8 },
  { credits: 4000, price: 14.4 },
  { credits: 8000, price: 26.4 },
]

const supportOptions = [
  { id: 'standard', name: 'استاندارد', note: '۴۸ ساعت', price: 0 },
  { id: 'priority', name: 'اولویت‌دار', note: '۲۴ ساعت', price: 0.5 },
  { id: 'dedicated', name: 'اختصاصی', note: '۸ ساعت', price: 1.5 },
]

function formatM(value: number) {
  return `${value.toLocaleString('fa-IR', { maximumFractionDigits: 1 })} م`
}

function standardPlanFor(credits: number, projects: number, sites: number, seats: number) {
  if (credits <= 700 && projects <= 1 && sites <= 1 && seats <= 1) return plans[0]
  if (credits <= 2000 && projects <= 3 && sites <= 3 && seats <= 3) return plans[1]
  if (credits <= 6000 && projects <= 10 && sites <= 10 && seats <= 5) return plans[2]
  return null
}

export function PricingPage() {
  const [annual, setAnnual] = useState(false)
  const [credits, setCredits] = useState(2000)
  const [projects, setProjects] = useState(2)
  const [sites, setSites] = useState(2)
  const [seats, setSeats] = useState(2)
  const [support, setSupport] = useState('standard')

  const bundle = bundles.find((item) => item.credits === credits) ?? bundles[0]
  const supportOption = supportOptions.find((item) => item.id === support) ?? supportOptions[0]

  const customMonthly = useMemo(() => {
    const capacity =
      Math.max(0, projects - 1) * 0.3 +
      Math.max(0, sites - 1) * 0.5 +
      Math.max(0, seats - 1) * 0.3
    return bundle.price + capacity + supportOption.price
  }, [bundle, projects, sites, seats, supportOption])

  const standard = standardPlanFor(credits, projects, sites, seats)
  const compare = standard ? customMonthly - standard.price : null

  return (
    <div className="simple-page">
      <section className="simple-hero">
        <div className="container">
          <Badge tone="brand"><Sparkles size={14} /> قیمت‌گذاری</Badge>
          <h1>یک حساب، یک کیف پول، هشت ورک‌اسپیس.</h1>
          <p>
            با هر پلن، همهٔ ابزارها را می‌بینی؛ سطح اجرا، ظرفیت و اعتبار مشخص است.
            اگر اعتبارت تمام شد، شارژ می‌کنی یا ارتقا می‌دهی.
          </p>
          <div className="j-price-toggle">
            <button type="button" className={!annual ? 'active' : ''} onClick={() => setAnnual(false)}>ماهانه</button>
            <button type="button" className={annual ? 'active' : ''} onClick={() => setAnnual(true)}>
              سالانه <span>۲ ماه رایگان</span>
            </button>
          </div>
        </div>
      </section>

      <section className="section">
        <div className="container">
          <div className="pricing-grid">
            {plans.map((plan) => (
              <Card key={plan.id} className={`price-card j-price-card ${plan.featured ? 'price-featured' : ''}`}>
                {plan.featured ? <Badge tone="brand">پیشنهاد جاریست</Badge> : null}
                <span className="price-name">{plan.name}</span>
                <div className="price-value">
                  {formatM(annual ? plan.price * 10 : plan.price)} <small>تومان / {annual ? 'سال' : 'ماه'}</small>
                </div>
                <div className="j-plan-credits">
                  <Sparkles size={14} /> {plan.credits.toLocaleString('fa-IR')} اعتبار در ماه
                </div>
                <p>{plan.desc}</p>
                <ul className="check-list">
                  {plan.features.map((feature) => (
                    <li key={feature}><Check size={15} /> {feature}</li>
                  ))}
                </ul>
                <Link to="/signup">
                  <Button variant={plan.featured ? 'primary' : 'secondary'} className="w-full">
                    شروع با {plan.name}
                  </Button>
                </Link>
              </Card>
            ))}
          </div>
          <p className="j-price-note">
            در همهٔ پلن‌ها، هر ۸ ورک‌اسپیس قابل مشاهده و برنامه‌ریزی هستند. اجرای واقعی با اعتبار و entitlement انجام می‌شود.
          </p>
        </div>
      </section>

      <section className="section section-soft">
        <div className="container">
          <div className="section-head">
            <span className="eyebrow">پلن سفارشی</span>
            <h2>مصرفت را خودت تنظیم کن</h2>
            <p>اعتبار، ظرفیت و پشتیبانی را انتخاب کن؛ جمع کل و مقایسه با پلن استاندارد را ببین.</p>
          </div>

          <div className="j-builder">
            <Card className="j-builder-form">
              <div className="j-builder-step">
                <span className="j-builder-label">۱. اعتبار ماهانه</span>
                <div className="j-choice-row">
                  {bundles.map((item) => (
                    <button
                      key={item.credits}
                      type="button"
                      className={`j-choice ${credits === item.credits ? 'active' : ''}`}
                      onClick={() => setCredits(item.credits)}
                    >
                      {item.credits.toLocaleString('fa-IR')}
                    </button>
                  ))}
                </div>
              </div>

              <div className="j-builder-step">
                <span className="j-builder-label">۲. ظرفیت</span>
                <div className="j-counter-grid">
                  <Counter label="پروژه" value={projects} setValue={setProjects} min={1} max={10} />
                  <Counter label="سایت" value={sites} setValue={setSites} min={1} max={10} />
                  <Counter label="کاربر" value={seats} setValue={setSeats} min={1} max={5} />
                </div>
              </div>

              <div className="j-builder-step">
                <span className="j-builder-label">۳. پشتیبانی</span>
                <div className="j-choice-row">
                  {supportOptions.map((item) => (
                    <button
                      key={item.id}
                      type="button"
                      className={`j-choice ${support === item.id ? 'active' : ''}`}
                      onClick={() => setSupport(item.id)}
                    >
                      {item.name} <small>{item.note}</small>
                    </button>
                  ))}
                </div>
              </div>
            </Card>

            <Card className="j-builder-summary">
              <div className="j-builder-summary-head">
                <span className="j-builder-icon"><SlidersHorizontal size={18} /></span>
                <div>
                  <strong>جمع کل</strong>
                  <span>{annual ? 'سالانه' : 'ماهانه'}</span>
                </div>
              </div>

              <div className="j-summary-rows">
                <div><span>اعتبار {credits.toLocaleString('fa-IR')}</span><strong>{formatM(bundle.price)}</strong></div>
                <div><span>ظرفیت اضافه</span><strong>{formatM(customMonthly - bundle.price - supportOption.price)}</strong></div>
                <div><span>پشتیبانی</span><strong>{supportOption.price ? formatM(supportOption.price) : 'شامل'}</strong></div>
              </div>

              <div className="j-summary-total">
                <span>هزینهٔ {annual ? 'سالانه' : 'ماهانه'}</span>
                <strong>{formatM(annual ? customMonthly * 10 : customMonthly)} <small>تومان</small></strong>
              </div>

              {compare !== null ? (
                <div className={`j-compare ${compare <= 0 ? 'good' : ''}`}>
                  {compare <= 0
                    ? `این ترکیب ${formatM(Math.abs(compare))} از پلن ${standard?.name} ارزان‌تر است.`
                    : `پلن ${standard?.name} برای این ترکیب ${formatM(compare)} ارزان‌تر است.`}
                </div>
              ) : (
                <div className="j-compare">این ترکیب فقط با پلن سفارشی ممکن است.</div>
              )}

              <Link to="/signup">
                <Button className="w-full">شروع با پلن سفارشی</Button>
              </Link>
              <p className="j-summary-note"><ShieldCheck size={14} /> حداقل ۲.۹ میلیون تومان · بدون هزینهٔ پنهان</p>
            </Card>
          </div>
        </div>
      </section>

      <section className="section">
        <div className="container">
          <div className="section-head">
            <span className="eyebrow">اعتماد</span>
            <h2>سؤال‌های رایج</h2>
          </div>
          <div className="j-price-faq">
            {[
              ['اگر اعتبارم تمام شود چه می‌شود؟', 'می‌توانی اعتبار بخری یا پلن را ارتقا بدهی. اجرای جاری تا سقف ۱۰٪ بیش از برآورد کامل می‌شود.'],
              ['اعتبار باقی‌مانده می‌سوزد؟', 'اعتبار پلن تا ۳۰ روز و اعتبار خریداری‌شده تا ۱۲ ماه قابل استفاده است.'],
              ['می‌توانم بعداً پلن را عوض کنم؟', 'بله؛ ارتقا فوری و تنزل در پایان دوره. اعتبار باقی می‌ماند.'],
              ['مدل هوش مصنوعی را می‌بینم؟', 'نه. جاریست فقط «ایجنت جاریست» و خروجی را نشان می‌دهد؛ انتخاب مدل داخلی است.'],
            ].map(([question, answer]) => (
              <div className="j-price-faq-item" key={question}>
                <strong>{question}</strong>
                <p>{answer}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      <section className="section">
        <div className="container j-price-cta">
          <div>
            <span className="eyebrow">شروع</span>
            <h2>اول یک ورک‌اسپیس، بعد بقیه.</h2>
            <p>با راه‌اندازی شروع کن؛ هر وقت رشد کردی، ارتقا بده.</p>
          </div>
          <Link to="/signup"><Button size="lg">شروع رایگان <ArrowLeft size={17} /></Button></Link>
        </div>
      </section>
    </div>
  )
}

function Counter({
  label,
  value,
  setValue,
  min,
  max,
}: {
  label: string
  value: number
  setValue: (value: number) => void
  min: number
  max: number
}) {
  return (
    <div className="j-counter">
      <span>{label}</span>
      <div>
        <button type="button" onClick={() => setValue(Math.max(min, value - 1))} disabled={value <= min} aria-label={`کاهش ${label}`}>
          <Minus size={14} />
        </button>
        <strong>{value.toLocaleString('fa-IR')}</strong>
        <button type="button" onClick={() => setValue(Math.min(max, value + 1))} disabled={value >= max} aria-label={`افزایش ${label}`}>
          <Plus size={14} />
        </button>
      </div>
    </div>
  )
}
