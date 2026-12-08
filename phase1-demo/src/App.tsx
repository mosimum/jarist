import { lazy, Suspense, useEffect } from 'react'
import { BrowserRouter, Navigate, Outlet, Route, Routes, useParams } from 'react-router-dom'
import { AuthProvider, useAuth } from './context/AuthContext'
import { DemoProvider } from './context/DemoContext'
import { ProjectProvider, useProject } from './context/ProjectContext'
import { AgentProvider } from './context/AgentContext'
import { useNativeApp } from './hooks/useNativeApp'
import { OfflineBanner } from './components/OfflineBanner'
import { PublicLayout } from './components/PublicLayout'
import { LandingLayout } from './components/LandingLayout'
import { AppLayout } from './components/AppLayout'
import { JaristAgent } from './components/JaristAgent'
import { ToastHost } from './components/ui'
import {
  About,
  Blog,
  Contact,
  Market,
  NotFound,
  Security,
  Store,
  Studio,
} from './pages/PublicPages'

const Landing = lazy(() => import('./pages/Landing').then((m) => ({ default: m.Landing })))
const Login = lazy(() => import('./pages/Auth').then((m) => ({ default: m.Login })))
const Signup = lazy(() => import('./pages/Auth').then((m) => ({ default: m.Signup })))
const Onboarding = lazy(() => import('./pages/Onboarding').then((m) => ({ default: m.Onboarding })))
const AppHome = lazy(() => import('./pages/AppHome').then((m) => ({ default: m.AppHome })))
const SeoOverview = lazy(() => import('./pages/SeoOverview').then((m) => ({ default: m.SeoOverview })))
const SeoKeywords = lazy(() => import('./pages/SeoKeywords').then((m) => ({ default: m.SeoKeywords })))
const SeoContent = lazy(() => import('./pages/SeoContent').then((m) => ({ default: m.SeoContent })))
const SeoRank = lazy(() => import('./pages/SeoRank').then((m) => ({ default: m.SeoRank })))
const SeoReports = lazy(() => import('./pages/SeoReports').then((m) => ({ default: m.SeoReports })))
const OptimizeOverview = lazy(() => import('./pages/OptimizeOverview').then((m) => ({ default: m.OptimizeOverview })))
const OptimizeAudit = lazy(() => import('./pages/OptimizeAudit').then((m) => ({ default: m.OptimizeAudit })))
const OptimizeProducts = lazy(() => import('./pages/OptimizeProducts').then((m) => ({ default: m.OptimizeProducts })))
const OptimizeMonitor = lazy(() => import('./pages/OptimizeMonitor').then((m) => ({ default: m.OptimizeMonitor })))
const OptimizeReports = lazy(() => import('./pages/OptimizeReports').then((m) => ({ default: m.OptimizeReports })))
const CareOverview = lazy(() => import('./pages/CareOverview').then((m) => ({ default: m.CareOverview })))
const CareIncident = lazy(() => import('./pages/CareIncident').then((m) => ({ default: m.CareIncident })))
const Approvals = lazy(() => import('./pages/Approvals').then((m) => ({ default: m.Approvals })))
const RunTimeline = lazy(() => import('./pages/RunTimeline').then((m) => ({ default: m.RunTimeline })))
const WalletPage = lazy(() => import('./pages/Wallet').then((m) => ({ default: m.WalletPage })))
const SettingsPage = lazy(() => import('./pages/Settings').then((m) => ({ default: m.SettingsPage })))
const ProfilePage = lazy(() => import('./pages/ProfilePage').then((m) => ({ default: m.ProfilePage })))
const ContentStudio = lazy(() => import('./pages/ContentStudio').then((m) => ({ default: m.ContentStudio })))
const MarketingStudio = lazy(() => import('./pages/MarketingStudio').then((m) => ({ default: m.MarketingStudio })))
const WebDesignStudio = lazy(() => import('./pages/WebDesignStudio').then((m) => ({ default: m.WebDesignStudio })))
const WorkflowStudio = lazy(() => import('./pages/WorkflowStudio').then((m) => ({ default: m.WorkflowStudio })))
const BrandingStudio = lazy(() => import('./pages/BrandingStudio').then((m) => ({ default: m.BrandingStudio })))
const CareHealth = lazy(() => import('./pages/CareHealth').then((m) => ({ default: m.CareHealth })))
const CareIncidents = lazy(() => import('./pages/CareIncidents').then((m) => ({ default: m.CareIncidents })))
const CareTickets = lazy(() => import('./pages/CareTickets').then((m) => ({ default: m.CareTickets })))
const CareReports = lazy(() => import('./pages/CareReports').then((m) => ({ default: m.CareReports })))
const AppThreads = lazy(() => import('./pages/AppThreads').then((m) => ({ default: m.AppThreads })))
const AgentThreadPage = lazy(() => import('./pages/AgentThreadPage').then((m) => ({ default: m.AgentThreadPage })))
const BrandBrain = lazy(() => import('./pages/BrandBrain').then((m) => ({ default: m.BrandBrain })))
const Library = lazy(() => import('./pages/Library').then((m) => ({ default: m.Library })))
const PricingPage = lazy(() => import('./pages/PricingPage').then((m) => ({ default: m.PricingPage })))
const ToolPage = lazy(() => import('./pages/ToolPage').then((m) => ({ default: m.ToolPage })))

function PageFallback() {
  return (
    <div className="boot-screen">
      <div className="boot-spinner" />
      <span>در حال بارگذاری…</span>
    </div>
  )
}

function RequireAuth({ children }: { children: React.ReactNode }) {
  const { user, loading } = useAuth()
  const { loading: projectsLoading } = useProject()

  if (loading || projectsLoading) return <PageFallback />
  if (!user) return <Navigate to="/login" replace />
  return <>{children}</>
}

function ProjectScope() {
  const { projectId } = useParams()
  const { selectProject } = useProject()

  useEffect(() => {
    if (projectId) selectProject(projectId)
  }, [projectId, selectProject])

  return <AppLayout />
}

function appWorkspaceRoutes() {
  return (
    <>
      <Route index element={<AppHome />} />
      <Route path="seo" element={<SeoOverview />} />
      <Route path="seo/keywords" element={<SeoKeywords />} />
      <Route path="seo/content" element={<SeoContent />} />
      <Route path="seo/rank" element={<SeoRank />} />
      <Route path="seo/reports" element={<SeoReports />} />
      <Route path="seo/audit" element={<Navigate to="/app/optimize/audit" replace />} />
      <Route path="seo/products" element={<Navigate to="/app/optimize/products" replace />} />
      <Route path="seo/monitor" element={<Navigate to="/app/optimize/monitor" replace />} />
      <Route path="optimize" element={<OptimizeOverview />} />
      <Route path="optimize/audit" element={<OptimizeAudit />} />
      <Route path="optimize/products" element={<OptimizeProducts />} />
      <Route path="optimize/monitor" element={<OptimizeMonitor />} />
      <Route path="optimize/reports" element={<OptimizeReports />} />
      <Route path="care" element={<CareOverview />} />
      <Route path="care/health" element={<CareHealth />} />
      <Route path="care/incidents" element={<CareIncidents />} />
      <Route path="care/incidents/:id" element={<CareIncident />} />
      <Route path="care/tickets" element={<CareTickets />} />
      <Route path="care/reports" element={<CareReports />} />
      <Route path="branding" element={<BrandingStudio />} />
      <Route path="web-design" element={<WebDesignStudio />} />
      <Route path="content" element={<ContentStudio />} />
      <Route path="content/*" element={<ContentStudio />} />
      <Route path="marketing" element={<MarketingStudio />} />
      <Route path="workflows" element={<WorkflowStudio />} />
      <Route path="brand" element={<BrandBrain />} />
      <Route path="library" element={<Library />} />
      <Route path="threads" element={<AppThreads />} />
      <Route path="t/:threadId" element={<AgentThreadPage />} />
      <Route path="approvals" element={<Approvals />} />
      <Route path="runs/:id" element={<RunTimeline />} />
      <Route path="wallet" element={<WalletPage />} />
      <Route path="settings" element={<SettingsPage />} />
      <Route path="profile" element={<ProfilePage />} />
      <Route path="*" element={<NotFound />} />
    </>
  )
}

function AppRoutes() {
  return (
    <Suspense fallback={<PageFallback />}>
      <Routes>
        <Route element={<LandingLayout />}>
          <Route path="/" element={<Landing />} />
        </Route>

        <Route path="/seo" element={<ToolPage slug="seo" />} />
        <Route path="/optimization" element={<ToolPage slug="optimization" />} />
        <Route path="/care" element={<ToolPage slug="care" />} />
        <Route path="/branding" element={<ToolPage slug="branding" />} />
        <Route path="/web-design" element={<ToolPage slug="web-design" />} />
        <Route path="/content" element={<ToolPage slug="content" />} />
        <Route path="/marketing" element={<ToolPage slug="marketing" />} />
        <Route path="/workflow" element={<ToolPage slug="workflow" />} />

        <Route element={<PublicLayout />}>
          <Route path="/pricing" element={<PricingPage />} />
          <Route path="/market" element={<Market />} />
          <Route path="/store" element={<Store />} />
          <Route path="/studio" element={<Studio />} />
          <Route path="/security" element={<Security />} />
          <Route path="/about" element={<About />} />
          <Route path="/blog" element={<Blog />} />
          <Route path="/contact" element={<Contact />} />
        </Route>

        <Route path="/signup" element={<Signup />} />
        <Route path="/login" element={<Login />} />
        <Route path="/onboarding" element={<RequireAuth><Onboarding /></RequireAuth>} />

        <Route path="/app" element={<RequireAuth><AppLayout /></RequireAuth>}>
          {appWorkspaceRoutes()}
        </Route>

        <Route path="/app/p/:projectId" element={<RequireAuth><ProjectScope /></RequireAuth>}>
          {appWorkspaceRoutes()}
        </Route>

        <Route path="*" element={<NotFound />} />
      </Routes>
    </Suspense>
  )
}

export default function App() {
  useNativeApp()

  return (
    <AuthProvider>
      <ProjectProvider>
        <DemoProvider>
          <AgentProvider>
            <BrowserRouter>
              <AppRoutes />
              <OfflineBanner />
              <JaristAgent />
              <ToastHost />
            </BrowserRouter>
          </AgentProvider>
        </DemoProvider>
      </ProjectProvider>
    </AuthProvider>
  )
}
