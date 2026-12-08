import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'
import { api, getToken } from '../lib/api'
import { useAuth } from './AuthContext'

export type ProjectType = 'فروشگاه' | 'خدمات' | 'محتوا' | 'برند' | 'مشتری'

export interface Project {
  id: string
  name: string
  type: ProjectType
  site?: string
  industry: string
  audience: string
  initials: string
  color: string
  brand?: Record<string, unknown>
  status: 'فعال' | 'در حال راه‌اندازی' | 'متوقف'
  sites: { id: string; name: string; url: string; status: string; health_score: number }[]
}

interface NewProjectInput {
  name: string
  type: ProjectType
  site?: string
  industry?: string
  audience?: string
}

interface ProjectContextValue {
  projects: Project[]
  activeProjectId: string | null
  activeProject: Project | null
  isAllProjects: boolean
  loading: boolean
  selectProject: (id: string | null) => void
  createProject: (input: NewProjectInput) => Promise<string>
  refreshProjects: () => Promise<void>
}

const STORAGE_KEY = 'jarist-active-project'

interface ApiProject {
  id: string
  name: string
  type: string
  industry: string | null
  audience: string | null
  brand?: Record<string, unknown> | null
  status: string
  sites: { id: string; name: string; url: string; status: string; health_score: number }[]
}

const typeToLabel: Record<string, ProjectType> = {
  shop: 'فروشگاه',
  business: 'خدمات',
  clinic: 'خدمات',
  content: 'محتوا',
  brand: 'برند',
  agency: 'مشتری',
  personal: 'خدمات',
  other: 'خدمات',
}

const labelToType: Record<ProjectType, string> = {
  فروشگاه: 'shop',
  خدمات: 'business',
  محتوا: 'content',
  برند: 'brand',
  مشتری: 'agency',
}

function initialsFor(name: string) {
  return name.trim().slice(0, 1) || 'پ'
}

function colorFor(id: string) {
  const colors = ['#C7F464', '#8AB4F8', '#E8C15A', '#F49AC1', '#9CE8C1']
  let hash = 0
  for (let i = 0; i < id.length; i += 1) hash = (hash * 31 + id.charCodeAt(i)) % 997
  return colors[hash % colors.length]
}

function mapProject(project: ApiProject): Project {
  return {
    id: project.id,
    name: project.name,
    type: typeToLabel[project.type] ?? 'خدمات',
    site: project.sites?.[0]?.url ?? undefined,
    industry: project.industry ?? 'نامشخص',
    audience: project.audience ?? 'مخاطب اصلی',
    initials: initialsFor(project.name),
    color: colorFor(project.id),
    brand: project.brand ?? undefined,
    status: project.status === 'archived' ? 'متوقف' : project.sites?.length ? 'فعال' : 'در حال راه‌اندازی',
    sites: project.sites ?? [],
  }
}

const ProjectContext = createContext<ProjectContextValue | null>(null)

function readStoredId(): string | null {
  try {
    const stored = localStorage.getItem(STORAGE_KEY)
    return stored === 'all' ? null : stored
  } catch {
    return null
  }
}

export function ProjectProvider({ children }: { children: React.ReactNode }) {
  const { user, loading: authLoading } = useAuth()
  const [projects, setProjects] = useState<Project[]>([])
  const [activeProjectId, setActiveProjectId] = useState<string | null>(readStoredId)
  const [loading, setLoading] = useState(true)

  const refreshProjects = useCallback(async () => {
    if (!getToken()) {
      setProjects([])
      setLoading(false)
      return
    }

    try {
      const list = await api.get<ApiProject[]>('/projects')
      const mapped = list.map(mapProject)
      setProjects(mapped)
      setActiveProjectId((current) => {
        if (current === null) return null
        if (current && mapped.some((project) => project.id === current)) return current
        return mapped[0]?.id ?? null
      })
    } catch {
      setProjects([])
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    if (authLoading) return

    if (!user) {
      setProjects([])
      setLoading(false)
      return
    }

    setLoading(true)
    void refreshProjects()
  }, [authLoading, user?.id, refreshProjects])

  useEffect(() => {
    try {
      localStorage.setItem(STORAGE_KEY, activeProjectId ?? 'all')
    } catch {
      // storage unavailable
    }
  }, [activeProjectId])

  const activeProject = projects.find((project) => project.id === activeProjectId) ?? null

  const selectProject = useCallback((id: string | null) => {
    setActiveProjectId(id)
  }, [])

  const createProject = useCallback(async (input: NewProjectInput) => {
    const created = await api.post<ApiProject>('/projects', {
      name: input.name.trim() || 'پروژهٔ تازه',
      type: labelToType[input.type] ?? 'business',
      industry: input.industry?.trim() || null,
      audience: input.audience?.trim() || null,
      site_url: input.site?.trim() ? normalizeUrl(input.site.trim()) : null,
      site_name: input.site?.trim() ? input.name.trim() : null,
    })

    const mapped = mapProject(created)
    setProjects((current) => [mapped, ...current])
    setActiveProjectId(mapped.id)
    return mapped.id
  }, [])

  const value = useMemo<ProjectContextValue>(() => ({
    projects,
    activeProjectId,
    activeProject,
    isAllProjects: activeProjectId === null,
    loading,
    selectProject,
    createProject,
    refreshProjects,
  }), [projects, activeProjectId, activeProject, loading, selectProject, createProject, refreshProjects])

  return <ProjectContext.Provider value={value}>{children}</ProjectContext.Provider>
}

function normalizeUrl(url: string) {
  return /^https?:\/\//i.test(url) ? url : `https://${url}`
}

export function useProject() {
  const context = useContext(ProjectContext)
  if (!context) throw new Error('useProject must be used inside ProjectProvider')
  return context
}
