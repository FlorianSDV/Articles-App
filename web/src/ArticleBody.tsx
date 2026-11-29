import './article-body.css'

export function ArticleBody({ body }: { body: string }) {
  return (
    <div className="article-body leading-relaxed whitespace-pre-wrap" dangerouslySetInnerHTML={{ __html: body }} />
  )
}
