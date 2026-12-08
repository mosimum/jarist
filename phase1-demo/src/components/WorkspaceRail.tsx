import { NavLink } from 'react-router-dom'
import { Book1, Layer, Setting2 } from 'iconsax-react'
import { homeWorkspace, workspaces, type WorkspaceKey } from '../data/workspaces'

interface WorkspaceRailProps {
  className?: string
  activeKey?: WorkspaceKey | null
  onNavigate?: () => void
}

export function WorkspaceRail({ className = '', activeKey = null, onNavigate }: WorkspaceRailProps) {
  const active = (key: WorkspaceKey, isActive: boolean) => isActive || activeKey === key

  return (
    <aside className={`j-rail ${className}`} aria-label="ورک‌اسپیس‌ها">
      <div className="j-rail-group">
        <NavLink
          to={homeWorkspace.to}
          end
          onClick={onNavigate}
          className={({ isActive }) => `j-rail-item ${active('home', isActive) ? 'active' : ''}`}
        >
          <span className="j-rail-icon"><homeWorkspace.icon size={21} variant="Broken" /></span>
          <span className="j-rail-label">{homeWorkspace.short}</span>
        </NavLink>

        {workspaces.map((workspace) => (
          <NavLink
            key={workspace.key}
            to={workspace.to}
            onClick={onNavigate}
            className={({ isActive }) => `j-rail-item ${active(workspace.key, isActive) ? 'active' : ''}`}
          >
            <span className="j-rail-icon"><workspace.icon size={21} variant="Broken" /></span>
            <span className="j-rail-label">{workspace.short}</span>
          </NavLink>
        ))}
      </div>

      <div className="j-rail-group j-rail-bottom">
        <NavLink
          to="/app/brand"
          onClick={onNavigate}
          className={({ isActive }) => `j-rail-item j-rail-util ${isActive ? 'active' : ''}`}
        >
          <span className="j-rail-icon"><Book1 size={19} variant="Broken" /></span>
          <span className="j-rail-label">مغز برند</span>
        </NavLink>
        <NavLink
          to="/app/library"
          onClick={onNavigate}
          className={({ isActive }) => `j-rail-item j-rail-util ${isActive ? 'active' : ''}`}
        >
          <span className="j-rail-icon"><Layer size={19} variant="Broken" /></span>
          <span className="j-rail-label">کتابخانه</span>
        </NavLink>
        <NavLink
          to="/app/settings"
          onClick={onNavigate}
          className={({ isActive }) => `j-rail-item j-rail-util ${isActive ? 'active' : ''}`}
        >
          <span className="j-rail-icon"><Setting2 size={19} variant="Broken" /></span>
          <span className="j-rail-label">تنظیمات</span>
        </NavLink>
      </div>
    </aside>
  )
}
