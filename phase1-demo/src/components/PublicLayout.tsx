import { Link, Outlet } from 'react-router-dom'
import { PublicFooter } from './PublicFooter'
import { PublicHeader } from './PublicHeader'

export function PublicLayout() {
  return (
    <div className="public-shell">
      <div className="demo-ribbon">
        <span>نسخهٔ بتا · ساخته‌شده برای کسب‌وکارهای ایرانی</span>
        <Link to="/app">ورود به پنل</Link>
      </div>
      <PublicHeader />
      <main>
        <Outlet />
      </main>
      <PublicFooter />
    </div>
  )
}
