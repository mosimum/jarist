export interface BrandQuestionOption {
  [key: string]: string
}

export interface BrandQuestion {
  key: string
  chapter: string
  title: string
  why?: string
  help?: string
  type: 'single' | 'multi' | 'text' | 'long_text' | 'url' | 'text_with_status' | 'color' | 'vocabulary' | 'contact'
  tier?: string
  options?: BrandQuestionOption
  status_options?: BrandQuestionOption
  examples?: string[]
  placeholder?: string
  allow_custom?: boolean
  max?: number
  exclusive?: string[]
  is_ai?: boolean
}

export interface BrandChapter {
  key: string
  title: string
  subtitle?: string
  order: number
  total: number
  applicable: number
  answered: number
  progress: number
}

export interface BrandDiscovery {
  id: string
  mode: string
  status: string
  stage?: string
  progress: number
  answers_count: number
  applicable_total: number
  current_question: string | null
  last_activity_at?: string
  meta?: Record<string, unknown>
}

export interface BrandState {
  discovery: BrandDiscovery
  question: BrandQuestion | null
  chapters: BrandChapter[]
  answers: Record<string, { value: unknown; skipped?: boolean; source?: string; confidence?: number }>
  questions?: BrandQuestion[]
  ai_questions?: BrandQuestion[]
}

export interface BrandProposal {
  id: string
  element: string
  label: string
  options: Array<{ key: string; label: string; value: unknown }>
  recommended_key: string | null
  reason: string | null
  status: string
  selected_value: unknown
}

export interface BrandKit {
  id: string
  name: string
  status: string
  version: number
  tagline: string | null
  positioning: string | null
  voice: string | null
  palette: Record<string, string> | null
  typography: Record<string, unknown> | null
  audience: Record<string, unknown> | null
  values: string[] | null
  guidelines: Record<string, unknown> | null
  logo_variants: Record<string, unknown> | null
  selected_logo_url?: string | null
  selected_logo_asset_id?: string | null
  profile: Record<string, unknown> | null
  completeness: number
  sources: Record<string, string> | null
  approved_at: string | null
  created_at?: string
  updated_at?: string
}

export interface BrandAudit {
  id: string
  score: number
  issues: Array<{ field: string; label: string; message: string }>
  checked_at: string
}

export interface BrandVersion {
  id: string
  version: number
  reason: string | null
  created_at: string
}

export interface BrandAsset {
  id: string
  type: string
  title: string
  url: string | null
  analysis: Record<string, unknown> | null
  created_at: string
}

export interface BrandingPayload {
  project: {
    id: string
    name: string
    industry: string | null
    audience: string | null
    brand: Record<string, unknown> | null
  }
  discovery: BrandState | null
  proposals: BrandProposal[]
  kit: BrandKit | null
  versions: BrandVersion[]
  assets: BrandAsset[]
}

export interface HintPayload {
  explain: string
  suggestions: Array<{ label: string; value: string; reason?: string }>
  examples: string[]
  source: string
}

export interface AnalysisPayload {
  analysis: {
    summary: string
    gaps: Array<{ key: string; title: string }>
    contradictions: string[]
    analyzed_at: string
  }
  ai_questions: BrandQuestion[]
  state: BrandState
}

export interface BookSection {
  title: string
  content: string
}
