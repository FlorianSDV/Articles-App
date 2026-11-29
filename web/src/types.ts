export type User = {
  id: number
  name: string
  email: string
}

export type Author = {
  id: number
  name: string
}

export type Article = {
  id: number
  user_id: number
  title: string
  content: string
  image_url: string | null
  created_at: string
  user: Author
}
