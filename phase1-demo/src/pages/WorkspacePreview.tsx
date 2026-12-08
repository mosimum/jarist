import { Link } from 'react-router-dom'
import {
  ArrowLeft,
  Check,
  FileText,
  Image as ImageIcon,
  LayoutGrid,
  Mail,
  MessageCircle,
  Send,
  Sparkles,
  Video,
  Wand2,
  Workflow,
} from 'lucide-react'
import { Badge, Button, Card, CardHeader, Progress, Stat } from '../components/ui'
import { useDemo } from '../context/DemoContext'
import { workspaces, type WorkspaceKey } from '../data/workspaces'

const content: Record<string, {
  eyebrow: string
  title: string
  description: string
  stats: { label: string; value: string; hint: string }[]
  blocks: string[]
  next: string
}> = {
  branding: {
    eyebrow: 'برندینگ · Brand Studio',
    title: 'هویت برندت را کامل کن',
    description: 'استراتژی، لوگو، پالت، لحن و Brand Kit؛ همه در یک اتاق.',
    stats: [
      { label: 'کامل‌بودن برند', value: '۸۲٪', hint: '۲ بخش باقی‌مانده' },
      { label: 'جهت‌های خلاق', value: '۳', hint: '۱ جهت انتخاب‌شده' },
      { label: 'دارایی‌های برند', value: '۲۴', hint: 'لوگو، پالت، قالب' },
    ],
    blocks: ['استراتژی برند', 'لوگو و نسخه‌ها', 'Brand Kit', 'کاربردهای سوشال'],
    next: 'لوگوی پکیج هدیه را نهایی کن و Brand Kit را منتشر کن.',
  },
  web: {
    eyebrow: 'طراحی وب سایت · Web Studio',
    title: 'از بریف تا سایت زنده',
    description: 'سایت‌مپ، صفحه‌ها، QA و انتشار؛ با بازبینی انسان.',
    stats: [
      { label: 'صفحه‌های سایت', value: '۵', hint: '۲ صفحه در بازبینی' },
      { label: 'آمادگی Staging', value: '۹۶٪', hint: 'QA پاس شده' },
      { label: 'Lighthouse', value: '۸۸', hint: 'موبایل' },
    ],
    blocks: ['سایت‌مپ', 'طراحی صفحه', 'محتوا', 'QA و انتشار'],
    next: 'نسخهٔ موبایل هیرو را ساده‌تر کن و بعد staging را به‌روزرسانی کن.',
  },
  content: {
    eyebrow: 'تولید محتوا · Content Studio',
    title: 'متن، عکس و ویدیو با یک پرامپت',
    description: 'از تقویم محتوا تا استوری‌بورد و رندر نهایی؛ با Brand QA.',
    stats: [
      { label: 'دارایی این ماه', value: '۱۲', hint: '۴ در صف تولید' },
      { label: 'نرخ تأیید', value: '۷۸٪', hint: 'بدون بازکاری' },
      { label: 'اعتبار رسانه', value: '۲۴۰', hint: 'مصرف ماه' },
    ],
    blocks: ['تقویم محتوا', 'ادیتور متن', 'استودیوی عکس', 'تایم‌لاین ویدیو'],
    next: 'ویدیوی ۱۵ ثانیه‌ای چای‌ساز را از استوری‌بورد به رندر ببر.',
  },
  marketing: {
    eyebrow: 'مارکتینگ · Campaign Room',
    title: 'کمپین بساز، اندازه بگیر، بهتر کن',
    description: 'پژوهش بازار، ترکیب کانال، تقویم و گزارش عملکرد.',
    stats: [
      { label: 'کمپین فعال', value: '۱', hint: '۲ در پیش‌نویس' },
      { label: 'سرنخ این ماه', value: '۱۴۲', hint: '+۱۸٪' },
      { label: 'CAC', value: '۳۲۰K', hint: 'در بودجه' },
    ],
    blocks: ['پژوهش رقبا', 'بریف کمپین', 'تقویم کانال', 'گزارش عملکرد'],
    next: 'بودجهٔ اینستاگرام را ۱۵٪ جابه‌جا کن و نتیجه را بعد از ۴۸ ساعت ببین.',
  },
  workflow: {
    eyebrow: 'ورکفلو آماده · Automation',
    title: 'کارهای تکراری را خودکار کن',
    description: 'از قالب آماده شروع کن، تست بگیر و با تأیید فعال کن.',
    stats: [
      { label: 'ورک‌فلو فعال', value: '۴', hint: '۱۲ اجرای موفق' },
      { label: 'زمان صرفه‌جویی', value: '۶.۵h', hint: 'این هفته' },
      { label: 'نرخ موفقیت', value: '۹۸٪', hint: 'بدون خطا' },
    ],
    blocks: ['گالری قالب', 'Trigger', 'Action', 'اجرا و پایش'],
    next: 'قالب «گزارش هفتگی سئو» را به تلگرام وصل کن.',
  },
}

export function WorkspacePreview({ workspaceKey }: { workspaceKey: WorkspaceKey }) {
  const workspace = workspaces.find((item) => item.key === workspaceKey)!
  const data = content[workspaceKey] ?? content.branding
  const { showToast } = useDemo()

  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">{data.eyebrow}</span>
          <h1>{data.title}</h1>
          <p className="muted">{data.description}</p>
        </div>
        <div className="page-actions">
          <Link to="/app/approvals">
            <Button variant="secondary"><Check size={16} /> تأییدها</Button>
          </Link>
          <Button onClick={() => showToast(`گفتگوی «${workspace.label}» در پنل ایجنت آماده است.`, 'info')}>
            <Wand2 size={16} /> شروع با ایجنت
          </Button>
        </div>
      </div>

      <div className="stat-grid">
        {data.stats.map((stat) => (
          <Stat
            key={stat.label}
            label={stat.label}
            value={stat.value}
            hint={stat.hint}
            icon={<workspace.icon size={18} variant="Broken" />}
          />
        ))}
      </div>

      <div className="j-preview-grid">
        <Card className="j-preview-canvas">
          <CardHeader
            title="بوم ورک‌اسپیس"
            subtitle="پیش‌نمایش ساختار؛ داده و تعامل کامل در فاز بعدی"
            action={<Badge tone="info">در حال ساخت</Badge>}
          />
          <div className="j-preview-hero">
            <span className="j-preview-icon">
              <workspace.icon size={30} variant="Broken" />
            </span>
            <div>
              <strong>{workspace.label}</strong>
              <p>{workspace.description}</p>
            </div>
          </div>
          <div className="j-preview-blocks">
            {data.blocks.map((block, index) => (
              <div className="j-preview-block" key={block}>
                <span>{String(index + 1).padStart(2, '0')}</span>
                <strong>{block}</strong>
                <Progress value={index === 0 ? 86 : index === 1 ? 64 : index === 2 ? 42 : 24} tone="brand" />
              </div>
            ))}
          </div>
          <div className="j-preview-note">
            <Sparkles size={16} />
            <span>{data.next}</span>
          </div>
        </Card>

        <Card>
          <CardHeader title="ایجنت این ورک‌اسپیس" subtitle="پیشنهادهای آماده" />
          <div className="j-preview-agent">
            <span className="j-preview-agent-avatar">
              <workspace.icon size={18} variant="Broken" />
            </span>
            <p>
              من context این ورک‌اسپیس و مغز برند را می‌دانم. بگو چه هدفی داری؛
              پلن، هزینه و خروجی را قبل از اجرا نشان می‌دهم.
            </p>
          </div>
          <div className="j-preview-prompts">
            {['از کجا شروع کنم؟', 'یک نمونه بساز', 'هزینه و زمان چقدر است؟'].map((prompt) => (
              <button key={prompt} type="button">{prompt}</button>
            ))}
          </div>
          <Link to="/app/threads" className="j-text-link">
            دیدن گفتگوهای این ورک‌اسپیس <ArrowLeft size={15} />
          </Link>
        </Card>
      </div>

      <WorkspaceExtras workspaceKey={workspaceKey} />
    </div>
  )
}

function WorkspaceExtras({ workspaceKey }: { workspaceKey: WorkspaceKey }) {
  if (workspaceKey === 'branding') {
    return (
      <div className="j-ws-extra">
        <Card>
          <CardHeader title="جهت‌های خلاق" subtitle="۳ مسیر پیشنهادی" action={<Badge tone="warning">۱ انتخاب‌شده</Badge>} />
          <div className="j-direction-grid">
            {[
              ['مینیمال گرم', 'کرم · قهوه‌ای · سبز زیتونی'],
              ['صنعتی نرم', 'گرافیت · خاکستری · لیمویی'],
              ['لوکس روزمره', 'مشکی · طلایی مات · سفید'],
            ].map(([name, palette]) => (
              <div className="j-direction-card" key={name}>
                <span className="j-direction-swatch" />
                <strong>{name}</strong>
                <p>{palette}</p>
                <button type="button">انتخاب</button>
              </div>
            ))}
          </div>
        </Card>
        <Card>
          <CardHeader title="پالت برند" subtitle="Lime · Graphite · Soft · Sage" />
          <div className="j-swatch-row">
            <span style={{ background: '#C7F464' }} />
            <span style={{ background: '#202522' }} />
            <span style={{ background: '#F7F9F6' }} />
            <span style={{ background: '#A9B5A5' }} />
          </div>
          <p className="muted small">پالت در همهٔ ورک‌اسپیس‌ها اعمال می‌شود.</p>
        </Card>
      </div>
    )
  }

  if (workspaceKey === 'web') {
    return (
      <div className="j-ws-extra">
        <Card>
          <CardHeader title="صفحه‌های سایت" subtitle="۵ صفحه · ۲ در بازبینی" />
          <div className="j-list">
            {[
              ['خانه', 'آماده', 'success'],
              ['محصولات', 'بازبینی', 'warning'],
              ['درباره ما', 'آماده', 'success'],
              ['بلاگ', 'در تولید', 'info'],
              ['تماس', 'آماده', 'success'],
            ].map(([name, status, tone]) => (
              <div className="j-list-row" key={name}>
                <span className="j-list-icon"><LayoutGrid size={15} /></span>
                <strong>{name}</strong>
                <Badge tone={tone as 'success' | 'warning' | 'info'}>{status}</Badge>
              </div>
            ))}
          </div>
        </Card>
        <Card>
          <CardHeader title="QA قبل از انتشار" subtitle="۳ بررسی" />
          <div className="j-check-list">
            {['ریسپانسیو موبایل', 'Lighthouse > 85', 'فرم و ترکینگ'].map((item) => (
              <div key={item}><Check size={14} /> {item}</div>
            ))}
          </div>
          <Progress value={96} tone="success" />
        </Card>
      </div>
    )
  }

  if (workspaceKey === 'content') {
    return (
      <div className="j-ws-extra">
        <Card>
          <CardHeader title="کتابخانهٔ رسانه" subtitle="۱۲ دارایی این ماه" action={<Badge tone="info">۴ در صف</Badge>} />
          <div className="j-media-grid">
            {[
              ['عکس محصول', 'image'],
              ['ویدیو ۱۵ث', 'video'],
              ['کاور سوشال', 'image'],
              ['اسکریپت', 'doc'],
            ].map(([name, type]) => (
              <div className="j-media-tile" key={name}>
                <span>{type === 'image' ? <ImageIcon size={20} /> : type === 'video' ? <Video size={20} /> : <FileText size={20} />}</span>
                <strong>{name}</strong>
              </div>
            ))}
          </div>
        </Card>
        <Card>
          <CardHeader title="قدم بعدی" subtitle="استودیوی ویدیو" />
          <p className="muted small">ویدیوی ۱۵ ثانیه‌ای چای‌ساز آمادهٔ استوری‌بورد است؛ ۶ فریم و صدای فارسی.</p>
          <div className="j-progress-steps">
            <span className="done">اسکریپت</span>
            <span className="active">استوری‌بورد</span>
            <span>رندر</span>
          </div>
        </Card>
      </div>
    )
  }

  if (workspaceKey === 'marketing') {
    return (
      <div className="j-ws-extra">
        <Card>
          <CardHeader title="کانال‌های کمپین" subtitle="بودجه و عملکرد" />
          <div className="j-list">
            {[
              { name: 'اینستاگرام', budget: '۴۵٪ بودجه', tone: 'success' as const, icon: MessageCircle },
              { name: 'تلگرام', budget: '۲۵٪ بودجه', tone: 'info' as const, icon: Send },
              { name: 'گوگل', budget: '۲۰٪ بودجه', tone: 'warning' as const, icon: LayoutGrid },
              { name: 'ایمیل', budget: '۱۰٪ بودجه', tone: 'neutral' as const, icon: Mail },
            ].map(({ name, budget, tone, icon: Icon }) => (
              <div className="j-list-row" key={name}>
                <span className="j-list-icon"><Icon size={15} /></span>
                <strong>{name}</strong>
                <Badge tone={tone}>{budget}</Badge>
              </div>
            ))}
          </div>
        </Card>
        <Card>
          <CardHeader title="قیف این ماه" subtitle="از بازدید تا سرنخ" />
          <div className="j-funnel">
            <div style={{ width: '100%' }}>بازدید <strong>۲۴٬۸۰۰</strong></div>
            <div style={{ width: '62%' }}>کلیک <strong>۳٬۲۰۰</strong></div>
            <div style={{ width: '38%' }}>سرنخ <strong>۱۴۲</strong></div>
          </div>
        </Card>
      </div>
    )
  }

  return (
    <div className="j-ws-extra">
      <Card>
        <CardHeader title="قالب‌های آماده" subtitle="۴ قالب فعال" />
        <div className="j-list">
          {['گزارش هفتگی سئو', 'سرنخ جدید → CRM', 'سبد رهاشده', 'نظرات محصول'].map((name) => (
            <div className="j-list-row" key={name}>
              <span className="j-list-icon"><Workflow size={15} /></span>
              <strong>{name}</strong>
              <Badge tone="success">فعال</Badge>
            </div>
          ))}
        </div>
      </Card>
      <Card>
        <CardHeader title="آخرین اجراها" subtitle="۳ اجرا" />
        <div className="j-run-mini">
          <div><span>گزارش هفتگی</span><strong>۰۹:۰۰</strong><Badge tone="success">موفق</Badge></div>
          <div><span>سرنخ جدید</span><strong>۱۱:۲۴</strong><Badge tone="success">موفق</Badge></div>
          <div><span>نظرات محصول</span><strong>دیروز</strong><Badge tone="warning">در انتظار</Badge></div>
        </div>
      </Card>
    </div>
  )
}
