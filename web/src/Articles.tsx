import { useEffect, useId, useRef, useState, type FormEvent } from 'react'
import { fieldErrors, formMessage, http, type FieldErrors } from './api.ts'
import { ArticleBody } from './ArticleBody.tsx'
import { ArticleEditor } from './ArticleEditor.tsx'
import { useAuth } from './auth-context.ts'
import { FieldMessages } from './FieldMessages.tsx'
import type { Article, Author } from './types.ts'
import { Alert, AlertDescription } from '@/components/ui/alert.tsx'
import { Button } from '@/components/ui/button.tsx'
import {
  Card,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
} from '@/components/ui/card.tsx'
import { Input } from '@/components/ui/input.tsx'
import { Label } from '@/components/ui/label.tsx'

const articleDateFormat = new Intl.DateTimeFormat('en-GB', {
  day: 'numeric',
  month: 'short',
  year: 'numeric',
  timeZone: 'UTC',
})

function formatArticleDate(createdAt: string): string {
  const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(createdAt)

  if (!match) {
    return createdAt
  }

  const year = Number(match[1])
  const month = Number(match[2])
  const day = Number(match[3])

  return articleDateFormat.format(new Date(Date.UTC(year, month - 1, day)))
}

function articleQuery(
  search: string,
  userIds: number[],
  from: string,
  to: string,
): Record<string, unknown> | undefined {
  const params: Record<string, unknown> = {}
  const term = search.trim()

  if (term !== '') {
    params.search = term
  }

  if (userIds.length > 0) {
    params.user_ids = userIds
  }

  if (from !== '') {
    params.from = from
  }

  if (to !== '') {
    params.to = to
  }

  if (Object.keys(params).length === 0) {
    return undefined
  }

  return params
}

export function Articles() {
  const { user } = useAuth()
  const searchId = useId()
  const fromId = useId()
  const toId = useId()
  const [articles, setArticles] = useState<Article[]>([])
  const [authors, setAuthors] = useState<Author[]>([])
  const [search, setSearch] = useState('')
  const [submittedSearch, setSubmittedSearch] = useState('')
  const [selectedUserIds, setSelectedUserIds] = useState<number[]>([])
  const [from, setFrom] = useState('')
  const [to, setTo] = useState('')
  const [loadError, setLoadError] = useState<string | null>(null)
  const [actionError, setActionError] = useState<string | null>(null)
  const [editingId, setEditingId] = useState<number | null>(null)
  const [reloadKey, setReloadKey] = useState(0)
  const [loadedKey, setLoadedKey] = useState<string | null>(null)
  const requestKey = JSON.stringify({
    search: submittedSearch.trim(),
    userIds: selectedUserIds,
    from,
    to,
    reloadKey,
  })
  const pending = loadedKey !== requestKey
  const filtersActive =
    submittedSearch.trim() !== '' || selectedUserIds.length > 0 || from !== '' || to !== ''

  useEffect(() => {
    let active = true

    Promise.all([
      http.get<Article[]>('/api/articles', articleQuery(submittedSearch, selectedUserIds, from, to)),
      http.get<Author[]>('/api/authors'),
    ])
      .then(([nextArticles, nextAuthors]) => {
        if (!active) {
          return
        }

        setArticles(nextArticles)
        setAuthors(nextAuthors)
        setSelectedUserIds((current) => {
          const next = current.filter((id) => nextAuthors.some((author) => author.id === id))

          return next.length === current.length ? current : next
        })
        setLoadedKey(requestKey)
        setLoadError(null)
      })
      .catch((error: unknown) => {
        if (active) {
          const validation = Object.values(fieldErrors(error)).flat()
          setLoadError(validation[0] ?? formMessage(error) ?? 'Could not load articles.')
        }
      })

    return () => {
      active = false
    }
  }, [from, requestKey, selectedUserIds, submittedSearch, to])

  function reload(): void {
    setReloadKey((key) => key + 1)
  }

  async function create(draft: ArticleDraft): Promise<void> {
    await http.post<Article>('/api/articles', articleFormData(draft))
    setActionError(null)
    reload()
  }

  async function update(id: number, draft: ArticleDraft): Promise<void> {
    await http.post<Article>(`/api/articles/${id}`, articleFormData(draft, 'PUT'))
    setEditingId(null)
    setActionError(null)
    reload()
  }

  async function destroy(id: number): Promise<void> {
    if (!window.confirm('Delete this article?')) {
      return
    }

    setActionError(null)

    try {
      await http.delete(`/api/articles/${id}`)

      if (editingId === id) {
        setEditingId(null)
      }

      reload()
    } catch (error) {
      setActionError(formMessage(error) ?? 'Something went wrong.')
    }
  }

  function submitSearch(event: FormEvent<HTMLFormElement>): void {
    event.preventDefault()
    setSubmittedSearch(search)
  }

  function toggleAuthor(id: number): void {
    setSelectedUserIds((current) =>
      current.includes(id) ? current.filter((userId) => userId !== id) : [...current, id],
    )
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
      <div className="flex flex-col gap-3">
        <form className="grid gap-2" onSubmit={submitSearch}>
          <Label htmlFor={searchId}>Search</Label>
          <div className="flex gap-2">
            <Input
              id={searchId}
              value={search}
              placeholder="Search articles"
              className="min-w-0 flex-1"
              onChange={(event) => setSearch(event.target.value)}
            />
            <Button type="submit">Search</Button>
          </div>
        </form>
        {authors.length > 0 ? (
          <fieldset className="flex flex-col gap-2 border-0 p-0">
            <legend className="font-heading">People</legend>
            <div className="flex flex-wrap gap-2">
              {authors.map((author) => {
                const selected = selectedUserIds.includes(author.id)

                return (
                  <Button
                    key={author.id}
                    type="button"
                    variant={selected ? 'default' : 'neutral'}
                    aria-pressed={selected}
                    onClick={() => toggleAuthor(author.id)}
                  >
                    {author.name}
                  </Button>
                )
              })}
            </div>
          </fieldset>
        ) : null}
        <fieldset className="flex flex-col gap-2 border-0 p-0">
          <legend className="font-heading">Date</legend>
          <div className="flex flex-wrap gap-4">
            <div className="grid gap-2">
              <Label htmlFor={fromId}>From</Label>
              <Input
                id={fromId}
                type="date"
                value={from}
                className="w-44"
                onChange={(event) => setFrom(event.target.value)}
              />
            </div>
            <div className="grid gap-2">
              <Label htmlFor={toId}>To</Label>
              <Input
                id={toId}
                type="date"
                value={to}
                className="w-44"
                onChange={(event) => setTo(event.target.value)}
              />
            </div>
          </div>
        </fieldset>
      </div>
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
      {pending && articles.length === 0 && !loadError ? (
        <p className="border-2 border-border bg-secondary-background px-4 py-3 font-heading shadow-shadow">
          Loading…
        </p>
      ) : null}
      {!pending && !loadError && articles.length === 0 ? (
        <Card className="bg-secondary-background">
          <CardContent>
            <p className="font-heading">{filtersActive ? 'No articles match.' : 'No articles yet.'}</p>
          </CardContent>
        </Card>
      ) : null}
      {articles.map((article) => (
        <Card key={article.id} className="bg-secondary-background">
          {editingId === article.id ? (
            <CardContent>
              <ArticleForm
                initialTitle={article.title}
                initialContent={article.content}
                submitLabel="Save"
                initialImageUrl={article.image_url}
                onSubmit={(draft) => update(article.id, draft)}
                onCancel={() => setEditingId(null)}
              />
            </CardContent>
          ) : (
            <>
              <CardHeader>
                <CardTitle>
                  <h2 className="text-2xl">{article.title}</h2>
                </CardTitle>
                <CardDescription className="font-heading">
                  {article.user.name}
                  <span aria-hidden="true"> · </span>
                  <time dateTime={article.created_at.slice(0, 10)}>{formatArticleDate(article.created_at)}</time>
                </CardDescription>
              </CardHeader>
              <CardContent>
                {article.image_url ? (
                  <img
                    src={article.image_url}
                    alt=""
                    className="mb-4 max-h-80 w-full rounded-base border-2 border-border object-cover"
                  />
                ) : null}
                <ArticleBody body={article.content} />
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

type ArticleDraft = {
  title: string
  content: string
  image: File | null
  removeImage: boolean
}

function articleFormData(draft: ArticleDraft, method?: 'PUT'): FormData {
  const data = new FormData()

  if (method) {
    data.append('_method', method)
  }

  data.append('title', draft.title)
  data.append('content', draft.content)

  if (draft.image) {
    data.append('image', draft.image)
  }

  if (draft.removeImage) {
    data.append('remove_image', '1')
  }

  return data
}

type ArticleFormProps = {
  initialTitle?: string
  initialContent?: string
  initialImageUrl?: string | null
  submitLabel: string
  onSubmit: (draft: ArticleDraft) => Promise<void>
  onCancel?: () => void
}

function ArticleForm({
  initialTitle = '',
  initialContent = '',
  initialImageUrl = null,
  submitLabel,
  onSubmit,
  onCancel,
}: ArticleFormProps) {
  const titleId = useId()
  const contentId = useId()
  const imageId = useId()
  const fileRef = useRef<HTMLInputElement>(null)
  const [title, setTitle] = useState(initialTitle)
  const [content, setContent] = useState(initialContent)
  const [image, setImage] = useState<File | null>(null)
  const [removeImage, setRemoveImage] = useState(false)
  const [errors, setErrors] = useState<FieldErrors>({})
  const [message, setMessage] = useState<string | null>(null)
  const [pending, setPending] = useState(false)

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    setErrors({})
    setMessage(null)

    const nextErrors: FieldErrors = {}

    if (title.trim() === '') {
      nextErrors.title = ['The title field is required.']
    }

    if (isEmptyArticleBody(content)) {
      nextErrors.content = ['The content field is required.']
    }

    if (Object.keys(nextErrors).length > 0) {
      setErrors(nextErrors)
      return
    }

    setPending(true)

    try {
      await onSubmit({ title, content, image, removeImage: removeImage && image === null })

      if (!onCancel) {
        setTitle('')
        setContent('')
        setImage(null)
        setRemoveImage(false)

        if (fileRef.current) {
          fileRef.current.value = ''
        }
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
        <Label htmlFor={contentId}>Content</Label>
        <ArticleEditor id={contentId} value={content} disabled={pending} onChange={setContent} />
        <FieldMessages errors={errors} name="content" />
      </div>
      <div className="grid gap-2">
        <Label htmlFor={imageId}>Image</Label>
        {initialImageUrl && !image && !removeImage ? (
          <img
            src={initialImageUrl}
            alt=""
            className="max-h-48 w-full rounded-base border-2 border-border object-cover"
          />
        ) : null}
        <Input
          ref={fileRef}
          id={imageId}
          type="file"
          accept="image/jpeg,image/png,image/gif,image/webp"
          disabled={pending}
          onChange={(event) => {
            const file = event.target.files?.[0] ?? null
            setImage(file)

            if (file) {
              setRemoveImage(false)
            }
          }}
        />
        <FieldMessages errors={errors} name="image" />
        {initialImageUrl ? (
          <label className="flex items-center gap-2 text-sm font-heading">
            <input
              type="checkbox"
              checked={removeImage}
              disabled={pending || image !== null}
              onChange={(event) => setRemoveImage(event.target.checked)}
            />
            Remove image
          </label>
        ) : null}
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
