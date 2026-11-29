import { expect, test } from '@playwright/test'

const seededTitles = [
  'Dungeons & Dragons at the table',
  'Skyrim and the urge to walk into one more cave',
  'Terra Mystica, where terrain is the economy',
]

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
