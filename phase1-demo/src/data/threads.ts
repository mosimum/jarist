import type { WorkspaceKey } from './workspaces'

export interface AppThread {
  id: string
  workspace: WorkspaceKey
  projectId?: string | null
  title: string
  snippet: string
  time: string
  pinned?: boolean
}
