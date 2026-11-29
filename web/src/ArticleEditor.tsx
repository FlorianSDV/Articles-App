import { useEffect, useRef, useState, type ReactNode } from 'react'
import Placeholder from '@tiptap/extension-placeholder'
import { useEditor, useEditorState, EditorContent } from '@tiptap/react'
import StarterKit from '@tiptap/starter-kit'
import {
  Bold,
  Heading2,
  Heading3,
  Italic,
  Link as LinkIcon,
  List,
  ListOrdered,
  Quote,
  Redo2,
  Strikethrough,
  Undo2,
} from 'lucide-react'
import { Button } from '@/components/ui/button.tsx'
import { Input } from '@/components/ui/input.tsx'
import { cn } from '@/lib/utils.ts'
import './article-body.css'

type ArticleEditorProps = {
  id: string
  value: string
  disabled?: boolean
  onChange: (value: string) => void
}

export function ArticleEditor({ id, value, disabled = false, onChange }: ArticleEditorProps) {
  const onChangeRef = useRef(onChange)
  const linkInputRef = useRef<HTMLInputElement>(null)
  const [linkOpen, setLinkOpen] = useState(false)
  const [href, setHref] = useState('')

  useEffect(() => {
    onChangeRef.current = onChange
  }, [onChange])

  const editor = useEditor({
    immediatelyRender: true,
    extensions: [
      StarterKit.configure({
        heading: { levels: [2, 3] },
        underline: false,
        link: {
          openOnClick: false,
          autolink: true,
          defaultProtocol: 'https',
          HTMLAttributes: {},
        },
      }),
      Placeholder.configure({
        placeholder: 'Write the article…',
      }),
    ],
    content: value,
    editorProps: {
      attributes: {
        id,
      },
    },
    onUpdate: ({ editor: current }) => {
      onChangeRef.current(current.getHTML())
    },
  })

  const active = useEditorState({
    editor,
    selector: ({ editor: current }) => ({
      bold: current.isActive('bold'),
      italic: current.isActive('italic'),
      strike: current.isActive('strike'),
      heading2: current.isActive('heading', { level: 2 }),
      heading3: current.isActive('heading', { level: 3 }),
      bulletList: current.isActive('bulletList'),
      orderedList: current.isActive('orderedList'),
      blockquote: current.isActive('blockquote'),
      link: current.isActive('link'),
      canUndo: current.can().undo(),
      canRedo: current.can().redo(),
    }),
  })

  useEffect(() => {
    editor.setEditable(!disabled)
  }, [editor, disabled])

  useEffect(() => {
    if (value !== '' || editor.isEmpty) {
      return
    }

    editor.commands.clearContent()
  }, [editor, value])

  useEffect(() => {
    if (linkOpen) {
      linkInputRef.current?.focus()
    }
  }, [linkOpen])

  function toggleLink() {
    if (linkOpen) {
      setLinkOpen(false)
      return
    }

    const current = editor.getAttributes('link').href
    setHref(typeof current === 'string' ? current : '')
    setLinkOpen(true)
  }

  function applyLink() {
    const url = href.trim()

    if (url === '') {
      editor.chain().focus().extendMarkRange('link').unsetLink().run()
    } else {
      editor.chain().focus().extendMarkRange('link').setLink({ href: url }).run()
    }

    setLinkOpen(false)
  }

  function removeLink() {
    editor.chain().focus().unsetLink().run()
    setHref('')
    setLinkOpen(false)
  }

  return (
    <div className="grid gap-2">
      <div className="flex flex-wrap gap-2" role="toolbar" aria-label="Formatting">
        <ToolbarButton
          label="Bold"
          pressed={active.bold}
          disabled={disabled}
          onClick={() => editor.chain().focus().toggleBold().run()}
        >
          <Bold />
        </ToolbarButton>
        <ToolbarButton
          label="Italic"
          pressed={active.italic}
          disabled={disabled}
          onClick={() => editor.chain().focus().toggleItalic().run()}
        >
          <Italic />
        </ToolbarButton>
        <ToolbarButton
          label="Strikethrough"
          pressed={active.strike}
          disabled={disabled}
          onClick={() => editor.chain().focus().toggleStrike().run()}
        >
          <Strikethrough />
        </ToolbarButton>
        <ToolbarButton
          label="Heading 2"
          pressed={active.heading2}
          disabled={disabled}
          onClick={() => editor.chain().focus().toggleHeading({ level: 2 }).run()}
        >
          <Heading2 />
        </ToolbarButton>
        <ToolbarButton
          label="Heading 3"
          pressed={active.heading3}
          disabled={disabled}
          onClick={() => editor.chain().focus().toggleHeading({ level: 3 }).run()}
        >
          <Heading3 />
        </ToolbarButton>
        <ToolbarButton
          label="Bullet list"
          pressed={active.bulletList}
          disabled={disabled}
          onClick={() => editor.chain().focus().toggleBulletList().run()}
        >
          <List />
        </ToolbarButton>
        <ToolbarButton
          label="Numbered list"
          pressed={active.orderedList}
          disabled={disabled}
          onClick={() => editor.chain().focus().toggleOrderedList().run()}
        >
          <ListOrdered />
        </ToolbarButton>
        <ToolbarButton
          label="Quote"
          pressed={active.blockquote}
          disabled={disabled}
          onClick={() => editor.chain().focus().toggleBlockquote().run()}
        >
          <Quote />
        </ToolbarButton>
        <ToolbarButton label="Link" pressed={active.link || linkOpen} disabled={disabled} onClick={toggleLink}>
          <LinkIcon />
        </ToolbarButton>
        <ToolbarButton
          label="Undo"
          disabled={disabled || !active.canUndo}
          onClick={() => editor.chain().focus().undo().run()}
        >
          <Undo2 />
        </ToolbarButton>
        <ToolbarButton
          label="Redo"
          disabled={disabled || !active.canRedo}
          onClick={() => editor.chain().focus().redo().run()}
        >
          <Redo2 />
        </ToolbarButton>
      </div>
      {linkOpen ? (
        <div className="flex flex-wrap items-center gap-2">
          <Input
            ref={linkInputRef}
            type="url"
            className="min-w-0 flex-1"
            value={href}
            placeholder="https://"
            aria-label="Link URL"
            disabled={disabled}
            onChange={(event) => setHref(event.target.value)}
            onKeyDown={(event) => {
              if (event.key === 'Enter') {
                event.preventDefault()
                applyLink()
              }
            }}
          />
          <Button type="button" disabled={disabled} onMouseDown={(event) => event.preventDefault()} onClick={applyLink}>
            Apply
          </Button>
          <Button
            type="button"
            variant="neutral"
            disabled={disabled}
            onMouseDown={(event) => event.preventDefault()}
            onClick={removeLink}
          >
            Remove
          </Button>
        </div>
      ) : null}
      <div
        className={cn(
          'article-editor w-full rounded-base border-2 border-border bg-secondary-background text-sm font-base text-foreground focus-within:ring-2 focus-within:ring-black focus-within:ring-offset-2',
          disabled && 'cursor-not-allowed opacity-50',
        )}
      >
        <EditorContent editor={editor} className="article-body" />
      </div>
    </div>
  )
}

function ToolbarButton({
  label,
  pressed,
  disabled,
  onClick,
  children,
}: {
  label: string
  pressed?: boolean
  disabled: boolean
  onClick: () => void
  children: ReactNode
}) {
  return (
    <Button
      type="button"
      size="icon-sm"
      variant={pressed ? 'default' : 'neutral'}
      aria-pressed={pressed}
      aria-label={label}
      title={label}
      disabled={disabled}
      onMouseDown={(event) => event.preventDefault()}
      onClick={onClick}
    >
      {children}
    </Button>
  )
}
