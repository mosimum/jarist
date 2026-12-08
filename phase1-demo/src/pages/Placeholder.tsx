import { Link, useLocation } from 'react-router-dom'
import { ArrowLeft, FileText, Search, ShieldCheck, Sparkles } from 'lucide-react'
import { Badge, Button, Card, EmptyState } from '../components/ui'
import { SeoNav } from '../components/SeoNav'

const map: Record<string, { title: string; desc: string; icon: typeof Search }> = {
  '/app/seo/keywords': { title: 'کلمات کلیدی', desc: 'تحقیق، خوشه‌بندی و امتیاز فرصت در نسخهٔ کامل.', icon: Search },
  '/app/seo/content': { title: 'محتوا', desc: 'brief، پیش‌نویس، QA و ساخت پیش‌نویس وردپرس.', icon: FileText },
  '/app/seo/rank': { title: 'رتبه', desc: 'روند GSC، snapshot و هشدار افت.', icon: Sparkles },
  '/app/seo/reports': { title: 'گزارش‌های سئو', desc: 'گزارش ماهانه PDF با داده واقعی.', icon: FileText },
  '/app/care/health': { title: 'سلامت سایت', desc: 'جزئیات uptime، SSL، بکاپ، امنیت و نسخه‌ها.', icon: ShieldCheck },
  '/app/care/incidents': { title: 'رخدادها', desc: 'لیست کامل رخدادها، تشخیص و اقدام.', icon: ShieldCheck },
  '/app/care/tickets': { title: 'تیکت‌ها', desc: 'گفت‌وگو با تیم پشتیبانی و context اجرا.', icon: FileText },
  '/app/care/reports': { title: 'گزارش‌های مراقبت', desc: 'گزارش ارزش ماهانه: چه چیزی بررسی و رفع شد.', icon: FileText },
}

export function ModulePlaceholder() {
  const { pathname } = useLocation()
  const item = map[pathname] ?? { title: 'ماژول', desc: 'این بخش در نسخهٔ کامل فعال می‌شود.', icon: Sparkles }
  return (
    <div className="page">
      <div className="page-head">
        <div>
          <span className="eyebrow">Jarist</span>
          <h1>{item.title}</h1>
          <p className="muted">{item.desc}</p>
        </div>
        <Link to="/app"><Button variant="secondary"><ArrowLeft size={16} /> بازگشت</Button></Link>
      </div>
      {pathname.startsWith('/app/seo') ? <SeoNav /> : null}
      <Card>
        <EmptyState
          icon={<item.icon size={22} />}
          title="این بخش در حال تکمیل است"
          description="مسیر و ساختار آماده است؛ داده و تعامل کامل در پیاده‌سازی فاز ۱ اضافه می‌شود."
          action={<Link to="/app/approvals"><Button>دیدن صندوق تأیید</Button></Link>}
        />
      </Card>
      <Card className="info-card" >
        <Sparkles size={18} />
        <div>
          <strong>این صفحه در نقشهٔ محصول وجود دارد</strong>
          <p className="muted small">API، داده و UI آن در مستندات `13-PHASE-1-MVP-SPEC.md` و `18-TOOL-AGENT-STRUCTURES.md` تعریف شده است.</p>
        </div>
      </Card>
    </div>
  )
}
