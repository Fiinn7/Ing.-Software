@echo off
setlocal
set XAMPP=C:\xampp
cd /d "%~dp0"
if not exist "%XAMPP%\php\php.exe" (
  echo No se encontro XAMPP en %XAMPP%.
  pause
  exit /b 1
)

"%XAMPP%\mysql\bin\mysqladmin.exe" -u root --connect-timeout=2 ping >nul 2>&1
if errorlevel 1 (
  echo Encendiendo MySQL...
  start "MySQL" /min "%XAMPP%\mysql\bin\mysqld.exe" --defaults-file="%XAMPP%\mysql\bin\my.ini" --standalone --bind-address=127.0.0.1
  call :esperar_mysql
)

"%XAMPP%\php\php.exe" database\instalar.php
if errorlevel 1 (
  pause
  exit /b 1
)

echo.
echo Tienda en linea:  http://localhost:8000/tienda/
echo Panel interno:    http://localhost:8000
echo Cierre esta ventana para detenerlo.
start "" http://localhost:8000/tienda/
"%XAMPP%\php\php.exe" -S 127.0.0.1:8000 -t public
goto :eof

:esperar_mysql
for /l %%i in (1,1,30) do (
  "%XAMPP%\mysql\bin\mysqladmin.exe" -u root --connect-timeout=2 ping >nul 2>&1 && goto :eof
  ping -n 3 127.0.0.1 >nul
)
goto :eof
