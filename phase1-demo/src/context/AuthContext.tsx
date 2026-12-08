import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'
import { ApiError, api, getToken, setToken } from '../lib/api'

export interface OrganizationSummary {
  id: string
  name: string
  slug: string
  role: string
  credit_balance: number
  plan_key: string | null
}

export interface AuthUser {
  id: string
  name: string | null
  phone: string
  email: string | null
  locale: string
  is_admin: boolean
  onboarded: boolean
  organizations: OrganizationSummary[]
}

interface OtpSendResult {
  sent: boolean
  expires_in: number
  debug_code?: string | null
}

interface OnboardingPayload {
  name?: string
  organization_name?: string
  project_name: string
  project_type?: string
  description?: string
  industry?: string
  audience?: string
  goals?: string[]
  site_url?: string
  site_name?: string
  platform?: string
}

interface AuthContextValue {
  user: AuthUser | null
  organization: OrganizationSummary | null
  loading: boolean
  sendOtp: (phone: string) => Promise<OtpSendResult>
  verifyOtp: (phone: string, code: string) => Promise<AuthUser>
  logout: () => Promise<void>
  refreshUser: () => Promise<void>
  updateProfile: (payload: Partial<Pick<AuthUser, 'name' | 'email' | 'locale'>>) => Promise<void>
  completeOnboarding: (payload: OnboardingPayload) => Promise<{ project_id: string }>
}

const AuthContext = createContext<AuthContextValue | null>(null)

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<AuthUser | null>(null)
  const [loading, setLoading] = useState(Boolean(getToken()))

  const loadUser = useCallback(async () => {
    try {
      const url = new URL(window.location.href)
      const impersonate = url.searchParams.get('impersonate')
      if (impersonate && impersonate.includes('|')) {
        setToken(impersonate)
        url.searchParams.delete('impersonate')
        window.history.replaceState({}, '', url.toString())
      }
    } catch {
      // ignore malformed urls
    }

    if (!getToken()) {
      setUser(null)
      setLoading(false)
      return
    }

    try {
      const data = await api.get<{ user: AuthUser }>('/auth/me')
      setUser(data.user)
    } catch {
      setToken(null)
      setUser(null)
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    void loadUser()
  }, [loadUser])

  useEffect(() => {
    const handler = () => setUser(null)
    window.addEventListener('jarist:unauthorized', handler)
    return () => window.removeEventListener('jarist:unauthorized', handler)
  }, [])

  const sendOtp = useCallback(async (phone: string) => {
    return api.post<OtpSendResult>('/auth/otp/send', { phone })
  }, [])

  const verifyOtp = useCallback(async (phone: string, code: string) => {
    const data = await api.post<{ user: AuthUser; token: string }>('/auth/otp/verify', { phone, code })
    setToken(data.token)
    setUser(data.user)
    return data.user
  }, [])

  const logout = useCallback(async () => {
    try {
      await api.post('/auth/logout')
    } catch {
      // ignore network errors on logout
    }
    setToken(null)
    setUser(null)
  }, [])

  const updateProfile = useCallback(async (payload: Partial<Pick<AuthUser, 'name' | 'email' | 'locale'>>) => {
    const data = await api.patch<{ user: AuthUser }>('/auth/profile', payload)
    setUser(data.user)
  }, [])

  const completeOnboarding = useCallback(async (payload: OnboardingPayload) => {
    const data = await api.post<{ user: AuthUser; project: { id: string } }>('/auth/onboarding', payload)
    setUser(data.user)
    return { project_id: data.project.id }
  }, [])

  const organization = user?.organizations?.[0] ?? null

  const value = useMemo<AuthContextValue>(() => ({
    user,
    organization,
    loading,
    sendOtp,
    verifyOtp,
    logout,
    refreshUser: loadUser,
    updateProfile,
    completeOnboarding,
  }), [user, organization, loading, sendOtp, verifyOtp, logout, loadUser, updateProfile, completeOnboarding])

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

export function useAuth() {
  const context = useContext(AuthContext)
  if (!context) throw new Error('useAuth must be used inside AuthProvider')
  return context
}

export function authErrorMessage(error: unknown): string {
  if (error instanceof ApiError) return error.message
  return 'ارتباط با سرور برقرار نشد. اتصال اینترنت را بررسی کنید.'
}
