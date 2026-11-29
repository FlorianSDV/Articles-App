import { useEffect, useId, useState, type FormEvent } from 'react'
import { fieldErrors, formMessage, http } from './api.ts'
import { ArticleBoard, type BoardLayout } from './ArticleBoard.tsx'
import { ArticleForm, type ArticleDraft } from './ArticleForm.tsx'
import { useAuth } from './auth-context.ts'
import type { Article, Author } from './types.ts'
import { Alert, AlertDescription } from '@/components/ui/alert.tsx'
import { Button } from '@/components/ui/button.tsx'
import { Card, CardContent } from '@/components/ui/card.tsx'
import { Input } from '@/components/ui/input.tsx'
import { Label } from '@/components/ui/label.tsx'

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
  const peopleId = useId()
  const fromId = useId()
  const toId = useId()
  const layoutId = useId()
  const [articles, setArticles] = useState<Article[]>([])
  const [authors, setAuthors] = useState<Author[]>([])
  const [search, setSearch] = useState('')
  const [submittedSearch, setSubmittedSearch] = useState('')
  const [selectedUserIds, setSelectedUserIds] = useState<number[]>([])
  const [from, setFrom] = useState('')
  const [to, setTo] = useState('')
  const [loadError, setLoadError] = useState<string | null>(null)
  const [actionError, setActionError] = useState<string | null>(null)
  const [layout, setLayout] = useState<BoardLayout>('grid')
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

  async function update(id: number, draft: ArticleDraft): Promise<void> {
    await http.post<Article>(`/api/articles/${id}`, articleFormData(draft, 'PUT'))
    setActionError(null)
    reload()
  }

  async function destroy(id: number): Promise<boolean> {
    if (!window.confirm('Delete this article?')) {
      return false
    }

    setActionError(null)

    try {
      await http.delete(`/api/articles/${id}`)
      reload()
      return true
    } catch (error) {
      setActionError(formMessage(error) ?? 'Something went wrong.')
      return false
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
    <section className="flex flex-col gap-6" data-layout={layout}>
      {!user ? (
        <p className="w-fit -rotate-2 self-start border-2 border-border bg-main px-4 py-3 font-heading shadow-shadow">
          Log in to write an article.
        </p>
      ) : null}
      <div className="flex flex-wrap items-end gap-x-4 gap-y-4">
        <form className="grid w-64 shrink-0 gap-2" onSubmit={submitSearch}>
          <Label htmlFor={searchId}>Search</Label>
          <div className="flex gap-2">
            <Input
              id={searchId}
              value={search}
              placeholder="Search articles"
              className="min-w-0 flex-1 shadow-shadow"
              onChange={(event) => setSearch(event.target.value)}
            />
            <Button type="submit">Search</Button>
          </div>
        </form>
        {authors.length > 0 ? (
          <div className="grid shrink-0 gap-2">
            <span id={peopleId} className="text-sm font-heading leading-none">
              People
            </span>
            <div role="group" aria-labelledby={peopleId} className="flex flex-wrap gap-2">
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
          </div>
        ) : null}
        <div role="group" aria-label="Date" className="flex shrink-0 flex-wrap items-end gap-4">
          <div className="grid gap-2">
            <Label htmlFor={fromId}>From</Label>
            <Input
              id={fromId}
              type="date"
              value={from}
              className="w-40 shadow-shadow"
              onChange={(event) => setFrom(event.target.value)}
            />
          </div>
          <div className="grid gap-2">
            <Label htmlFor={toId}>To</Label>
            <Input
              id={toId}
              type="date"
              value={to}
              className="w-40 shadow-shadow"
              onChange={(event) => setTo(event.target.value)}
            />
          </div>
        </div>
        <div className="grid shrink-0 gap-2 xl:ml-auto">
          <span id={layoutId} className="text-sm font-heading leading-none">
            Layout
          </span>
          <div role="group" aria-labelledby={layoutId} className="flex gap-2">
            <Button
              type="button"
              variant={layout === 'grid' ? 'default' : 'neutral'}
              aria-pressed={layout === 'grid'}
              onClick={() => setLayout('grid')}
            >
              Grid
            </Button>
            <Button
              type="button"
              variant={layout === 'scatter' ? 'default' : 'neutral'}
              aria-pressed={layout === 'scatter'}
              onClick={() => setLayout('scatter')}
            >
              Scatter
            </Button>
          </div>
        </div>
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
      {articles.length > 0 ? (
        <ArticleBoard
          articles={articles}
          layout={layout}
          userId={user?.id}
          actionError={actionError}
          onUpdate={update}
          onDelete={destroy}
        />
      ) : null}
    </section>
  )
}

export function CreateArticle({ onDone }: { onDone: () => void }) {
  async function create(draft: ArticleDraft): Promise<void> {
    await http.post<Article>('/api/articles', articleFormData(draft))
  }

  return (
    <section className="max-w-3xl">
      <Card className="overflow-hidden bg-secondary-background pt-0">
        <h2 className="border-b-2 border-border bg-main px-(--card-spacing) py-3 text-xl">New article</h2>
        <CardContent>
          <ArticleForm
            submitLabel="Create"
            onSubmit={async (draft) => {
              await create(draft)
              onDone()
            }}
            onCancel={onDone}
          />
        </CardContent>
      </Card>
    </section>
  )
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
