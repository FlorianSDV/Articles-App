import './article-body.css'

const htmlBody = /^\s*<\/?[a-z][^>]*>/i

export function ArticleBody({ body }: { body: string }) {
  if (!htmlBody.test(body)) {
    return <p className="leading-relaxed whitespace-pre-wrap">{body}</p>
  }

  return <div className="article-body" dangerouslySetInnerHTML={{ __html: body }} />
}
