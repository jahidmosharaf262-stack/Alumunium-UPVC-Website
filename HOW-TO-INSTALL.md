# How to install your website

This guide is for a complete beginner. You do everything in a browser. You do not need to write code or SQL.

- **Part A:** look at the website on your own computer (no internet hosting needed)
- **Part B:** put the website live on Hostinger (about 20 minutes)
- **Part C:** change content, take backups and update later
- **Part D:** when something goes wrong

---

## Part A. See the website on your own computer

The first time on a new computer, start with [First time on another computer](#first-time-on-another-computer).

1. Open the project folder, then the folder `local`.
2. Double-click **START-LOCAL-WEBSITE.bat**. A black window opens. Keep it open.
3. Your browser opens **http://localhost:8080**. This is your website. Only this computer can see it.
4. The admin panel is at **http://localhost:8080/admin**. The username and password are in the file `LOCAL-LOGIN.txt`.
5. To stop the website, close the black window.

Changes you make here stay on this computer. They do not go to the live website.

### First time on another computer

The code on GitHub has no database, no passwords and no `LOCAL-LOGIN.txt`. Each computer makes its own. You need Windows and about 10 minutes.

1. Install **XAMPP** with PHP 8 in the normal place, `C:\xampp`.
2. Download the code from GitHub (the `main` branch), with `git clone` or **Code**, then **Download ZIP**. Do not put it inside `C:\xampp\htdocs`.
3. Open the folder `local` and double-click **START-LOCAL-WEBSITE.bat**. Keep the black window open. The browser opens the installer.
4. Every line in part 1 should show a green tick. If the line about pictures (gd) is red, open `C:\xampp\php\php.ini`, change `;extension=gd` to `extension=gd`, save, close the black window and start again.
5. Make an empty database. Open PowerShell and run:

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE qmg_local CHARACTER SET utf8mb4"
   ```

6. In part 2 of the installer type host `localhost`, database `qmg_local` and user `root`. Leave the password empty (this is normal for a new XAMPP).
7. In part 3 choose your own username and password for the admin panel. Click **Install the website**.

The website now has the same pages, text and photos as the project. Things that somebody changed in the admin panel on another computer are not in the code.

---

## Part B. Put the website live on Hostinger

You need the file **qatarmetalglass-upload.zip**. It is in the main folder.

> Hostinger changes its menus sometimes. If a name is a little different, look for the nearest word.

### Step 1. Save the old website first

If `qatarmetalglass.com` already shows a website that you want to keep, download a backup from hPanel (**Files**, then **Backups**) before you continue.

### Step 2. Choose the PHP version

1. Log in to Hostinger. Go to **Websites**, find `qatarmetalglass.com` and click **Manage site** (it can also be called **Dashboard**).
2. In the left menu open **Advanced**, then **PHP Configuration**.
3. Choose **PHP 8.3** and click **Update**. PHP 8.2 or newer is fine.

Be careful: this setting can change the PHP version of every website on the same hosting plan. If you have other websites there, check them afterwards.

### Step 3. Create the database

1. In the left menu open **Databases**. In some accounts you then click **Management**.
2. Click **Add database** or **Create a new database**.
3. Type a database name, for example `doha`. Type a username, for example `dohauser`.
4. Click **Generate password**. **Copy the password now**, because Hostinger does not show it again.
5. Click **Create**.
6. Write down all three. Hostinger adds a prefix such as `u123456789_` in front. **You need the full names**, for example `u123456789_doha` and `u123456789_dohauser`.

### Step 4. Turn on SSL (the padlock)

1. In the left menu open **Security**, then **SSL**.
2. If you see **Install SSL**, click it and wait until it is active. If there is no button, SSL is already on.
3. Turn on **Force HTTPS**.

Do this before Step 6. The website always opens with `https://`, so it will not open without SSL.

### Step 5. Upload the zip

1. In the left menu open **File Manager** (choose the option to access all files, if you are asked).
2. Open the folders `domains`, then `qatarmetalglass.com`. Now you should **see a folder called `public_html`**. Stay here. Do not open `public_html`.
3. If there are old website files inside `public_html`, move them to another folder first (see Step 1).
4. Click **Upload** and choose `qatarmetalglass-upload.zip`.
5. Right-click the zip, click **Extract**, and extract it **here**, in the same place. If it asks about existing files, choose replace.
6. You should now see two folders side by side:

   ```
   qatarmetalglass.com
     app
     public_html
   ```

7. Delete the zip file from the server.

**If you cannot go above `public_html`:** extract the zip inside `public_html`. You then have `public_html/app` and `public_html/public_html`. Move everything from the inner `public_html` folder up into the outer one, including the hidden file `.htaccess`, then delete the empty inner folder. The website also works this way, and the `app` folder stays private.

### Step 6. Run the installer

1. Open **https://qatarmetalglass.com/install**
2. Every line in part 1 should show a green tick.
3. In part 2 type the full database name, the full username and the database password from Step 3. Leave the host as `localhost`.
4. In part 3 type your name, your email, a username and a **new password of at least 12 characters**. Write them down in a safe place.
5. Click **Install the website**.

When you see "Your website is ready", the installer locks itself. Nobody can use it again.

### Step 7. Check the live website

1. Open **https://qatarmetalglass.com** and look at a few pages.
2. Log in at **https://qatarmetalglass.com/admin**
3. Set up email. Without this, requests are still saved in the admin panel, but the email to you may not arrive.
   1. In hPanel, under **Emails**, create an address such as `info@qatarmetalglass.com`.
   2. In the admin panel open **Settings**, then find **Email notifications**.
   3. Send from: `info@qatarmetalglass.com`. SMTP host: `smtp.hostinger.com`. Port: `465`. Security: SSL. Username: the full email address. Password: the password of that email address.
   4. Click **Save**, then send the test email from the same page.
4. Send one appointment request from the website with your own number. Check that you see it under **Appointments**, then delete it.

### Step 8. Tell Google

Open Google Search Console, add `qatarmetalglass.com`, and give it this sitemap: `https://qatarmetalglass.com/sitemap.xml`

---

## Part C. Using the website

### Change content

Log in at `/admin`. Press **Save** after each change.

| I want to change... | Open |
|---|---|
| Phone, WhatsApp, email, address, map, social links | Settings |
| The logo and every picture | Logo & pictures |
| Colours and fonts | Colours & fonts |
| The large banner on the home page | Hero slides |
| Other home page sections | Home page |
| Text and photos of a service | Services |
| Photos in the gallery | Gallery |
| About, Contact and Privacy pages | Pages |
| The menu | Menus |
| The words of the Arabic website | Arabic text |
| Customer requests from the website | Appointments |
| Titles and descriptions in Google | SEO |
| Meta Pixel, Conversions API, TikTok Pixel, Tag Manager, Google Analytics, Clarity | Tags & tracking |
| Who is on the website now, the map and the visitor statistics | Dashboard |
| Quotations with a PDF for WhatsApp | Quotations |
| Your own prices, units, tax and terms for quotations | Quotations, then Rates and units |
| English or Arabic admin panel | The button with the globe at the top |
| Your password | Change password |
| Give another person a login | Users |

If you delete something by mistake, open **Trash**. It stays there for 30 days.

### Add your photos

Upload JPG, PNG or WebP. The website makes them smaller by itself. Where there is no photo yet, a drawing with the name of the service is shown.

Four pictures are made by computer, because there was no work photo yet: on About Us, Aluminium Partitions, Gypsum Partitions and Shower Glass & Mirrors. Change them to photos of your own work when you have them.

Every service page also has four sample pictures made by computer. They come after your real photos under **Photos of this service**, and a small line there says that some images are samples. To change one, open it in the **Media library** and replace it with your own photo. The line goes away when no sample is left.

In the gallery, use only photos of your own work.

### Take a backup (once a month, and before every update)

1. In the admin panel open **Backup**.
2. Click **Download the database**, then **Download the pictures**.
3. Keep both files in a safe place. They contain customer names and phone numbers.

### Update the website later

1. Take a backup.
2. Go to the same place in File Manager as in Step 5 and upload the new `qatarmetalglass-upload.zip`.
3. Extract it **here** and choose **replace**. Do not delete the old folders first, because your photos and settings are in them.
4. Log in at `/admin` as an Admin. The database updates itself.
5. Delete the zip from the server.

Your text, photos, appointments and passwords stay as they are.

---

## Part D. When something goes wrong

| What you see | What to do |
|---|---|
| "Access denied" or a database message in the installer | Check that you used the full names with the prefix (`u123456789_...`). Set a new database password in hPanel and try again. |
| A red line in part 1 of the installer | Read the line. It is usually the PHP version (Step 2). |
| "Not secure" or the page does not open | SSL is not ready. Wait up to an hour and check Step 4. |
| "403" or a Hostinger default page | The files are in the wrong folder. `index.php` must be directly inside `public_html`. |
| "404" at `/install` | The website is already installed. Go to `/admin`. |
| You forgot your password | Click **Forgot password** on the login page. This needs email (Step 7). |
| "Too many attempts" at login | Wait 15 minutes, or log in from a browser that you have used for the admin panel before. Wrong tries by other people do not lock that browser. |
| No email arrives | Look in Spam, then check Step 7. The request is always saved under **Appointments**. |
| The local website does not start | Another program may use port 8080. Restart the computer and try again. |
