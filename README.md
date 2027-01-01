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
