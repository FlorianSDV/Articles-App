import { useEffect, useState, type FormEvent } from 'react'
import { fieldErrors, formMessage, http, type FieldErrors } from './api.ts'
import { useAuth } from './auth-context.ts'
import { FieldMessages } from './FieldMessages.tsx'
import type { Article } from './types.ts'

export function Articles() {
  const { user } = useAuth()
  const [articles, setArticles] = useState<Article[]>([])
  const [loading, setLoading] = useState(true)
  const [loadError, setLoadError] = useState<string | null>(null)
  const [actionError, setActionError] = useState<string | null>(null)
  const [editingId, setEditingId] = useState<number | null>(null)

  useEffect(() => {
    let active = true

    http
      .get<Article[]>('/api/articles')
      .then((nextArticles) => {
        if (active) {
          setArticles(nextArticles)
        }
      })
      .catch((error: unknown) => {
        if (active) {
          setLoadError(formMessage(error) ?? 'Could not load articles.')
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

  async function create(title: string, body: string): Promise<void> {
    const article = await http.post<Article>('/api/articles', { title, body })
    setArticles((current) => [article, ...current])
    setActionError(null)
  }

  async function update(id: number, title: string, body: string): Promise<void> {
    const article = await http.put<Article>(`/api/articles/${id}`, { title, body })
    setArticles((current) => current.map((item) => (item.id === id ? article : item)))
    setEditingId(null)
    setActionError(null)
  }

  async function destroy(id: number): Promise<void> {
    if (!window.confirm('Delete this article?')) {
      return
    }

    setActionError(null)

    try {
      await http.delete(`/api/articles/${id}`)
      setArticles((current) => current.filter((item) => item.id !== id))

      if (editingId === id) {
        setEditingId(null)
      }
    } catch (error) {
      setActionError(formMessage(error) ?? 'Something went wrong.')
    }
  }

  return (
    <section>
      {user ? (
        <>
          <h2>New article</h2>
          <ArticleForm submitLabel="Create" onSubmit={create} />
        </>
      ) : (
        <p>Log in to write an article.</p>
      )}
      {loadError ? <p className="error">{loadError}</p> : null}
      {actionError ? <p className="error">{actionError}</p> : null}
      {loading ? <p>Loading…</p> : null}
      {!loading && !loadError && articles.length === 0 ? <p>No articles yet.</p> : null}
      {articles.map((article) => (
        <article key={article.id}>
          {editingId === article.id ? (
            <ArticleForm
              initialTitle={article.title}
              initialBody={article.body}
              submitLabel="Save"
              onSubmit={(title, body) => update(article.id, title, body)}
              onCancel={() => setEditingId(null)}
            />
          ) : (
            <>
              <h2>{article.title}</h2>
              <p>{article.body}</p>
              {user?.id === article.user_id ? (
                <div className="actions">
                  <button type="button" onClick={() => setEditingId(article.id)}>
                    Edit
                  </button>
                  <button type="button" onClick={() => void destroy(article.id)}>
                    Delete
                  </button>
                </div>
              ) : null}
            </>
          )}
        </article>
      ))}
    </section>
  )
}

type ArticleFormProps = {
  initialTitle?: string
  initialBody?: string
  submitLabel: string
  onSubmit: (title: string, body: string) => Promise<void>
  onCancel?: () => void
}

function ArticleForm({
  initialTitle = '',
  initialBody = '',
  submitLabel,
  onSubmit,
  onCancel,
}: ArticleFormProps) {
  const [title, setTitle] = useState(initialTitle)
  const [body, setBody] = useState(initialBody)
  const [errors, setErrors] = useState<FieldErrors>({})
  const [message, setMessage] = useState<string | null>(null)
  const [pending, setPending] = useState(false)

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    setPending(true)
    setErrors({})
    setMessage(null)

    try {
      await onSubmit(title, body)

      if (!onCancel) {
        setTitle('')
        setBody('')
      }
    } catch (error) {
      setErrors(fieldErrors(error))
      setMessage(formMessage(error))
    } finally {
      setPending(false)
    }
  }

  return (
    <form noValidate onSubmit={(event) => void handleSubmit(event)}>
      {message ? <p className="error">{message}</p> : null}
      <label>
        Title
        <input value={title} onChange={(event) => setTitle(event.target.value)} />
        <FieldMessages errors={errors} name="title" />
      </label>
      <label>
        Body
        <textarea value={body} onChange={(event) => setBody(event.target.value)} />
        <FieldMessages errors={errors} name="body" />
      </label>
      <div className="actions">
        <button type="submit" disabled={pending}>
          {submitLabel}
        </button>
        {onCancel ? (
          <button type="button" disabled={pending} onClick={onCancel}>
            Cancel
          </button>
        ) : null}
      </div>
    </form>
  )
}
