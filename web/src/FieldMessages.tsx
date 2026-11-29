import type { FieldErrors } from './api.ts'

export function FieldMessages({ errors, name }: { errors: FieldErrors; name: string }) {
  const messages = errors[name]

  if (!messages || messages.length === 0) {
    return null
  }

  return (
    <>
      {messages.map((message) => (
        <span className="error" key={message}>
          {message}
        </span>
      ))}
    </>
  )
}
