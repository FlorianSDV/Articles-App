import {
  useEffect,
  useId,
  useLayoutEffect,
  useRef,
  useState,
  type KeyboardEvent,
  type MouseEvent,
  type PointerEvent as ReactPointerEvent,
} from 'react'
import { ArticleBody } from './ArticleBody.tsx'
import { ArticleForm, type ArticleDraft } from './ArticleForm.tsx'
import type { Article } from './types.ts'
import { Alert, AlertDescription } from '@/components/ui/alert.tsx'
import { Button } from '@/components/ui/button.tsx'

export type BoardLayout = 'scatter' | 'grid'

const NOTE_WIDTH = 220
const NOTE_HEIGHT = 248
const DRAG_THRESHOLD_PX = 4
const SCATTER_PAD = 28
const POSITION_STORAGE_KEY = 'articles-board-positions'

const noteColors = [
  'bg-[#F7E38A]',
  'bg-[#F7B7C8]',
  'bg-[#B7E8C8]',
  'bg-[#B7D4F7]',
  'bg-[#F7C9A8]',
] as const

const articleDateFormat = new Intl.DateTimeFormat('en-GB', {
  day: 'numeric',
  month: 'short',
  year: 'numeric',
  timeZone: 'UTC',
})

type NotePoint = {
  x: number
  y: number
}

type ArticleBoardProps = {
  articles: Article[]
  layout: BoardLayout
  userId?: number
  actionError: string | null
  onUpdate: (id: number, draft: ArticleDraft) => Promise<void>
  onDelete: (id: number) => Promise<boolean>
}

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

function plainText(html: string): string {
  const stripped = html.replace(/<[^>]*>/g, ' ')
  const decoded = new DOMParser().parseFromString(stripped, 'text/html').documentElement.textContent ?? ''

  return decoded.replace(/\s+/g, ' ').trim()
}

function previewText(text: string, limit = 140): string {
  if (text.length <= limit) {
    return text
  }

  const sliced = text.slice(0, limit)
  const space = sliced.lastIndexOf(' ')
  const cut = space > 40 ? sliced.slice(0, space) : sliced

  return `${cut.trimEnd()}…`
}

function noteColor(id: number): string {
  return noteColors[Math.abs(id) % noteColors.length]
}

function noteSeed(id: number): number {
  let n = Math.imul(id ^ 0x9e3779b9, 0x85ebca6b)
  n = Math.imul(n ^ (n >>> 13), 0xc2b2ae35)

  return (n ^ (n >>> 16)) >>> 0
}

function noteRotation(id: number): number {
  return (noteSeed(id) % 37) - 18
}

function noteStack(id: number): number {
  return (noteSeed(id) % 10) + 1
}

function defaultPosition(id: number, index: number, maxX: number): NotePoint {
  const seed = noteSeed(id)
  const jitterX = ((seed >>> 8) % 221) - 110
  const jitterY = ((seed >>> 16) % 161) - 80
  const angle = index * 2.4
  const radius = 18 + (index % 5) * 12
  const x = maxX / 2 + jitterX + Math.cos(angle) * radius
  const y = 40 + jitterY + Math.sin(angle) * radius

  return {
    x: Math.min(maxX, Math.max(0, x)),
    y: Math.max(0, y),
  }
}

function readPositions(): Record<number, NotePoint> {
  try {
    const raw = localStorage.getItem(POSITION_STORAGE_KEY)

    if (!raw) {
      return {}
    }

    const parsed: unknown = JSON.parse(raw)

    if (typeof parsed !== 'object' || parsed === null) {
      return {}
    }

    const positions: Record<number, NotePoint> = {}

    for (const [key, value] of Object.entries(parsed)) {
      const id = Number(key)

      if (!Number.isInteger(id) || typeof value !== 'object' || value === null) {
        continue
      }

      const point = value as { x?: unknown; y?: unknown }

      if (typeof point.x !== 'number' || typeof point.y !== 'number') {
        continue
      }

      if (!Number.isFinite(point.x) || !Number.isFinite(point.y)) {
        continue
      }

      positions[id] = { x: point.x, y: point.y }
    }

    return positions
  } catch {
    return {}
  }
}

function writePositions(positions: Record<number, NotePoint>): void {
  localStorage.setItem(POSITION_STORAGE_KEY, JSON.stringify(positions))
}

function focusableElements(root: HTMLElement): HTMLElement[] {
  return [...root.querySelectorAll<HTMLElement>('button, [href], input, select, textarea, [contenteditable="true"]')].filter(
    (element) => !element.hasAttribute('disabled') && element.getAttribute('aria-disabled') !== 'true',
  )
}

export function ArticleBoard({ articles, layout, userId, actionError, onUpdate, onDelete }: ArticleBoardProps) {
  const titleId = useId()
  const boardRef = useRef<HTMLDivElement>(null)
  const closeRef = useRef<HTMLButtonElement>(null)
  const [positions, setPositions] = useState<Record<number, NotePoint>>(readPositions)
  const positionsRef = useRef(positions)
  const [width, setWidth] = useState(0)
  const [openId, setOpenId] = useState<number | null>(null)
  const [editing, setEditing] = useState(false)
  const [frontId, setFrontId] = useState<number | null>(null)

  if (openId !== null && !articles.some((article) => article.id === openId)) {
    setOpenId(null)
    setEditing(false)
  }

  const openArticle = articles.find((article) => article.id === openId) ?? null
  const maxX = Math.max(0, width - NOTE_WIDTH - SCATTER_PAD * 2)

  useLayoutEffect(() => {
    const board = boardRef.current

    if (!board) {
      return
    }

    const measure = () => setWidth(board.clientWidth)
    measure()
    const observer = new ResizeObserver(measure)
    observer.observe(board)

    return () => observer.disconnect()
  }, [])

  useEffect(() => {
    if (openArticle === null) {
      return
    }

    const previousOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'

    if (!editing) {
      closeRef.current?.focus()
    }

    function onKeyDown(event: globalThis.KeyboardEvent) {
      if (event.key === 'Escape') {
        setOpenId(null)
        setEditing(false)
      }
    }

    document.addEventListener('keydown', onKeyDown)

    return () => {
      document.body.style.overflow = previousOverflow
      document.removeEventListener('keydown', onKeyDown)
    }
  }, [editing, openArticle])

  function place(article: Article, index: number): NotePoint {
    const saved = positions[article.id]
    const point = saved ?? defaultPosition(article.id, index, maxX)

    return {
      x: Math.min(maxX, Math.max(0, point.x)),
      y: Math.max(0, point.y),
    }
  }

  function moveNote(id: number, point: NotePoint): void {
    const next = {
      ...positionsRef.current,
      [id]: {
        x: Math.min(maxX, Math.max(0, point.x)),
        y: Math.max(0, point.y),
      },
    }
    positionsRef.current = next
    setPositions(next)
    setFrontId(id)
  }

  function commitNotes(): void {
    writePositions(positionsRef.current)
  }

  async function save(draft: ArticleDraft): Promise<void> {
    if (openArticle === null) {
      return
    }

    await onUpdate(openArticle.id, draft)
    setEditing(false)
  }

  async function remove(): Promise<void> {
    if (openArticle === null) {
      return
    }

    const removed = await onDelete(openArticle.id)

    if (removed) {
      setOpenId(null)
      setEditing(false)
    }
  }

  function close(): void {
    setOpenId(null)
    setEditing(false)
  }

  function trapFocus(event: KeyboardEvent<HTMLDivElement>): void {
    if (event.key !== 'Tab') {
      return
    }

    const elements = focusableElements(event.currentTarget)

    if (elements.length === 0) {
      return
    }

    const first = elements[0]
    const last = elements[elements.length - 1]

    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault()
      last.focus()
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault()
      first.focus()
    }
  }

  let boardHeight = NOTE_HEIGHT

  if (layout === 'scatter') {
    for (const [index, article] of articles.entries()) {
      boardHeight = Math.max(boardHeight, place(article, index).y + NOTE_HEIGHT)
    }
  }

  return (
    <div ref={boardRef}>
      {layout === 'grid' ? (
        <div className="flex flex-wrap gap-4">
          {articles.map((article) => (
            <Note
              key={article.id}
              article={article}
              color={noteColor(article.id)}
              open={article.id === openId}
              draggable={false}
              onOpen={() => setOpenId(article.id)}
              onMove={moveNote}
              onCommit={commitNotes}
            />
          ))}
        </div>
      ) : (
        <div className="relative" style={{ height: boardHeight + SCATTER_PAD * 2 }}>
          {articles.map((article, index) => {
            const point = place(article, index)

            return (
              <Note
                key={article.id}
                article={article}
                color={noteColor(article.id)}
                open={article.id === openId}
                draggable
                rotate={noteRotation(article.id)}
                stack={noteStack(article.id)}
                x={point.x}
                y={point.y}
                front={article.id === frontId}
                onOpen={() => setOpenId(article.id)}
                onMove={moveNote}
                onCommit={commitNotes}
              />
            )
          })}
        </div>
      )}
      {openArticle ? (
        <div
          className="fixed inset-0 z-50 flex items-center justify-center bg-overlay p-4"
          onClick={close}
        >
          <div
            role="dialog"
            aria-modal="true"
            aria-labelledby={editing ? undefined : titleId}
            aria-label={editing ? `Edit ${openArticle.title}` : undefined}
            className={`flex max-h-[min(42rem,calc(100svh-2rem))] w-full max-w-2xl flex-col border-2 border-border shadow-shadow ${noteColor(openArticle.id)}`}
            onClick={(event) => event.stopPropagation()}
            onKeyDown={trapFocus}
          >
            <div className="flex justify-end p-3">
              <Button ref={closeRef} type="button" variant="neutral" onClick={close}>
                Close
              </Button>
            </div>
            <div className="overflow-y-auto px-6 pb-6">
              {actionError ? (
                <Alert variant="destructive" className="mb-4">
                  <AlertDescription>{actionError}</AlertDescription>
                </Alert>
              ) : null}
              {editing ? (
                <ArticleForm
                  key={openArticle.id}
                  initialTitle={openArticle.title}
                  initialContent={openArticle.content}
                  initialImageUrl={openArticle.image_url}
                  submitLabel="Save"
                  onSubmit={save}
                  onCancel={() => setEditing(false)}
                />
              ) : (
                <NoteDetail
                  article={openArticle}
                  titleId={titleId}
                  owned={userId === openArticle.user_id}
                  onEdit={() => setEditing(true)}
                  onDelete={() => void remove()}
                />
              )}
            </div>
          </div>
        </div>
      ) : null}
    </div>
  )
}

type NoteProps = {
  article: Article
  color: string
  open: boolean
  draggable: boolean
  rotate?: number
  stack?: number
  x?: number
  y?: number
  front?: boolean
  onOpen: () => void
  onMove: (id: number, point: NotePoint) => void
  onCommit: () => void
}

function Note({ article, color, open, draggable, rotate = 0, stack = 1, x = 0, y = 0, front = false, onOpen, onMove, onCommit }: NoteProps) {
  const drag = useRef<{ pointerId: number; x: number; y: number; originX: number; originY: number; moved: boolean } | null>(null)
  const suppressClick = useRef(false)
  const placed = draggable
    ? {
        position: 'absolute' as const,
        left: x + SCATTER_PAD,
        top: y + SCATTER_PAD,
        zIndex: front ? 20 : stack,
        transform: `rotate(${rotate}deg)`,
      }
    : undefined

  function onPointerDown(event: ReactPointerEvent<HTMLButtonElement>) {
    if (!draggable || event.button !== 0) {
      return
    }

    suppressClick.current = false

    try {
      event.currentTarget.setPointerCapture(event.pointerId)
    } catch {
      // A pointer that the browser will not capture can still be dragged while it stays over the note.
    }

    drag.current = {
      pointerId: event.pointerId,
      x: event.clientX,
      y: event.clientY,
      originX: x,
      originY: y,
      moved: false,
    }
  }

  function onPointerMove(event: ReactPointerEvent<HTMLButtonElement>) {
    const current = drag.current

    if (!current || event.pointerId !== current.pointerId) {
      return
    }

    const dx = event.clientX - current.x
    const dy = event.clientY - current.y

    if (!current.moved && Math.hypot(dx, dy) <= DRAG_THRESHOLD_PX) {
      return
    }

    current.moved = true
    onMove(article.id, { x: current.originX + dx, y: current.originY + dy })
  }

  function endDrag(event: ReactPointerEvent<HTMLButtonElement>) {
    const current = drag.current

    if (!current || event.pointerId !== current.pointerId) {
      return
    }

    drag.current = null

    if (current.moved) {
      suppressClick.current = true
      onCommit()
    }
  }

  function onClick(event: MouseEvent<HTMLButtonElement>) {
    if (suppressClick.current) {
      suppressClick.current = false
      event.preventDefault()
      return
    }

    onOpen()
  }

  return (
    <article
      data-article-note={article.id}
      className={`focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-black ${draggable ? 'absolute' : 'relative'}`}
      style={placed}
    >
      <div className={`flex h-[248px] w-[220px] flex-col overflow-hidden border-2 border-border shadow-shadow ${color}`}>
        {article.image_url ? (
          <img src={article.image_url} alt="" className="h-16 w-full border-b-2 border-border object-cover" />
        ) : null}
        <div className="flex min-h-0 flex-1 flex-col gap-1 p-3">
          <h2 className="line-clamp-2 text-lg leading-tight">{article.title}</h2>
          <p className="text-xs font-heading">
            {article.user.name}
            <span aria-hidden="true"> · </span>
            <time dateTime={article.created_at.slice(0, 10)}>{formatArticleDate(article.created_at)}</time>
          </p>
          <p className="line-clamp-4 text-sm leading-snug">{previewText(plainText(article.content))}</p>
        </div>
      </div>
      <button
        type="button"
        className={`absolute inset-0 ${draggable ? 'cursor-grab touch-none' : ''}`}
        aria-haspopup="dialog"
        aria-expanded={open}
        aria-label={article.title}
        onClick={onClick}
        onPointerDown={draggable ? onPointerDown : undefined}
        onPointerMove={draggable ? onPointerMove : undefined}
        onPointerUp={draggable ? endDrag : undefined}
        onPointerCancel={draggable ? endDrag : undefined}
      />
    </article>
  )
}

function NoteDetail({
  article,
  titleId,
  owned,
  onEdit,
  onDelete,
}: {
  article: Article
  titleId: string
  owned: boolean
  onEdit: () => void
  onDelete: () => void
}) {
  return (
    <>
      <h2 id={titleId} className="text-3xl leading-tight">
        {article.title}
      </h2>
      <p className="mt-2 font-heading">
        {article.user.name}
        <span aria-hidden="true"> · </span>
        <time dateTime={article.created_at.slice(0, 10)}>{formatArticleDate(article.created_at)}</time>
      </p>
      {article.image_url ? (
        <img
          src={article.image_url}
          alt=""
          className="mt-4 max-h-80 w-full rounded-base border-2 border-border object-cover"
        />
      ) : null}
      <div className="mt-4">
        <ArticleBody body={article.content} />
      </div>
      {owned ? (
        <div className="mt-6 flex gap-2">
          <Button variant="neutral" type="button" onClick={onEdit}>
            Edit
          </Button>
          <Button type="button" className="bg-chart-3!" onClick={onDelete}>
            Delete
          </Button>
        </div>
      ) : null}
    </>
  )
}
