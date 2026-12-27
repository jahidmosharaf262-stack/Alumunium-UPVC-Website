"""Makes qatarmetalglass-upload.zip. Never includes passwords, enquiries, uploads or test data."""
import os, zipfile
R = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..'))
OUT = os.path.join(R, 'qatarmetalglass-upload.zip')
n = 0
with zipfile.ZipFile(OUT, 'w', zipfile.ZIP_DEFLATED) as z:
    for top in ('public_html', 'app'):
        for d, _, fs in os.walk(os.path.join(R, top)):
            rel = os.path.relpath(d, R).replace('\\', '/')
            if rel.startswith(('app/storage', 'public_html/uploads', 'app/seeds/images')): continue
            for f in fs: z.write(os.path.join(d, f), f'{rel}/{f}'); n += 1
    z.write(os.path.join(R, 'public_html/uploads/.htaccess'), 'public_html/uploads/.htaccess')
    for d in ('logs', 'sessions', 'backups'): z.writestr(f'app/storage/{d}/.keep', '')
    z.writestr('app/seeds/images/.keep', '')
    for d, _, fs in os.walk(os.path.join(R, 'images')):
        for f in fs:
            if f.lower().endswith(('.jpg', '.jpeg', '.png', '.webp')):
                z.write(os.path.join(d, f), 'app/seeds/images/' + os.path.relpath(os.path.join(d, f), os.path.join(R, 'images')).replace('\\', '/')); n += 1
print(n, 'files,', round(os.path.getsize(OUT) / 1024), 'KB')
