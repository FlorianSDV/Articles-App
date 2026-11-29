import { useState, type FormEvent } from 'react'
import { fieldErrors, formMessage, type FieldErrors } from './api.ts'
import { useAuth } from './auth-context.ts'
import { FieldMessages } from './FieldMessages.tsx'

type FormProps = {
  onSuccess: () => void
}

export function LoginForm({ onSuccess }: FormProps) {
  const { login } = useAuth()
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [errors, setErrors] = useState<FieldErrors>({})
  const [message, setMessage] = useState<string | null>(null)
  const [pending, setPending] = useState(false)

  async function onSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    setPending(true)
    setErrors({})
    setMessage(null)

    try {
      await login({ email, password })
      onSuccess()
    } catch (error) {
      setErrors(fieldErrors(error))
      setMessage(formMessage(error))
    } finally {
      setPending(false)
    }
  }

  return (
    <form noValidate onSubmit={(event) => void onSubmit(event)}>
      <h2>Log in</h2>
      {message ? <p className="error">{message}</p> : null}
      <label>
        Email
        <input
          type="email"
          name="email"
          value={email}
          autoComplete="email"
          onChange={(event) => setEmail(event.target.value)}
        />
        <FieldMessages errors={errors} name="email" />
      </label>
      <label>
        Password
        <input
          type="password"
          name="password"
          value={password}
          autoComplete="current-password"
          onChange={(event) => setPassword(event.target.value)}
        />
        <FieldMessages errors={errors} name="password" />
      </label>
      <button type="submit" disabled={pending}>
        Log in
      </button>
    </form>
  )
}

export function RegisterForm({ onSuccess }: FormProps) {
  const { register } = useAuth()
  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [passwordConfirmation, setPasswordConfirmation] = useState('')
  const [errors, setErrors] = useState<FieldErrors>({})
  const [message, setMessage] = useState<string | null>(null)
  const [pending, setPending] = useState(false)

  async function onSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    setPending(true)
    setErrors({})
    setMessage(null)

    try {
      await register({
        name,
        email,
        password,
        password_confirmation: passwordConfirmation,
      })
      onSuccess()
    } catch (error) {
      setErrors(fieldErrors(error))
      setMessage(formMessage(error))
    } finally {
      setPending(false)
    }
  }

  return (
    <form noValidate onSubmit={(event) => void onSubmit(event)}>
      <h2>Register</h2>
      {message ? <p className="error">{message}</p> : null}
      <label>
        Name
        <input
          name="name"
          value={name}
          autoComplete="name"
          onChange={(event) => setName(event.target.value)}
        />
        <FieldMessages errors={errors} name="name" />
      </label>
      <label>
        Email
        <input
          type="email"
          name="email"
          value={email}
          autoComplete="email"
          onChange={(event) => setEmail(event.target.value)}
        />
        <FieldMessages errors={errors} name="email" />
      </label>
      <label>
        Password
        <input
          type="password"
          name="password"
          value={password}
          autoComplete="new-password"
          onChange={(event) => setPassword(event.target.value)}
        />
        <FieldMessages errors={errors} name="password" />
      </label>
      <label>
        Confirm password
        <input
          type="password"
          name="password_confirmation"
          value={passwordConfirmation}
          autoComplete="new-password"
          onChange={(event) => setPasswordConfirmation(event.target.value)}
        />
      </label>
      <button type="submit" disabled={pending}>
        Register
      </button>
    </form>
  )
}
