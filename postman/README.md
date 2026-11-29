# Postman

The **Articles API** collection checks session-cookie registration and login against the local API. Each request is a Collection Schema v3 YAML file under `collections/`, next to the `local` environment.

The Postman desktop app (v12, with Native Git) reads these files from disk through **Local Files**. **File → Import** looks for a `.postman_collection.json` and skips this folder.

## Open

1. Start the API from the repository root. It listens on http://localhost:8000.

   ```bash
   make
   ```

2. In the desktop app, sign in, then choose **Local Files → Open Folder**. Select the repository root (`Articles-App`), the folder that contains `postman/`.
3. When Postman asks to link the folder to a workspace, confirm. Stay on **Local**, which shows the files on disk.
4. Select the **local** environment. It sets `base_url` to `http://localhost:8000`.
5. Enable the cookie jar for `localhost`.
6. Run **Articles API** from top to bottom. Choose **Functional** and **Local**. Send a single request on its own only when the session is already in the state that request expects.

Collection scripts set `Accept`, `Origin`, and `Referer` on every request. On POST they also set `X-XSRF-TOKEN` from the collection variable `xsrf_token`. When `email` is empty, a script sets it once to `ada-<timestamp>@example.com`. `password` is `password`.

Before a second run, clear `email`. **Register** otherwise fails because that address already exists. Clear the cookies and `xsrf_token` as well when you start again at **CSRF cookie**.

## Requests

Run the session requests in this order. The **Articles** folder is separate; see below. Each step uses the cookies from the step before it.

1. **CSRF cookie**: `GET /sanctum/csrf-cookie`. Starts the Sanctum session and stores `XSRF-TOKEN` in `xsrf_token`. Expects **204**. POST requests answer **419** until this request has run.
2. **Guest health**: `GET /api/health` while logged out. Expects **200** `{ "status": "ok" }`.
3. **Authenticated health without session**: `GET /api/health/authenticated` while logged out. Expects **401** `Unauthenticated.`
4. **Logout without session**: `POST /api/logout` while logged out. Expects **401** `Unauthenticated.`
5. **Register**: `POST /api/register` with the name Ada Lovelace, `{{email}}`, and `{{password}}`. Creates the user and logs that session in. Expects **201** with the user and without a token.
6. **Guest health with session** (`GET /api/health`), **Register with session** (`POST /api/register` with `grace-{{email}}`), and **Login with session** (`POST /api/login`) run while that session is still logged in. Guest routes reject an authenticated session. Each expects **403** `Already authenticated.`
7. **Authenticated health**: `GET /api/health/authenticated` with the registration session. Expects **200** `{ "status": "ok" }`.
8. **Logout**: `POST /api/logout`. Invalidates the session. Expects **204**.
9. **Login**: `POST /api/login` with the account from **Register**. Expects **200** with the user and without a token.
10. **Authenticated health after login**: `GET /api/health/authenticated` with the new session. Expects **200**.
11. **Logout after login**: `POST /api/logout`. Expects **204**.

## Articles

The **Articles** folder is not part of the numbered session run. It holds one request per article endpoint. You choose whether to log in or request a CSRF token before sending one.

Set the folder variable `article_id` before **Update article** and **Delete article**. It defaults to `1`.
