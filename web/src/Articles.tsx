import { useEffect, useId, useState, type FormEvent } from 'react'
import { fieldErrors, formMessage, http, type FieldErrors } from './api.ts'
import { ArticleBody } from './ArticleBody.tsx'
import { ArticleEditor } from './ArticleEditor.tsx'
import { useAuth } from './auth-context.ts'
import { FieldMessages } from './FieldMessages.tsx'
import type { Article } from './types.ts'
import { Alert, AlertDescription } from '@/components/ui/alert.tsx'
import { Button } from '@/components/ui/button.tsx'
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from '@/components/ui/card.tsx'
import { Input } from '@/components/ui/input.tsx'
import { Label } from '@/components/ui/label.tsx'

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
    <section className="flex flex-col gap-6">
      {user ? (
        <Card className="overflow-hidden bg-secondary-background pt-0">
          <h2 className="border-b-2 border-border bg-main px-(--card-spacing) py-3 text-xl">New article</h2>
          <CardContent>
            <ArticleForm submitLabel="Create" onSubmit={create} />
          </CardContent>
        </Card>
      ) : (
        <p className="w-fit -rotate-2 self-start border-2 border-border bg-main px-4 py-3 font-heading shadow-shadow">
          Log in to write an article.
        </p>
      )}
      {loadError ? (
        <Alert variant="destructive">
          <AlertDescription>{loadError}</AlertDescription>
        </Alert>
      ) : null}
      {actionError ? (
        <Alert variant="destructive">
          <AlertDescription>{actionError}</AlertDescription>
        </Alert>
      ) : null}
      {loading ? (
        <p className="border-2 border-border bg-secondary-background px-4 py-3 font-heading shadow-shadow">
          Loading…
        </p>
      ) : null}
      {!loading && !loadError && articles.length === 0 ? (
        <Card className="bg-secondary-background">
          <CardContent>
            <p className="font-heading">No articles yet.</p>
          </CardContent>
        </Card>
      ) : null}
      {articles.map((article) => (
        <Card key={article.id} className="bg-secondary-background">
          {editingId === article.id ? (
            <CardContent>
              <ArticleForm
                initialTitle={article.title}
                initialBody={article.body}
                submitLabel="Save"
                onSubmit={(title, body) => update(article.id, title, body)}
                onCancel={() => setEditingId(null)}
              />
            </CardContent>
          ) : (
            <>
              <CardHeader>
                <CardTitle>
                  <h2 className="text-2xl">{article.title}</h2>
                </CardTitle>
              </CardHeader>
              <CardContent>
                <ArticleBody body={article.body} />
              </CardContent>
              {user?.id === article.user_id ? (
                <CardFooter className="gap-2">
                  <Button variant="neutral" type="button" onClick={() => setEditingId(article.id)}>
                    Edit
                  </Button>
                  <Button type="button" className="bg-chart-3!" onClick={() => void destroy(article.id)}>
                    Delete
                  </Button>
                </CardFooter>
              ) : null}
            </>
          )}
        </Card>
      ))}
    </section>
  )
}

function isEmptyArticleBody(body: string): boolean {
  const text = body.replace(/<[^>]*>/g, '').replace(/&nbsp;|&#160;/gi, ' ')

  return text.trim() === ''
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
  const titleId = useId()
  const bodyId = useId()
  const [title, setTitle] = useState(initialTitle)
  const [body, setBody] = useState(initialBody)
  const [errors, setErrors] = useState<FieldErrors>({})
  const [message, setMessage] = useState<string | null>(null)
  const [pending, setPending] = useState(false)

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    setErrors({})
    setMessage(null)

    if (isEmptyArticleBody(body)) {
      setErrors({ body: ['The body field is required.'] })
      return
    }

    setPending(true)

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
    <form className="grid gap-4" noValidate onSubmit={(event) => void handleSubmit(event)}>
      {message ? (
        <Alert variant="destructive">
          <AlertDescription>{message}</AlertDescription>
        </Alert>
      ) : null}
      <div className="grid gap-2">
        <Label htmlFor={titleId}>Title</Label>
        <Input id={titleId} value={title} onChange={(event) => setTitle(event.target.value)} />
        <FieldMessages errors={errors} name="title" />
      </div>
      <div className="grid gap-2">
        <Label htmlFor={bodyId}>Body</Label>
        <ArticleEditor id={bodyId} value={body} disabled={pending} onChange={setBody} />
        <FieldMessages errors={errors} name="body" />
      </div>
      <div className="flex items-center gap-2">
        <Button type="submit" disabled={pending}>
          {submitLabel}
        </Button>
        {onCancel ? (
          <Button type="button" variant="neutral" disabled={pending} onClick={onCancel}>
            Cancel
          </Button>
        ) : null}
      </div>
    </form>
  )
}
