@echo off
rem First installation only. To upgrade an existing clinic see README.md.
cd /d %~dp0..\..
if not exist config\config.php (
    copy config\config.example.php config\config.php
    echo Fill in the MySQL password in config.php, save it and close Notepad.
    notepad config\config.php
)
c:\xampp\mysql\bin\mysql -u root -p -h localhost < database\denx.sql
if errorlevel 1 (
    echo The database was not created. Read the message above.
    pause
    exit /b 1
)
echo Now choose the username and password of the super admin.
c:\xampp\php\php bin\create-admin.php
pause
