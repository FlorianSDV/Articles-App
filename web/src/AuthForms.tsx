import { useId, useState, type FormEvent } from 'react'
import { fieldErrors, formMessage, type FieldErrors } from './api.ts'
import { useAuth } from './auth-context.ts'
import { FieldMessages } from './FieldMessages.tsx'
import { Alert, AlertDescription } from '@/components/ui/alert.tsx'
import { Button } from '@/components/ui/button.tsx'
import { Card, CardContent, CardFooter } from '@/components/ui/card.tsx'
import { Input } from '@/components/ui/input.tsx'
import { Label } from '@/components/ui/label.tsx'

type FormProps = {
  onSuccess: () => void
}

export function LoginForm({ onSuccess }: FormProps) {
  const emailId = useId()
  const passwordId = useId()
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
    <Card className="mx-auto w-full max-w-md overflow-hidden bg-secondary-background pt-0">
      <form className="flex flex-col gap-(--card-spacing)" noValidate onSubmit={(event) => void onSubmit(event)}>
        <h2 className="border-b-2 border-border bg-main px-(--card-spacing) py-3 text-xl">Log in</h2>
        <CardContent className="grid gap-4">
          {message ? (
            <Alert variant="destructive">
              <AlertDescription>{message}</AlertDescription>
            </Alert>
          ) : null}
          <div className="grid gap-2">
            <Label htmlFor={emailId}>Email</Label>
            <Input
              id={emailId}
              type="email"
              name="email"
              value={email}
              autoComplete="email"
              onChange={(event) => setEmail(event.target.value)}
            />
            <FieldMessages errors={errors} name="email" />
          </div>
          <div className="grid gap-2">
            <Label htmlFor={passwordId}>Password</Label>
            <Input
              id={passwordId}
              type="password"
              name="password"
              value={password}
              autoComplete="current-password"
              onChange={(event) => setPassword(event.target.value)}
            />
            <FieldMessages errors={errors} name="password" />
          </div>
        </CardContent>
        <CardFooter>
          <Button type="submit" className="w-full" disabled={pending}>
            Log in
          </Button>
        </CardFooter>
      </form>
    </Card>
  )
}

export function RegisterForm({ onSuccess }: FormProps) {
  const nameId = useId()
  const emailId = useId()
  const passwordId = useId()
  const passwordConfirmationId = useId()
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
    <Card className="mx-auto w-full max-w-md overflow-hidden bg-secondary-background pt-0">
      <form className="flex flex-col gap-(--card-spacing)" noValidate onSubmit={(event) => void onSubmit(event)}>
        <h2 className="border-b-2 border-border bg-main px-(--card-spacing) py-3 text-xl">Register</h2>
        <CardContent className="grid gap-4">
          {message ? (
            <Alert variant="destructive">
              <AlertDescription>{message}</AlertDescription>
            </Alert>
          ) : null}
          <div className="grid gap-2">
            <Label htmlFor={nameId}>Name</Label>
            <Input
              id={nameId}
              name="name"
              value={name}
              autoComplete="name"
              onChange={(event) => setName(event.target.value)}
            />
            <FieldMessages errors={errors} name="name" />
          </div>
          <div className="grid gap-2">
            <Label htmlFor={emailId}>Email</Label>
            <Input
              id={emailId}
              type="email"
              name="email"
              value={email}
              autoComplete="email"
              onChange={(event) => setEmail(event.target.value)}
            />
            <FieldMessages errors={errors} name="email" />
          </div>
          <div className="grid gap-2">
            <Label htmlFor={passwordId}>Password</Label>
            <Input
              id={passwordId}
              type="password"
              name="password"
              value={password}
              autoComplete="new-password"
              onChange={(event) => setPassword(event.target.value)}
            />
            <FieldMessages errors={errors} name="password" />
          </div>
          <div className="grid gap-2">
            <Label htmlFor={passwordConfirmationId}>Confirm password</Label>
            <Input
              id={passwordConfirmationId}
              type="password"
              name="password_confirmation"
              value={passwordConfirmation}
              autoComplete="new-password"
              onChange={(event) => setPasswordConfirmation(event.target.value)}
            />
          </div>
        </CardContent>
        <CardFooter>
          <Button type="submit" className="w-full" disabled={pending}>
            Register
          </Button>
        </CardFooter>
      </form>
    </Card>
  )
}
