@echo off
echo Killing old workers...
taskkill /F /IM php-cgi.exe 2>nul
taskkill /F /IM nginx.exe 2>nul
timeout /t 3 /nobreak >nul

echo Starting Nginx...
cd C:\nginx-1.30.3
start nginx

echo Starting 16 PHP-CGI workers with high request limit...
for %%p in (9123 9124 9125 9126 9127 9128 9129 9130 9131 9132 9133 9134 9135 9136 9137 9138) do (
    start /B cmd /c "set PHP_FCGI_MAX_REQUESTS=10000 && php-cgi.exe -b 127.0.0.1:%%p"
)

timeout /t 5 /nobreak >nul
echo Workers started! Count:
tasklist | findstr php-cgi | find /c "php-cgi.exe"
pause