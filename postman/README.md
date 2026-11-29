# Postman

The **Articles API** collection calls the local API. Each request is a Collection Schema v3 YAML file under `collections/`, next to the `local` environment.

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
6. Send the request you want. The cookie jar is the session: run **Login** or **Register** to be logged in, and **Logout** to be a guest again.

Collection scripts set `Accept`, `Origin`, and `Referer` on every request. On anything other than GET they also set `X-XSRF-TOKEN` from the collection variable `xsrf_token`. When `email` is empty, a script sets it once to `ada-<timestamp>@example.com`. `password` is `password`.

Before a second registration, clear `email`. **Register** otherwise fails because that address already exists. Clear the cookies and `xsrf_token` as well when you start again at **CSRF cookie**.

## Session

Each endpoint is one request. The status depends on whether the cookie jar is logged in.

1. **CSRF cookie**: `GET /sanctum/csrf-cookie`. Starts the Sanctum session and stores `XSRF-TOKEN` in `xsrf_token`. Expects **204**. Other methods answer **419** until this request has run. Run it again after **Logout**, because logout rotates the token.
2. **Register**: `POST /api/register` with the name Ada Lovelace, `{{email}}`, and `{{password}}`. As a guest, expects **201** with the user and without a token, and logs that session in. When already logged in, expects **403** `Already authenticated.`
3. **Login**: `POST /api/login` with `{{email}}` and `{{password}}`. As a guest, expects **200** with the user and without a token. When already logged in, expects **403** `Already authenticated.`
4. **Logout**: `POST /api/logout`. When logged in, expects **204**. As a guest, expects **401** `Unauthenticated.`
5. **Health**: `GET /api/health`. As a guest, expects **200** `{ "status": "ok" }`. When logged in, expects **403** `Already authenticated.`
6. **Authenticated health**: `GET /api/health/authenticated`. When logged in, expects **200** `{ "status": "ok" }`. As a guest, expects **401** `Unauthenticated.`

## Articles

The **Articles** folder is not part of a fixed run. It holds one request per article endpoint. You choose whether to log in or request a CSRF token before sending one.

Set the folder variable `article_id` before **Update article**, **Update article with image**, and **Delete article**. It defaults to `1`.

**Create article** and **Update article** send JSON and leave the image unchanged. An article without an image returns `image_url: null`.

**Create article with image** sends `title`, `content`, and `image` as multipart form data. The file is `postman/fixtures/article.png`. The response `image_url` points at the stored WebP.

**Update article with image** is a `POST` to `/api/articles/:article` with `_method` set to `PUT`. PHP only fills uploaded files on `POST`, and Laravel treats that field as the real method. The form also sends `title`, `content`, `image`, and `remove_image`. Leave `remove_image` at `0` to keep or replace the image. Set it to `1` and clear the file to remove the image. A new file wins when both are sent.

The collection script sets `Content-Type: application/json` on requests that are not form data. Form-data requests keep the multipart boundary and still send `X-XSRF-TOKEN`.
