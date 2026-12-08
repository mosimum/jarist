import { NavLink } from 'react-router-dom'

const tabs = [
  { to: '/app/seo', label: 'نمای کلی', end: true },
  { to: '/app/seo/keywords', label: 'کلمات کلیدی' },
  { to: '/app/seo/content', label: 'محتوا' },
  { to: '/app/seo/rank', label: 'رتبه' },
  { to: '/app/seo/reports', label: 'گزارش‌ها' },
]

export function SeoNav() {
  return (
    <nav className="j-subnav" aria-label="بخش‌های سئو">
      {tabs.map((tab) => (
        <NavLink
          key={tab.to}
          to={tab.to}
          end={tab.end}
          className={({ isActive }) => `j-subnav-item ${isActive ? 'active' : ''}`}
        >
          {tab.label}
        </NavLink>
      ))}
    </nav>
  )
}
