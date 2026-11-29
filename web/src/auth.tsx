import { useEffect, useState, type ReactNode } from 'react'
import { http, setUnauthorizedHandler } from './api.ts'
import { AuthContext, type LoginInput, type RegisterInput } from './auth-context.ts'
import type { User } from './types.ts'

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    setUnauthorizedHandler(() => {
      setUser(null)
    })

    return () => {
      setUnauthorizedHandler(null)
    }
  }, [])

  useEffect(() => {
    let active = true

    http
      .get<User>('/api/user')
      .then((nextUser) => {
        if (active) {
          setUser(nextUser)
        }
      })
      .catch(() => {
        if (active) {
          setUser(null)
        }
      })
      .finally(() => {
        if (active) {
          setLoading(false)
        }
      })

    return () => {
      active = false
    }
  }, [])

  async function register(input: RegisterInput): Promise<void> {
    const response = await http.post<{ user: User }>('/api/register', input)
    setUser(response.user)
  }

  async function login(input: LoginInput): Promise<void> {
    const response = await http.post<{ user: User }>('/api/login', input)
    setUser(response.user)
  }

  async function logout(): Promise<void> {
    await http.post('/api/logout')
    setUser(null)
  }

  return (
    <AuthContext.Provider value={{ user, loading, register, login, logout }}>
      {children}
    </AuthContext.Provider>
  )
}
