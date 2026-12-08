import { NavLink } from 'react-router-dom'

const tabs = [
  { to: '/app/optimize', label: 'نمای کلی', end: true },
  { to: '/app/optimize/audit', label: 'بررسی سایت' },
  { to: '/app/optimize/products', label: 'محصولات' },
  { to: '/app/optimize/monitor', label: 'پایش' },
  { to: '/app/optimize/reports', label: 'گزارش‌ها' },
]

export function OptimizeNav() {
  return (
    <nav className="j-subnav" aria-label="بخش‌های بهینه سازی">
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
