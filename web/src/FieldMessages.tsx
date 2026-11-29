import type { FieldErrors } from './api.ts'

export function FieldMessages({ errors, name }: { errors: FieldErrors; name: string }) {
  const messages = errors[name]

  if (!messages || messages.length === 0) {
    return null
  }

  return (
    <>
      {messages.map((message) => (
        <span role="alert" className="block border-l-4 border-chart-3 pl-2 text-sm font-heading" key={message}>
          {message}
        </span>
      ))}
    </>
  )
}
