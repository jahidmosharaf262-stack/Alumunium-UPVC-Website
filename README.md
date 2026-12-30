# Qatar Metal Glass website

Website for Qatar Metal Glass: aluminium, UPVC and glass work in Doha, Qatar.

- PHP 8 and MySQL, with no framework and no build step
- Plain CSS and JavaScript
- Admin panel for text, photos, slides, colours, menus and appointments

## Folders

| Folder | What is in it |
| --- | --- |
| `public_html` | The files the browser can reach |
| `app` | The website code, page templates and starting text |
| `images` | The photos used when the website is installed |
| `local` | Tools for running the site on a Windows computer with XAMPP |

## Work on it on your own computer

Follow [First time on another computer](HOW-TO-INSTALL.md#first-time-on-another-computer). You need Windows and XAMPP.

## Put it on a server

1. Run `python local/build-zip.py`. It makes `qatarmetalglass-upload.zip`.
2. Follow [HOW-TO-INSTALL.md](HOW-TO-INSTALL.md).

The installer asks for the database details and an admin password. They are saved in `app/storage/config.php`, which is never part of this repository.

## Rights

The photos, logo and business name belong to Qatar Metal Glass. Please do not reuse them without permission.
