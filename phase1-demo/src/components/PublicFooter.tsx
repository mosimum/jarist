import { Link } from 'react-router-dom'
import { Logo } from './ui'
import { publicTools } from '../data/workspaces'

export function PublicFooter({ minimal = false }: { minimal?: boolean }) {
  if (minimal) {
    return (
      <footer className="landing-footer">
        <div className="landing-footer-inner">
          <Logo compact />
          <span>© ۱۴۰۵ جاریست</span>
          <div className="landing-footer-links">
            <Link to="/pricing">قیمت</Link>
            <Link to="/contact">تماس</Link>
            <Link to="/security">امنیت</Link>
          </div>
        </div>
      </footer>
    )
  }

  return (
    <footer className="public-footer">
      <div className="container footer-grid">
        <div>
          <Logo />
          <p className="muted footer-text">
            تیم هوش مصنوعی سایت و کسب‌وکار شما. کار را انجام می‌دهد، شما تأیید می‌کنید.
          </p>
        </div>
        <div>
          <h4>ورک‌اسپیس‌ها</h4>
          {publicTools.map((workspace) => (
            <Link key={workspace.key} to={workspace.publicPath}>{workspace.label}</Link>
          ))}
        </div>
        <div>
          <h4>پلتفرم</h4>
          <Link to="/pricing">قیمت‌گذاری</Link>
          <Link to="/security">امنیت</Link>
          <Link to="/about">درباره ما</Link>
          <Link to="/blog">بلاگ</Link>
        </div>
        <div>
          <h4>شروع</h4>
          <Link to="/signup">ثبت‌نام رایگان</Link>
          <Link to="/login">ورود</Link>
          <Link to="/app">پنل کاربری</Link>
          <Link to="/contact">تماس</Link>
        </div>
      </div>
      <div className="container footer-bottom">
        <span>© ۱۴۰۵ جاریست</span>
        <span>ساخته‌شده برای کسب‌وکارهای فارسی‌زبان</span>
      </div>
    </footer>
  )
}
