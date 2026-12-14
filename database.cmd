@echo off
setlocal EnableExtensions DisableDelayedExpansion
pushd "%~dp0" || exit /b 1
set "RP_TASK="
if /i "%~1"=="akun" (
    set "RP_TASK=akun"
    goto run
)
if /i "%~1"=="update" goto update
if not "%~1"=="" goto usage
:run
if defined PHP_EXE goto execute
set "PHP_EXE=%~dp0..\..\php\php.exe"
if exist "%PHP_EXE%" goto execute
set "PHP_EXE=C:\xampp\php\php.exe"
if exist "%PHP_EXE%" goto execute
where php.exe >nul 2>&1 || goto missing
set "PHP_EXE=php.exe"
:execute
"%PHP_EXE%" "%~dp0database.php" %RP_TASK%
set "rc=%errorlevel%"
popd
exit /b %rc%

:update
if not exist ".git" goto nogit
git branch --show-current | findstr /x "main" >nul || goto branch
(
    git pull --ff-only origin main
    if errorlevel 1 (
        popd
        exit /b 1
    )
    call "%~dp0database.cmd"
    if errorlevel 1 (
        popd
        exit /b 1
    )
    popd
    exit /b 0
)

:branch
echo Mode update membutuhkan branch main.
goto failed
:missing
echo PHP tidak ditemukan. Atur PHP_EXE ke lokasi php.exe XAMPP.
goto failed
:nogit
echo Gunakan git clone untuk mode update. Untuk salinan ZIP jalankan database.cmd saja.
goto failed
:usage
echo Gunakan database.cmd atau database.cmd update atau database.cmd akun
:failed
popd
exit /b 1
