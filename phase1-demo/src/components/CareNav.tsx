import { NavLink } from 'react-router-dom'

const tabs = [
  { to: '/app/care', label: 'نمای کلی', end: true },
  { to: '/app/care/health', label: 'سلامت سایت' },
  { to: '/app/care/incidents', label: 'رخدادها' },
  { to: '/app/care/tickets', label: 'تیکت‌ها' },
  { to: '/app/care/reports', label: 'گزارش‌ها' },
]

export function CareNav() {
  return (
    <nav className="j-subnav" aria-label="بخش‌های پشتیبانی">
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
