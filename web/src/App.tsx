import { useState } from 'react'
import { formMessage } from './api.ts'
import { Articles } from './Articles.tsx'
import { LoginForm, RegisterForm } from './AuthForms.tsx'
import { useAuth } from './auth-context.ts'

type Screen = 'articles' | 'login' | 'register'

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
    <div className="app">
      <header>
        <h1>
          <button type="button" onClick={() => setScreen('articles')}>
            Articles
          </button>
        </h1>
        <nav>
          {loading ? <span>Loading…</span> : null}
          {!loading && user ? (
            <>
              <span>{user.name}</span>
              <button type="button" onClick={() => void onLogout()}>
                Log out
              </button>
            </>
          ) : null}
          {!loading && !user ? (
            <>
              <button type="button" onClick={() => setScreen('login')}>
                Log in
              </button>
              <button type="button" onClick={() => setScreen('register')}>
                Register
              </button>
            </>
          ) : null}
        </nav>
      </header>
      <main>
        {logoutError ? <p className="error">{logoutError}</p> : null}
        {loading ? <p>Loading…</p> : null}
        {showAuth && screen === 'login' ? <LoginForm onSuccess={() => setScreen('articles')} /> : null}
        {showAuth && screen === 'register' ? (
          <RegisterForm onSuccess={() => setScreen('articles')} />
        ) : null}
        {!loading && !showAuth ? <Articles /> : null}
      </main>
    </div>
  )
}

export default App
