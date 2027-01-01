# Drag'n'Drop and upload File

Simple version of upload files using HTML5 drag and drop feature.

## Installation

1. Upload to Webserver (e.g. into `<webroot>/drop/`)
2. Create folder `../upload` (next to the `drop` folder)
3. Copy `upload.htaccess.example` to `../upload/.htaccess` (strongly recommended): anyone who knows the URL can
   upload, and the extension check only looks at the last extension, so e.g. `x.php.jpg` passes. Depending on the
   hoster's `AddHandler` setup Apache might run it as PHP. The `RemoveHandler` line prevents that.
4. Open `index.html` and drag'n'drop some files

All files will be uploaded to the folder named `../upload`.

## Risk: uploads are open

There is no login. Anyone who finds the URL of `upload.php` can upload files up to the size limit, as often as
they like, and they are publicly downloadable from your domain. The `.htaccess` stops them from being executed, not
from being hosted: someone could put malware or phishing PDFs on your domain (which can get it onto Safe Browsing
or spam lists) or fill up the disk. There is no automatic cleanup. If that matters to you, protect the `drop`
folder, e.g. with HTTP Basic Auth in an `.htaccess` (`curl -u user:password ...` on the command line).

## Command line

```sh
curl -F "file[]=@datei.zip" https://example.com/drop/upload.php
```

Response:

```json
{"uploaded":[{"name":"datei.zip","file":"/upload/datei.zip"}],"errors":[]}
```

## File size

`upload.php` rejects files larger than `$maxFileSize` (default 50 MB, set at the top of `upload.php`). PHP's
`upload_max_filesize` and `post_max_size` apply in addition.
