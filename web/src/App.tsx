import { useState } from 'react'
import { formMessage } from './api.ts'
import { Articles, CreateArticle } from './Articles.tsx'
import { LoginForm, RegisterForm } from './AuthForms.tsx'
import { useAuth } from './auth-context.ts'
import { Alert, AlertDescription } from '@/components/ui/alert.tsx'
import { Button } from '@/components/ui/button.tsx'

type Screen = 'articles' | 'login' | 'register' | 'create'

const pageFrame = 'mx-auto w-full max-w-6xl px-4'

function App() {
  const { user, loading, logout } = useAuth()
  const [screen, setScreen] = useState<Screen>('articles')
  const [logoutError, setLogoutError] = useState<string | null>(null)
  const showAuth = !loading && !user && screen !== 'articles'

  async function onLogout() {
    setLogoutError(null)

    try {
      await logout()
      setScreen('articles')
    } catch (error) {
      setLogoutError(formMessage(error) ?? 'Something went wrong.')
    }
  }

  return (
    <div className="min-h-svh bg-background text-foreground">
      <div className="h-2 bg-main" />
      <header className="border-b-4 border-border bg-secondary-background">
        <div className={`${pageFrame} flex flex-wrap items-center justify-between gap-4 py-4`}>
          <h1>
            <button
              type="button"
              className="border-2 border-border bg-main px-3 py-1 font-display text-2xl leading-none font-normal text-main-foreground shadow-shadow transition-all hover:translate-x-boxShadowX hover:translate-y-boxShadowY hover:shadow-none focus-visible:ring-2 focus-visible:ring-black focus-visible:ring-offset-2 focus-visible:outline-hidden"
              onClick={() => setScreen('articles')}
            >
              Articles
            </button>
          </h1>
          <nav className="flex flex-wrap items-center justify-end gap-2">
            {loading ? <span className="text-sm font-heading">Loading…</span> : null}
            {!loading && user ? (
              <>
                <Button type="button" onClick={() => setScreen('create')}>
                  New article
                </Button>
                <span className="inline-flex h-10 items-center border-2 border-border bg-background px-4 text-sm font-heading shadow-shadow">
                  {user.name}
                </span>
                <Button variant="neutral" type="button" onClick={() => void onLogout()}>
                  Log out
                </Button>
              </>
            ) : null}
            {!loading && !user ? (
              <>
                <Button variant="neutral" type="button" onClick={() => setScreen('login')}>
                  Log in
                </Button>
                <Button type="button" onClick={() => setScreen('register')}>
                  Register
                </Button>
              </>
            ) : null}
          </nav>
        </div>
      </header>
      <main className={`${pageFrame} py-8`}>
        {logoutError ? (
          <Alert variant="destructive" className="mb-6">
            <AlertDescription>{logoutError}</AlertDescription>
          </Alert>
        ) : null}
        {loading ? (
          <p className="border-2 border-border bg-secondary-background px-4 py-3 font-heading shadow-shadow">
            Loading…
          </p>
        ) : null}
        {showAuth && screen === 'login' ? <LoginForm onSuccess={() => setScreen('articles')} /> : null}
        {showAuth && screen === 'register' ? (
          <RegisterForm onSuccess={() => setScreen('articles')} />
        ) : null}
        {!loading && user && screen === 'create' ? (
          <CreateArticle onDone={() => setScreen('articles')} />
        ) : null}
        {!loading && !showAuth && screen !== 'create' ? <Articles /> : null}
      </main>
    </div>
  )
}

export default App
