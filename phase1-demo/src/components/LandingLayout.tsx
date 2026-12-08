import { Outlet } from 'react-router-dom'
import { PublicHeader } from './PublicHeader'

export function LandingLayout() {
  return (
    <div className="landing-shell hub-shell">
      <PublicHeader />
      <main className="landing-main">
        <Outlet />
      </main>
    </div>
  )
}
