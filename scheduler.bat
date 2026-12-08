@echo off
REM ---------------------------------------------------------------------------
REM  Runs Laravel's scheduler ONCE. Windows Task Scheduler calls this every
REM  minute; artisan then decides which jobs are actually due:
REM
REM      attendance:process-biometric                            every 5 minutes
REM      approvals:send-reminders                                hourly
REM      attendance:mark-absentees                               daily 23:30
REM      attendance:sync-matrix (pull/process/push, yesterday)   daily 01:00
REM
REM  Register it once from an ELEVATED prompt:
REM
REM      schtasks /create /tn "Skyper Attendance Scheduler" /sc minute /mo 1 /tr "D:\Laravel Projects\skyper-attendance v3\scheduler.bat"
REM
REM  Remove it with:  schtasks /delete /tn "Skyper Attendance Scheduler" /f
REM
REM  Do NOT use `php artisan schedule:work` here - that is a foreground process
REM  for local development. It dies with the terminal and never returns after a
REM  reboot.
REM ---------------------------------------------------------------------------

setlocal

REM %~dp0 ends with a backslash, so strip it before quoting: "C:\path\" would
REM otherwise escape the closing quote and leave the task in System32.
set "APP_DIR=%~dp0"
if "%APP_DIR:~-1%"=="\" set "APP_DIR=%APP_DIR:~0,-1%"

set "PHP_BIN=C:\xampp\php\php.exe"
set "LOG=%APP_DIR%\storage\logs\scheduler.log"

if not exist "%PHP_BIN%" (
    echo [%date% %time%] PHP not found at %PHP_BIN%>>"%LOG%"
    exit /b 1
)

pushd "%APP_DIR%"
"%PHP_BIN%" artisan schedule:run >>"%LOG%" 2>&1
set "RC=%errorlevel%"
popd

endlocal & exit /b %RC%
