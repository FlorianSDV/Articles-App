import { useId, useRef, useState, type FormEvent } from 'react'
import { fieldErrors, formMessage, type FieldErrors } from './api.ts'
import { ArticleEditor } from './ArticleEditor.tsx'
import { FieldMessages } from './FieldMessages.tsx'
import { Alert, AlertDescription } from '@/components/ui/alert.tsx'
import { Button } from '@/components/ui/button.tsx'
import { Input } from '@/components/ui/input.tsx'
import { Label } from '@/components/ui/label.tsx'

export type ArticleDraft = {
  title: string
  content: string
  image: File | null
  removeImage: boolean
}

function isEmptyArticleBody(body: string): boolean {
  const text = body.replace(/<[^>]*>/g, '').replace(/&nbsp;|&#160;/gi, ' ')

  return text.trim() === ''
}

type ArticleFormProps = {
  initialTitle?: string
  initialContent?: string
  initialImageUrl?: string | null
  submitLabel: string
  onSubmit: (draft: ArticleDraft) => Promise<void>
  onCancel?: () => void
}

export function ArticleForm({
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
