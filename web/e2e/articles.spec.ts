import { expect, test, type Page } from '@playwright/test'

const seededTitles = [
  'Dungeons & Dragons at the table',
  'Skyrim and the urge to walk into one more cave',
  'Terra Mystica, where terrain is the economy',
]

const [dnd, skyrim, terra] = seededTitles
const ada = 'Notes on the analytical engine'
const newestFirst = [ada, terra, skyrim, dnd]

// Eight-by-eight PNG. The API re-encodes an upload to WebP before it is shown.
const pixelPng = Buffer.from(
  'iVBORw0KGgoAAAANSUhEUgAAAAgAAAAICAIAAABLbSncAAAAEklEQVR4nGP4z8CAFWEXHbQSACj/P8Fu7N9hAAAAAElFTkSuQmCC',
  'base64',
)

function articleCard(page: Page, title: string) {
  return page.locator('[data-slot="card"]').filter({
    has: page.getByRole('heading', { level: 2, name: title }),
  })
}

async function expectArticles(page: Page, titles: readonly string[]) {
  await expect(page.getByRole('heading', { level: 2 })).toHaveText([...titles])
}

async function searchArticles(page: Page, term: string) {
  await page.getByLabel('Search').fill(term)
  await page.getByRole('button', { name: 'Search' }).click()
}

async function expectNoMatch(page: Page) {
  await expect(page.getByText('No articles match.')).toBeVisible()
  await expect(page.getByRole('heading', { level: 2 })).toHaveCount(0)
}

async function setDate(page: Page, label: 'From' | 'To', value: string) {
  await page.getByLabel(label).fill(value)
}

test('a guest reads articles, then a member writes, edits, and deletes one', async ({ page }) => {
  await page.goto('/')

  await expect(page.getByText('Log in to write an article.')).toBeVisible()

  for (const title of seededTitles) {
    await expect(page.getByRole('heading', { level: 2, name: title })).toBeVisible()
  }

  await page.getByRole('button', { name: 'Log in' }).click()
  await page.getByLabel('Email').fill('test@example.com')
  await page.getByLabel('Password').fill('password')
  await page.locator('form').getByRole('button', { name: 'Log in' }).click()

  const signedIn = page.getByRole('banner').getByText('Test User', { exact: true })
  await expect(signedIn).toBeVisible()
  await expect(page.getByRole('heading', { name: 'New article' })).toBeVisible()

  const created = 'A note from the browser'
  const updated = 'A revised note from the browser'
  const body = 'Played through in the browser.'

  await page.getByLabel('Title').fill(created)
  await page.locator('.ProseMirror').click()
  await page.locator('.ProseMirror').pressSequentially(body)
  await page.getByRole('button', { name: 'Create' }).click()

  const createdCard = page.locator('[data-slot="card"]').filter({
    has: page.getByRole('heading', { level: 2, name: created }),
  })
  await expect(createdCard).toBeVisible()
  await expect(createdCard.getByText(body)).toBeVisible()

  await createdCard.getByRole('button', { name: 'Edit' }).click()

  const editor = page.locator('form').filter({
    has: page.getByRole('button', { name: 'Save' }),
  })
  await editor.getByLabel('Title').fill(updated)
  await editor.getByRole('button', { name: 'Save' }).click()

  const updatedCard = page.locator('[data-slot="card"]').filter({
    has: page.getByRole('heading', { level: 2, name: updated }),
  })
  await expect(updatedCard).toBeVisible()
  await expect(updatedCard.getByText(body)).toBeVisible()

  page.once('dialog', (dialog) => {
    void dialog.accept()
  })
  await updatedCard.getByRole('button', { name: 'Delete' }).click()
  await expect(page.getByRole('heading', { level: 2, name: updated })).toHaveCount(0)
  await expect(page.getByRole('heading', { level: 2, name: seededTitles[0] })).toBeVisible()

  await page.getByRole('button', { name: 'Log out' }).click()
  await expect(signedIn).toHaveCount(0)
  await expect(page.getByRole('button', { name: 'Log in' })).toBeVisible()
  await expect(page.getByRole('button', { name: 'Register' })).toBeVisible()
})

test('a visitor can register', async ({ page }) => {
  const name = 'Playwright User'
  const email = `playwright-${Date.now()}@example.com`

  await page.goto('/')
  await page.getByRole('button', { name: 'Register' }).click()
  await page.getByLabel('Name').fill(name)
  await page.getByLabel('Email').fill(email)
  await page.getByLabel('Password', { exact: true }).fill('password')
  await page.getByLabel('Confirm password').fill('password')
  await page.locator('form').getByRole('button', { name: 'Register' }).click()

  await expect(page.getByRole('banner').getByText(name, { exact: true })).toBeVisible()
  await expect(page.getByRole('heading', { name: 'New article' })).toBeVisible()
})

test('a guest searches articles by title and by body', async ({ page }) => {
  await page.goto('/')

  await searchArticles(page, 'Skyrim')
  await expectArticles(page, [skyrim])

  await searchArticles(page, 'Bernoulli')
  await expectArticles(page, [ada])

  await searchArticles(page, 'SKYRIM')
  await expectArticles(page, [skyrim])

  await searchArticles(page, 'zzznomatch')
  await expectNoMatch(page)

  await searchArticles(page, '   ')
  await expectArticles(page, newestFirst)
})

test('a guest filters articles by person and by search together', async ({ page }) => {
  await page.goto('/')

  const people = page.getByRole('group', { name: 'People' })
  const adaButton = people.getByRole('button', { name: 'Ada Lovelace' })
  const testUser = people.getByRole('button', { name: 'Test User' })

  await expect(adaButton).toHaveAttribute('aria-pressed', 'false')
  await expect(testUser).toHaveAttribute('aria-pressed', 'false')

  await adaButton.click()
  await expect(adaButton).toHaveAttribute('aria-pressed', 'true')
  await expectArticles(page, [ada])

  await testUser.click()
  await expect(testUser).toHaveAttribute('aria-pressed', 'true')
  await expectArticles(page, newestFirst)

  await adaButton.click()
  await expect(adaButton).toHaveAttribute('aria-pressed', 'false')
  await expectArticles(page, [terra, skyrim, dnd])

  await searchArticles(page, 'cave')
  await expectArticles(page, [skyrim])

  await testUser.click()
  await adaButton.click()
  await searchArticles(page, 'Skyrim')
  await expect(adaButton).toHaveAttribute('aria-pressed', 'true')
  await expect(testUser).toHaveAttribute('aria-pressed', 'false')
  await expectNoMatch(page)
})

test('a guest filters articles by date', async ({ page }) => {
  await page.goto('/')

  const date = page.getByRole('group', { name: 'Date' })
  await expect(date.getByLabel('From')).toHaveValue('')
  await expect(date.getByLabel('To')).toHaveValue('')
  await expectArticles(page, newestFirst)

  await setDate(page, 'From', '2026-11-02')
  await expectArticles(page, [terra, skyrim])

  await setDate(page, 'To', '2026-11-02')
  await expectArticles(page, [skyrim])
  await expect(articleCard(page, skyrim).getByText('2 Nov 2026')).toBeVisible()

  await setDate(page, 'From', '2024-03-04')
  await setDate(page, 'To', '2024-03-04')
  await expectArticles(page, [ada])
  await expect(articleCard(page, ada).getByText('4 Mar 2024')).toBeVisible()

  await page.getByRole('group', { name: 'People' }).getByRole('button', { name: 'Test User' }).click()
  await expectNoMatch(page)

  await page.getByRole('group', { name: 'People' }).getByRole('button', { name: 'Test User' }).click()
  await setDate(page, 'From', '')
  await setDate(page, 'To', '')
  await expectArticles(page, newestFirst)
})

test('a member uploads an image, keeps it when editing, then removes it', async ({ page }) => {
  const created = 'A pictured note from the browser'
  const updated = 'A pictured note, revised'
  const body = 'A picture from the browser.'

  await page.goto('/')
  await page.getByRole('button', { name: 'Log in' }).click()
  await page.getByLabel('Email').fill('test@example.com')
  await page.getByLabel('Password').fill('password')
  await page.locator('form').getByRole('button', { name: 'Log in' }).click()
  await expect(page.getByRole('banner').getByText('Test User', { exact: true })).toBeVisible()

  await page.getByLabel('Title').fill(created)
  await page.locator('.ProseMirror').click()
  await page.locator('.ProseMirror').pressSequentially(body)
  await page.getByLabel('Image').setInputFiles({
    name: 'pixel.png',
    mimeType: 'image/png',
    buffer: pixelPng,
  })
  await page.getByRole('button', { name: 'Create' }).click()

  const createdCard = articleCard(page, created)
  const uploaded = createdCard.locator('img')
  await expect(uploaded).toBeVisible()
  await expect(uploaded).toHaveAttribute('src', /\/storage\/articles\/.+\.webp$/)
  await expect.poll(() => uploaded.evaluate((img: HTMLImageElement) => img.naturalWidth)).toBeGreaterThan(0)
  const src = await uploaded.getAttribute('src')

  await createdCard.getByRole('button', { name: 'Edit' }).click()
  const editor = page.locator('form').filter({
    has: page.getByRole('button', { name: 'Save' }),
  })
  await expect(editor.locator('img')).toHaveAttribute('src', src ?? '')
  await editor.getByLabel('Title').fill(updated)
  await editor.getByRole('button', { name: 'Save' }).click()

  const updatedCard = articleCard(page, updated)
  await expect(updatedCard.locator('img')).toHaveAttribute('src', src ?? '')
  await expect(updatedCard.getByText(body)).toBeVisible()

  await updatedCard.getByRole('button', { name: 'Edit' }).click()
  await editor.getByRole('checkbox', { name: 'Remove image' }).check()
  await editor.getByRole('button', { name: 'Save' }).click()

  await expect(updatedCard).toBeVisible()
  await expect(updatedCard.locator('img')).toHaveCount(0)
  await expect(updatedCard.getByText(body)).toBeVisible()

  page.once('dialog', (dialog) => {
    void dialog.accept()
  })
  await updatedCard.getByRole('button', { name: 'Delete' }).click()
  await expect(page.getByRole('heading', { level: 2, name: updated })).toHaveCount(0)
  await expect(page.getByRole('heading', { level: 2, name: dnd })).toBeVisible()
})
