# Drag'n'Drop and upload File

Simple version of upload files using HTML5 drag and drop feature.

Uploads are protected by a secret token. Downloading uploaded files via `/upload/<name>` stays public.

## Installation

1. Upload to Webserver (e.g. into `<webroot>/drop/`)
2. Create folder `../upload` (next to the `drop` folder)
3. Configure the upload token (see below)
4. Copy `upload.htaccess.example` to `../upload/.htaccess` (strongly recommended): the extension check only looks at
   the last extension, so e.g. `x.php.jpg` passes, and depending on the hoster's `AddHandler` setup Apache might run it
   as PHP. The `RemoveHandler` line prevents that.
5. Open `index.html` and drag'n'drop some files

All files will be uploaded to the folder named `../upload`.

## Upload token

The token can be any text, e.g. a passphrase you can remember. For a random one: `openssl rand -hex 32`.

Put it in **one** of these places (never into the repository):

- **Config file:** copy `drop-config.example.php` to `drop-config.php` and fill in `token`. `upload.php` looks for
  it in this order and uses the first one it finds:
  1. next to the web root (`<webroot>/../drop-config.php`), the safest place
  2. next to `upload.php` (`<webroot>/drop/drop-config.php`), for hosts where PHP may not read above the web root.
     The `.htaccess` in this folder blocks every request for `drop-config*`, including backup copies such as
     `drop-config.php~` or `.bak`, which the server would otherwise deliver as plain text with the token. Make sure
     that `.htaccess` is uploaded as well (some FTP clients hide files starting with a dot). It needs Apache.

  Do not put it anywhere else inside the web root. `drop-config.php` is listed in `.gitignore`.
- **Environment variable** `DROP_TOKEN`, e.g. in the web root's `.htaccess` (not in the one in the `drop` folder,
  which is part of this repository and gets overwritten on the next upload):

  ```apache
  SetEnv DROP_TOKEN "your-token"
  ```

If both are set, the environment variable wins. If no token is configured at all, every upload is rejected
with HTTP 503, and the error message says why (file not found, not readable, empty token, ...).

Uploads must send the token in the `X-Drop-Token` header. A missing or wrong token gets HTTP 401 and nothing
is stored.

### Browser

On the first upload `index.html` asks for the token and remembers it in `localStorage` (key `drag-n-drop.token`). If the server answers
401, the stored token is deleted and you are asked again on the next upload.

### Command line

```sh
curl -H "X-Drop-Token: $DROP_TOKEN" -F "file[]=@datei.zip" https://example.com/drop/upload.php
```

Response:

```json
{"uploaded":[{"name":"datei.zip","file":"/upload/datei.zip"}],"errors":[]}
```

## File size

`upload.php` rejects files larger than `max_file_size` from `drop-config.php` (default 50 MB). PHP's
`upload_max_filesize` and `post_max_size` apply in addition.
