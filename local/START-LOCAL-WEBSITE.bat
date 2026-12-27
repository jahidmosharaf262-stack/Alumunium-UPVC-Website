@echo off
title Qatar Metal Glass - local website
rem Starts the test website on this computer: http://localhost:8080
curl.exe -s -o nul --max-time 8 http://localhost:8080/ && (
  echo The website is already running at http://localhost:8080
  start "" http://localhost:8080
  timeout /t 4 >nul
  exit /b
)
set "HERE=%~dp0"
set "DAUW=%HERE:~0,-7%"
set "DAUW=%DAUW:\=/%"
if not exist "%HERE%run" mkdir "%HERE%run"
del /q "%HERE%run\httpd.pid" 2>nul
set "PATH=C:\xampp\php;C:\xampp\apache\bin;%PATH%"
tasklist /fi "imagename eq mysqld.exe" | find /i "mysqld.exe" >nul
if errorlevel 1 (
  echo Starting the database...
  start "MySQL" /min C:\xampp\mysql\bin\mysqld.exe --defaults-file=C:\xampp\mysql\bin\my.ini --standalone --bind-address=127.0.0.1
  timeout /t 5 /nobreak >nul
)
echo.
echo The website is running at  http://localhost:8080
echo Admin panel:               http://localhost:8080/admin
echo.
echo Keep this window open. Close it to stop the website.
rem Open the browser only when the website answers
start "" /b powershell -NoProfile -WindowStyle Hidden -Command "for($i=0;$i -lt 60;$i++){try{$null=Invoke-WebRequest -UseBasicParsing http://localhost:8080/ -TimeoutSec 5;break}catch{Start-Sleep 1}};Start-Process http://localhost:8080"
C:\xampp\apache\bin\httpd.exe -f "%DAUW%/local/httpd.conf"
echo.
echo The website stopped. If you see an error above, please send a photo of it.
pause
