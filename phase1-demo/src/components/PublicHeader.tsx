import { useState } from 'react'
import { Link, NavLink, useNavigate } from 'react-router-dom'
import { ArrowLeft, LogOut, Menu, X } from 'lucide-react'
import { Button, Logo, ThemeToggle } from './ui'
import { publicTools } from '../data/workspaces'
import { useAuth } from '../context/AuthContext'

const navItems = publicTools.map((workspace) => ({
  to: workspace.publicPath,
  label: workspace.label,
}))

export function PublicHeader() {
  const [open, setOpen] = useState(false)
  const { user, loading, logout } = useAuth()
  const navigate = useNavigate()

  const handleLogout = async () => {
    await logout()
    navigate('/')
  }
  return (
    <header className="public-header">
      <div className="container header-inner">
        <Link to="/" className="brand-link" aria-label="جاریست">
          <Logo />
        </Link>
        <nav className={`public-nav ${open ? 'is-open' : ''}`} aria-label="ناوبری اصلی">
          {navItems.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              className={({ isActive }) => `nav-link ${isActive ? 'active' : ''}`}
              onClick={() => setOpen(false)}
            >
              {item.label}
            </NavLink>
          ))}
          <Link to="/pricing" className="nav-link" onClick={() => setOpen(false)}>
            قیمت
          </Link>
        </nav>
        <div className="header-actions">
          <ThemeToggle />
          {!loading && user ? (
            <>
              <Link to="/app">
                <Button size="sm">
                  داشبورد <ArrowLeft size={14} />
                </Button>
              </Link>
              <button type="button" className="nav-link logout-link" onClick={() => void handleLogout()}>
                خروج <LogOut size={14} />
              </button>
            </>
          ) : null}
          {!loading && !user ? (
            <>
              <Link to="/login" className="nav-link login-link">
                ورود
              </Link>
              <Link to="/signup">
                <Button size="sm">
                  شروع رایگان <ArrowLeft size={16} />
                </Button>
              </Link>
            </>
          ) : null}
          <button
            className="icon-btn mobile-menu-btn"
            onClick={() => setOpen((value) => !value)}
            aria-label="منو"
            type="button"
          >
            {open ? <X size={20} /> : <Menu size={20} />}
          </button>
        </div>
      </div>
    </header>
  )
}
