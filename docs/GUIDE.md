# SEAS: Setup and User Guide

SEAS (Student Engagement Analytics System Using AI) collects attendance, LMS activity, submissions and marks, gives every student an engagement score, and shows who needs help.

## 1. Install

You need a Windows computer. Internet is needed only during setup. After that, SEAS works offline.

1. Install **XAMPP with PHP 8.3 or newer** from apachefriends.org into `C:\xampp`.
2. Install **Python 3.12 or newer** from python.org. Tick **Add python.exe to PATH** in the installer.
3. Open the XAMPP Control Panel and press **Start** next to **MySQL**. Apache is not needed.
4. Put the SEAS folder in a simple place, for example `C:\seas`: unzip the handover package, or download the project from GitHub (see `README.md`).
5. Double-click **setup.bat** and wait for the word DONE.
6. Double-click **start.bat**. The browser opens http://127.0.0.1:8000. Keep the black window open while you use SEAS.

Next time you only need step 3 and step 6.

## 2. Demo logins

The password of every demo account is `seas12345`.

| Role | Email |
|---|---|
| Admin | admin@seas.edu.pk |
| Teacher (section with 45 students) | teacher@seas.edu.pk |
| Other teachers | teacher2@seas.edu.pk, teacher3@seas.edu.pk |
| Student | student@seas.edu.pk |
| Other students | student2@seas.edu.pk to student60@seas.edu.pk |

Choose the correct role on the login page. Change these passwords before you use real data.

## 3. Admin

- **Semesters, Courses, Teachers, Students, Sections**: add, search, edit and delete. A section is one course in one semester with one teacher.
- **Sections, then Students**: paste many student IDs to enroll them at once.
- **User Accounts**: activate or deactivate accounts, reset passwords, add more admins. A user who forgot the password asks the admin.
- **Reports**: all sections.

A course, semester or teacher that has sections cannot be deleted. Deleting a student also deletes the records of that student.

## 4. Teacher

1. Open **My Sections**, then **Assessments**, and add the quizzes, assignments, midterm and final.
2. Open **Upload Attendance**, **Upload Marks**, **LMS Activity** or **Submissions**. Type the values in the table, or download the template, fill it in and upload it.
3. Press **Run Engagement Analysis**.
4. Read the dashboard: totals, categories, risk alerts and inactive students. **View** opens one student.
5. Open **Reports**, choose filters, and export to CSV, Excel or PDF.

### Upload files

CSV or XLSX, up to 5 MB. The first row holds the column names.

| Page | Columns | Values |
|---|---|---|
| Attendance | reg_no, class_date, status, remarks | status: present, absent, late, leave |
| Marks | reg_no, assessment, obtained_marks, attempted | assessment: the title in SEAS. attempted: yes or no |
| LMS Activity | reg_no, activity_date, logins, lecture_views, study_minutes, activity_count, last_login_at | whole numbers |
| Submissions | reg_no, assessment, status, submitted_at | status: on_time, late, missing, resubmitted |

- Write dates as `2026-10-05` or `05/10/2026` (day first). Real Excel dates also work.
- Dates must be inside the semester and not in the future.
- Good rows are saved. Bad rows are listed with the row number and the reason. Correct them and upload again.
- Uploading the same row again updates it. It does not create a second record.

## 5. Student

The dashboard shows the score, its five parts, results, suggestions and charts. The menu has separate pages for courses, attendance, assessments and suggestions. A student sees only their own records.

## 6. How the score works

| Indicator | Weight | Calculation |
|---|---|---|
| Attendance | 25% | Present and late classes, divided by all classes except approved leave |
| LMS activity | 20% | Compared with weekly targets: 5 logins, 4 lecture views, 180 study minutes, 10 activities |
| Assignment behavior | 20% | On time 100, resubmitted 80, late 60, missing 0 |
| Assessment marks | 20% | Marks obtained, divided by total marks |
| Quiz attempts | 15% | Attempted quizzes, divided by all quizzes that are due |

If one indicator has no data, the other weights are scaled up.

| Score | Category |
|---|---|
| 75 to 100 | Highly Engaged |
| 50 to 74 | Moderately Engaged |
| 35 to 49 | Low Engaged |
| 0 to 34 | At Risk |

A trained classifier decides the final category when all five indicators exist. Near the edge of a range it can differ from the table. The student page then shows both. A score below 35 always counts as high risk.

### Change weights or targets

1. Edit `ml/config.json`. The five weights must add up to 1.
2. In the SEAS folder run `.venv\Scripts\python ml\train.py`.
3. Run the engagement analysis again.

If you skip step 2, SEAS notices that the model is outdated and uses the score table instead.

## 7. About the AI model and its accuracy

- **The training data is synthetic.** `ml/generate_data.py` creates 2,000 artificial records. No real student was used.
- The label of each record is the category of the score plus a small random error. The model therefore mostly learns the score formula. It shows the method. It does not prove that SEAS predicts the engagement of real students.
- `ml/train.py` compares a Decision Tree and a Random Forest with 5-fold cross-validation and tests the better one once on 400 unseen records.

| Measure | Result |
|---|---|
| Chosen model | Random Forest |
| Test accuracy | 90.75% |
| Test macro F1 | 0.890 |
| The score table alone, on the same records | 94.00% |
| K-Means, agreement with the score ranges (adjusted Rand index, 1 is perfect) | 0.62 |

The score table alone does better than the model, because the labels were made from it. Say this openly in the report and the viva. Real labelled records from teachers would be the next step.

`train.py` does not save a model with less than 80% accuracy. All figures are in `ml/artifacts/metrics.json`.

## 8. Differences from the proposal

Mention these in the final report:

1. The table `engagement_scores` has one more column, `indicators`. It stores the five values for the Score Breakdown panel.
2. Unique keys were added, for example one attendance record per student and day, so a repeated upload cannot create duplicates.

## 9. Common problems

| Problem | What to do |
|---|---|
| "MySQL is not running" | Start MySQL in the XAMPP Control Panel |
| MySQL does not start in XAMPP | Another program uses port 3306. Stop it, or change the port in XAMPP and `DB_PORT` in `.env` |
| "Python was not found" | Install Python again and tick **Add python.exe to PATH** |
| "Python could not be started" during an analysis | Run setup.bat again and press Enter to keep your data |
| Port 8000 is busy | In a command window run `set SEAS_PORT=8080` and then `start.bat` |
| Too many login attempts | Wait one minute |
| Any other error page | Read the last lines of `storage\logs\laravel.log` |

**Backup:** in phpMyAdmin (start Apache in XAMPP, open http://localhost/phpmyadmin) choose the database `seas` and then **Export**.
