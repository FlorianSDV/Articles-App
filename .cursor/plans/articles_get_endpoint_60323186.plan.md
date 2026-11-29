---
name: Articles GET endpoint
overview: Articles worden in vijf TDD-stappen opgebouwd. Eerst het model met title, body en user. Daarna create, een publieke read van alle articles, update en delete. Schrijven is alleen voor de ingelogde eigenaar, met één form request voor title en body.
todos:
  - id: step-model
    content: "Stap 1: falende modeltest, daarna Article-model, migratie, factory en User::articles()"
    status: completed
  - id: step-create
    content: "Stap 2: falende create-tests inclusief validatie, daarna POST /api/articles en ArticleRequest"
    status: completed
  - id: step-read
    content: "Stap 3: falende read-tests voor gast en ingelogde user, daarna publieke GET /api/articles"
    status: completed
  - id: step-update
    content: "Stap 4: falende update-tests voor gast, eigenaar, andere user en validatie, daarna PUT"
    status: completed
  - id: step-delete
    content: "Stap 5: falende delete-tests voor gast, eigenaar en andere user, daarna DELETE"
    status: completed
isProject: false
---

# Articles in vijf TDD-stappen

Sanctum staat er al (`laravel/sanctum` ^4.0, lock v4.5.0). [`routes/api.php`](api/routes/api.php) heeft een `auth`-groep op de SPA-sessie. Bestaande requests, zoals [`RegisterRequest`](api/app/Http/Requests/Auth/RegisterRequest.php), zijn form requests en de controllers geven JSON terug zonder API resource. Articles volgen dat.

Een article hoort bij een user (`user_id`). Iedereen, ook uitgelogd, mag alle articles lezen. Aanmaken mag alleen een ingelogde user, en het article krijgt die user. Wijzigen en verwijderen mag alleen de eigenaar; een andere ingelogde user krijgt 403. Een gast krijgt 401, dezelfde `Unauthenticated.`-response als [`HealthTest`](api/tests/Feature/Auth/HealthTest.php).

## Werkwijze per stap

Elke stap hieronder is één cyclus. De volgende stap begint pas als de huidige groen is.

1. Schrijf alleen de tests van die stap.
2. Run die tests. Ze falen omdat de logica nog ontbreekt (ontbrekende class, of 404).
3. Maak de logica.
4. Run dezelfde tests tot ze groen zijn.
5. `vendor/bin/pint --dirty --format agent` in `api/`.

HTTP- en databasetests komen in `tests/Feature/Articles/`, met `LazilyRefreshDatabase`, net als de auth-tests. [`tests/Pest.php`](api/tests/Pest.php) bindt het Laravel-testcase alleen aan de Feature-suite. Een ingelogde request volgt het bestaande cookie-pad: `startFrontendSession()`, `postJson('/api/login')`, daarna `carrySessionCookies()`. Het wachtwoord uit de user-factory is `password`. CSRF blijft in de testomgeving uit, dus een gast-POST wordt 401 en geen 419.

Na stap 5: `php artisan migrate --force` op de lokale SQLite.

## Stap 1 — Article in code kunnen aanmaken

Testbestand: [`api/tests/Feature/Articles/ArticleModelTest.php`](api/tests/Feature/Articles/ArticleModelTest.php).

- `Article::factory()->create()` maakt een article met `title`, `body` en een user.
- `$article->user` is die user.
- `$user->articles` bevat het article.

Daarna, pas als de test rood is:

- `php artisan make:model Article --migration --factory --no-interaction`
- Migratie `articles`: `id`, `foreignId('user_id')->constrained()->cascadeOnDelete()`, `string('title')`, `text('body')`, `timestamps`
- Model `#[Fillable(['title', 'body'])]`, `user(): BelongsTo`. `user_id` blijft buiten `$fillable`
- `User::articles(): HasMany`
- Factory: `user_id` via `User::factory()`, `title` via `fake()->sentence()`, `body` via `fake()->paragraph()`

## Stap 2 — Create

Testbestand: [`api/tests/Feature/Articles/StoreArticleTest.php`](api/tests/Feature/Articles/StoreArticleTest.php). Route: `POST /api/articles`.

- Gast: 401 en `Unauthenticated.`, geen article in de database.
- Ingelogde user met `title` en `body`: 201, het article staat in de database met die user als `user_id`. Een meegestuurde `user_id` verandert de eigenaar niet.
- Ingelogde user met lege payload: 422, `The title field is required.` en `The body field is required.`
- Ingelogde user met een title langer dan 255 tekens, of een body langer dan 65535 tekens: 422.

Daarna:

- Eén [`ArticleRequest`](api/app/Http/Requests/ArticleRequest.php), zelfde vorm als `RegisterRequest`. Regels: `title` is `required`, `string`, `max:255`; `body` is `required`, `string`, `max:65535`. `authorize()` geeft `true`; de route zit achter `auth`.
- `ArticleController::store` maakt het article via `$request->user()->articles()->create($request->safe()->only(['title', 'body']))` en geeft het article terug met status 201.
- De route staat in de bestaande `auth`-groep.

## Stap 3 — Read

Testbestand: [`api/tests/Feature/Articles/IndexArticleTest.php`](api/tests/Feature/Articles/IndexArticleTest.php). Route: `GET /api/articles`.

Twee users, elk met een article.

- Gast: 200, beide articles, inclusief `id`, `title`, `body` en `user_id`.
- Ingelogde user: hetzelfde, ook het article van de andere user.

Daarna: `ArticleController::index` geeft `Article::query()->latest('id')->get()` terug. De route staat buiten de `auth`-groep.

## Stap 4 — Update

Testbestand: [`api/tests/Feature/Articles/UpdateArticleTest.php`](api/tests/Feature/Articles/UpdateArticleTest.php). Route: `PUT /api/articles/{article}`.

- Gast: 401, het article blijft ongewijzigd.
- Eigenaar met geldige `title` en `body`: 200, de nieuwe waarden staan in de database, `user_id` blijft van de eigenaar.
- Andere ingelogde user: 403, het article blijft ongewijzigd.
- Eigenaar met lege payload, een te lange title of een te lange body: 422, dezelfde regels als bij create. Bestaande data blijft staan.
- Eigenaar op een onbekend id: 404.

Daarna: `ArticlePolicy` staat `update` alleen toe voor de eigenaar. `update` gebruikt dezelfde `ArticleRequest`, daarna `$this->authorize('update', $article)` en `update()` met `safe()->only(['title', 'body'])`. De route staat in de `auth`-groep.

## Stap 5 — Delete

Testbestand: [`api/tests/Feature/Articles/DestroyArticleTest.php`](api/tests/Feature/Articles/DestroyArticleTest.php). Route: `DELETE /api/articles/{article}`.

- Gast: 401, het article blijft bestaan.
- Eigenaar: 204, het article is weg.
- Andere ingelogde user: 403, het article blijft bestaan.
- Eigenaar op een onbekend id: 404.

Daarna: `ArticlePolicy::delete` alleen voor de eigenaar. `destroy` autoriseert, verwijdert het article en geeft `response()->noContent()` terug. De route staat in de `auth`-groep.
