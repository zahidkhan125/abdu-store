@echo off
REM Daily database backup for Windows Task Scheduler (optional).
REM The app already makes a backup on the first page load of each day;
REM this script makes one at a fixed time even if nobody opens the app.
REM
REM Set it up once (Command Prompt), e.g. every day at 22:00:
REM   schtasks /Create /SC DAILY /ST 22:00 /TN "Store DB backup" /TR "C:\xampp\htdocs\store\database\backup.bat"
REM MySQL must be running at that time.

cd /d "%~dp0.."
"C:\xampp\php\php.exe" index.php cron backup >> "application\backups\backup.log" 2>&1
