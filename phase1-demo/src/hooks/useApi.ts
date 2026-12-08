import { useCallback, useEffect, useState } from 'react'
import { ApiError, api } from '../lib/api'

interface QueryState<T> {
  data: T | null
  loading: boolean
  error: string | null
  requestId?: string
}

export function useApiQuery<T>(path: string | null, deps: unknown[] = []) {
  const [state, setState] = useState<QueryState<T>>({ data: null, loading: Boolean(path), error: null })

  useEffect(() => {
    let cancelled = false

    if (!path) {
      setState({ data: null, loading: false, error: null })
      return () => { cancelled = true }
    }

    setState((prev) => ({ ...prev, loading: true, error: null }))

    api.get<T>(path)
      .then((data) => {
        if (!cancelled) setState({ data, loading: false, error: null })
      })
      .catch((error: ApiError) => {
        if (!cancelled) {
          setState({ data: null, loading: false, error: error?.message ?? 'خطا در دریافت داده', requestId: error?.requestId })
        }
      })

    return () => { cancelled = true }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [path, ...deps])

  const refresh = useCallback(async () => {
    if (!path) return

    setState((prev) => ({ ...prev, loading: true, error: null }))

    try {
      const data = await api.get<T>(path)
      setState({ data, loading: false, error: null })
    } catch (error) {
      const apiError = error as ApiError
      setState({ data: null, loading: false, error: apiError?.message ?? 'خطا در دریافت داده', requestId: apiError?.requestId })
    }
  }, [path])

  return { ...state, refresh }
}

export function useApiMutation<TInput, TOutput>(
  fn: (input: TInput) => Promise<TOutput>,
) {
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const run = useCallback(async (input: TInput): Promise<TOutput | null> => {
    setLoading(true)
    setError(null)
    try {
      return await fn(input)
    } catch (err) {
      setError((err as ApiError).message ?? 'خطایی رخ داد.')
      return null
    } finally {
      setLoading(false)
    }
  }, [fn])

  return { run, loading, error, setError }
}
