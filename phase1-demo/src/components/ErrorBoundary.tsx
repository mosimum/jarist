import { Component, type ErrorInfo, type ReactNode } from 'react'

interface State {
  hasError: boolean
}

export class ErrorBoundary extends Component<{ children: ReactNode }, State> {
  state: State = { hasError: false }

  static getDerivedStateFromError(): State {
    return { hasError: true }
  }

  componentDidCatch(error: Error, info: ErrorInfo) {
    console.error('Jarist app error:', error, info)
  }

  render() {
    if (!this.state.hasError) return this.props.children
    return (
      <div className="j-error-screen">
        <strong>خطای غیرمنتظره</strong>
        <p>صفحه را تازه کن یا دوباره وارد شو. داده‌هایت روی سرور محفوظ است.</p>
        <button type="button" className="btn btn-primary btn-md" onClick={() => window.location.reload()}>
          تازه‌سازی صفحه
        </button>
      </div>
    )
  }
}
