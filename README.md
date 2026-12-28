# SEAS

Student Engagement Analytics System Using AI. Final year project (CS519) of Haleema Aiman. Built with Laravel, MariaDB, Bootstrap and a Python scoring module.

This page explains how to run the project on a Windows 10 or 11 computer. How to use it after that: [docs/GUIDE.md](docs/GUIDE.md).

## 1. Install these programs once

| Program | Where | Important |
|---|---|---|
| XAMPP with PHP 8.3 or newer | https://www.apachefriends.org/download.html | Install to `C:\xampp` |
| Python 3.12 or newer (64-bit) | https://www.python.org/downloads/ | Tick **Add python.exe to PATH** in the installer |
| Git (only for `git clone`) | https://git-scm.com/downloads | Default options |

You do not need Composer or Node.js. An older XAMPP with PHP 8.2 or lower does not work: export your old databases first, then install the newer XAMPP.

## 2. Get the project

The repository is private. You need a GitHub account that was invited to it, and you must be signed in.

With Git, open Command Prompt and run:

```
cd /d C:\
git clone https://github.com/ChestPiece/seas.git
```

Without Git: press **Code**, then **Download ZIP** on the GitHub page. Unzip it completely. Do not run files from inside the ZIP window.

Use a short path such as `C:\seas`. Avoid OneDrive folders.

## 3. First run

1. Open the **XAMPP Control Panel** and press **Start** next to **MySQL**. Apache is not needed.
2. Stay connected to the internet and double-click **setup.bat** in the project folder. It installs the PHP and Python packages, creates `.env` and the `seas` database, loads demo data and checks the AI model.
3. Wait for the word **DONE**. This can take several minutes.
4. Double-click **start.bat**. The browser opens http://127.0.0.1:8000. Keep the black window open.

If Windows shows a blue "Windows protected your PC" window, press **More info**, then **Run anyway**.

## 4. Every next time

1. Start **MySQL** in XAMPP.
2. Double-click **start.bat**.

No internet is needed. To stop SEAS, close the black window.

## 5. Demo logins

The password of every account is `seas12345`. Choose the matching role on the login page.

| Role | Email |
|---|---|
| Admin | admin@seas.edu.pk |
| Teacher | teacher@seas.edu.pk |
| Student | student@seas.edu.pk |

Quick check: sign in as the teacher, press **Run Engagement Analysis**, and see that the dashboard shows scores.

## 6. If something goes wrong

After you fix a problem, run `setup.bat` again. It is safe: if it asks about existing data, press Enter to keep the data. Only typing `DELETE` erases it.

| Message or problem | What to do |
|---|---|
| "PHP was not found" | Install XAMPP to `C:\xampp` |
| "PHP ... is too old" | Install a XAMPP version with PHP 8.3 or newer |
| "Composer could not be downloaded" or "The PHP packages could not be installed" | Check the internet connection and run `setup.bat` again |
| "Python 3.12 or newer was not found" | Install Python again and tick **Add python.exe to PATH**, then run `setup.bat` again |
| "MySQL does not answer" or "MySQL is not running" | Start MySQL in XAMPP |
| "Access denied for user 'root'" | Your MySQL has a password. Write it in `.env` after `DB_PASSWORD=` |
| MySQL stops immediately in XAMPP | Another MySQL uses port 3306. Stop it in Windows **Services**, or change the port in XAMPP and `DB_PORT` in `.env` |
| Port 8000 is busy | In Command Prompt, inside the project folder, run `set SEAS_PORT=8080` and then `start.bat` |
| `git clone` says "Repository not found" | Your GitHub account has no access. Ask the owner for an invitation |
| Any other error page | Read the last lines of `storage\logs\laravel.log` |
