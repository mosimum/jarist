import { Link } from 'react-router-dom'
import {
  ArrowLeft,
  BarChart3,
  BookOpen,
  Check,
  FileText,
  Mail,
  PenTool,
  ShieldCheck,
  ShoppingBag,
  Sparkles,
} from 'lucide-react'
import { Badge, Button, Card, EmptyState } from '../components/ui'

export function Pricing() {
  return (
    <div className="simple-page">
      <section className="simple-hero">
        <div className="container">
          <Badge tone="brand">قیمت‌گذاری</Badge>
          <h1>شفاف، قابل پیش‌بینی، بدون غافلگیری</h1>
          <p>اشتراک برای دسترسی، کیف پول برای مصرف. هر کار قبل از اجرا برآورد هزینه دارد.</p>
        </div>
      </section>
      <section className="section">
        <div className="container pricing-grid">
          {[
            { name: 'شروع', price: '۲٬۵۰۰٬۰۰۰', desc: 'یک سایت، شروع سئو', items: ['۵۰۰ اعتبار ماهانه', '۱ پروژه / ۱ سایت', 'audit و ۴ مقاله'] },
            { name: 'کسب‌وکار', price: '۹٬۰۰۰٬۰۰۰', desc: 'سئو + مراقبت', items: ['۲٬۵۰۰ اعتبار ماهانه', '۳ پروژه / ۳ سایت', 'اقدام امن و SLA'], featured: true },
            { name: 'آژانس', price: '۲۸٬۰۰۰٬۰۰۰', desc: 'مدیریت چند مشتری', items: ['۹٬۰۰۰ اعتبار ماهانه', '۱۵ پروژه / ۱۵ سایت', 'گزارش وایت‌لیبل'] },
          ].map((plan) => (
            <Card key={plan.name} className={`price-card ${plan.featured ? 'price-featured' : ''}`}>
              {plan.featured ? <Badge tone="brand">پیشنهاد جاریست</Badge> : null}
              <span className="price-name">{plan.name}</span>
              <div className="price-value">{plan.price} <small>تومان/ماه</small></div>
              <p>{plan.desc}</p>
              <ul className="check-list">{plan.items.map((item) => <li key={item}><Check size={16} /> {item}</li>)}</ul>
              <Link to="/signup"><Button variant={plan.featured ? 'primary' : 'secondary'} className="w-full">شروع</Button></Link>
            </Card>
          ))}
        </div>
      </section>
      <section className="section section-soft">
        <div className="container">
          <div className="section-head"><span className="eyebrow">اعتبار</span><h2>هزینه چطور حساب می‌شود؟</h2></div>
          <div className="feature-grid">
            <Card className="feature-card"><span className="feature-icon"><Check size={18} /></span><h3>برآورد قبل از اجرا</h3><p>هر Run قبل از شروع، بازهٔ اعتبار و زمان را نشان می‌دهد.</p></Card>
            <Card className="feature-card"><span className="feature-icon"><Check size={18} /></span><h3>تسویهٔ واقعی</h3><p>بعد از اجرا هزینهٔ واقعی کم و مازاد آزاد می‌شود.</p></Card>
            <Card className="feature-card"><span className="feature-icon"><Check size={18} /></span><h3>سقف و هشدار</h3><p>می‌توانی سقف ماهانه بگذاری و در ۸۰٪ هشدار بگیری.</p></Card>
          </div>
        </div>
      </section>
    </div>
  )
}

function WaitlistPage({
  icon: Icon,
  name,
  title,
  description,
  features,
}: {
  icon: typeof BarChart3
  name: string
  title: string
  description: string
  features: string[]
}) {
  return (
    <div className="simple-page">
      <section className="simple-hero">
        <div className="container">
          <Badge tone="info"><Icon size={14} /> {name} · به‌زودی</Badge>
          <h1>{title}</h1>
          <p>{description}</p>
          <div className="hero-actions"><Link to="/signup"><Button size="lg">عضویت در لیست انتظار <ArrowLeft size={18} /></Button></Link></div>
        </div>
      </section>
      <section className="section">
        <div className="container feature-grid">
          {features.map((feature) => (
            <Card key={feature} className="feature-card"><span className="feature-icon"><Check size={18} /></span><h3>{feature}</h3><p>در نسخهٔ این محصول، با همان هستهٔ مشترک جاریست ارائه می‌شود.</p></Card>
          ))}
        </div>
      </section>
    </div>
  )
}

export function Market() {
  return <WaitlistPage icon={BarChart3} name="Jarist Market" title="قبل از تصمیم، بازار را بشناس." description="گزارش‌های قابل اقدام از رقبا، قیمت، مخاطب و کانال — با منبع و برچسب اطمینان." features={['نقشهٔ رقبا', 'قیمت‌گذاری', 'پرسونا و کانال', 'فرصت‌سنجی']} />
}

export function Store() {
  return <WaitlistPage icon={ShoppingBag} name="Jarist Store" title="فروشگاهت را بدون درد اداره کن." description="سفارش، موجودی، قیمت، نظرات و محتوای محصول؛ با ایجنت و تأیید تو." features={['بریفینگ روزانه', 'محتوای محصول', 'هشدار موجودی', 'پیشنهاد قیمت']} />
}

export function Studio() {
  return <WaitlistPage icon={PenTool} name="Jarist Studio" title="از ایده تا آنلاین." description="طراحی سایت، محتوای برندشده و ویدیو؛ با ایجنت و تحویل انسانی." features={['طراحی سایت وردپرس', 'پک محتوا', 'ویدیو', 'مراقبت بعد از تحویل']} />
}

export function Security() {
  return (
    <div className="simple-page">
      <section className="simple-hero">
        <div className="container">
          <Badge tone="success"><ShieldCheck size={14} /> امنیت و اعتماد</Badge>
          <h1>دادهٔ تو، کنترل تو.</h1>
          <p>جاریست با کمترین دسترسی، رمزنگاری و حسابرسی کار می‌کند. هر اقدام پرریسک تأیید می‌خواهد.</p>
        </div>
      </section>
      <section className="section">
        <div className="container feature-grid">
          <Card className="feature-card"><span className="feature-icon"><ShieldCheck size={18} /></span><h3>جداسازی داده</h3><p>دادهٔ هر سازمان جدا است و در هیچ query بدون scope استفاده نمی‌شود.</p></Card>
          <Card className="feature-card"><span className="feature-icon"><ShieldCheck size={18} /></span><h3>کلید رمزنگاری‌شده</h3><p>کلید Providerها و اتصال‌ها رمزنگاری می‌شود و در فرانت دیده نمی‌شود.</p></Card>
          <Card className="feature-card"><span className="feature-icon"><ShieldCheck size={18} /></span><h3>تأیید و بازگشت</h3><p>تغییرات با diff، بکاپ و rollback انجام می‌شوند.</p></Card>
          <Card className="feature-card"><span className="feature-icon"><ShieldCheck size={18} /></span><h3>Audit کامل</h3><p>هر اقدام حساس با actor، زمان و before/after ثبت می‌شود.</p></Card>
        </div>
      </section>
    </div>
  )
}

export function About() {
  return (
    <div className="simple-page">
      <section className="simple-hero">
        <div className="container">
          <Badge tone="brand"><Sparkles size={14} /> درباره جاریست</Badge>
          <h1>کارها باید جاری شوند.</h1>
          <p>جاریست با این باور ساخته شد که کسب‌وکار کوچک هم باید بتواند مثل یک تیم بزرگ آنلاین کار کند — بدون پیچیدگی، بدون هزینهٔ پنهان، با کنترل انسان.</p>
        </div>
      </section>
      <section className="section">
        <div className="container split-section">
          <Card className="spec-card">
            <div className="spec-row"><span>ماموریت</span><strong>ساده‌کردن ادارهٔ آنلاین کسب‌وکار</strong></div>
            <div className="spec-row"><span>اصول</span><strong>شفافیت · کنترل · نتیجه</strong></div>
            <div className="spec-row"><span>شروع</span><strong>سئو + مراقبت</strong></div>
            <div className="spec-row"><span>مسیر</span><strong>بازار · فروشگاه · استودیو</strong></div>
          </Card>
          <div>
            <h2>از حامی و فلونو، به جاریست</h2>
            <p className="muted">تجربهٔ پشتیبانی حامی و نگاه فلونو به جریان هوشمندی، در یک پلتفرم واحد جمع شده‌اند. یک برند، یک حساب، یک ایجنت.</p>
            <ul className="check-list">
              <li><Check size={16} /> یک برند، یک هویت</li>
              <li><Check size={16} /> یک حساب برای همه محصولات</li>
              <li><Check size={16} /> تمرکز بر نتیجه، نه شلوغی</li>
            </ul>
          </div>
        </div>
      </section>
    </div>
  )
}

export function Blog() {
  const posts = [
    { title: 'چطور سئوی سایت را بدون آژانس شروع کنیم؟', tag: 'سئو', time: '۸ دقیقه' },
    { title: 'چرا سایت وردپرسی قطع می‌شود؟ ۷ علت رایج', tag: 'مراقبت', time: '۶ دقیقه' },
    { title: 'هزینهٔ واقعی نگهداری سایت در سال ۱۴۰۵', tag: 'کسب‌وکار', time: '۱۰ دقیقه' },
  ]
  return (
    <div className="simple-page">
      <section className="simple-hero">
        <div className="container">
          <Badge tone="brand"><BookOpen size={14} /> بلاگ</Badge>
          <h1>راهنمای رشد و مراقبت سایت</h1>
          <p>محتوای کاربردی برای کسب‌وکارهای فارسی‌زبان.</p>
        </div>
      </section>
      <section className="section">
        <div className="container blog-grid">
          {posts.map((post) => (
            <Card key={post.title} className="blog-card" hover>
              <Badge tone="brand">{post.tag}</Badge>
              <h3>{post.title}</h3>
              <span className="muted small">{post.time} مطالعه</span>
              <span className="text-link">به‌زودی <ArrowLeft size={15} /></span>
            </Card>
          ))}
        </div>
      </section>
    </div>
  )
}

export function Contact() {
  return (
    <div className="simple-page">
      <section className="simple-hero">
        <div className="container">
          <Badge tone="brand"><Mail size={14} /> تماس</Badge>
          <h1>با ما حرف بزن</h1>
          <p>برای جلسهٔ معرفی اختصاصی، سؤال امنیتی یا همکاری.</p>
        </div>
      </section>
      <section className="section">
        <div className="container contact-grid">
          <Card>
            <div className="form-grid">
              <div className="field"><label>نام</label><input placeholder="نام شما" /></div>
              <div className="field"><label>ایمیل</label><input placeholder="you@example.com" dir="ltr" /></div>
              <div className="field field-full"><label>موضوع</label><input placeholder="درباره چه چیزی؟" /></div>
              <div className="field field-full"><label>پیام</label><textarea rows={5} placeholder="پیام شما…" /></div>
            </div>
            <Button>ارسال پیام</Button>
          </Card>
          <Card className="spec-card">
            <div className="spec-row"><span>ایمیل</span><strong>hello@jarist.ir</strong></div>
            <div className="spec-row"><span>پاسخ</span><strong>حداکثر ۱ روز کاری</strong></div>
            <div className="spec-row"><span>دمو</span><strong>آنلاین · ۳۰ دقیقه</strong></div>
          </Card>
        </div>
      </section>
    </div>
  )
}

export function NotFound() {
  return (
    <div className="simple-page">
      <div className="container section">
        <EmptyState
          icon={<FileText size={22} />}
          title="صفحه پیدا نشد"
          description="این مسیر وجود ندارد یا جابه‌جا شده است."
          action={<Link to="/"><Button>بازگشت به خانه</Button></Link>}
        />
      </div>
    </div>
  )
}
