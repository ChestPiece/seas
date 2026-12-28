# Progress

All tasks of the plan are done (2026-12-28). Checked on a clean unzip of the handover package with stock XAMPP PHP settings.

| Requirement | Result | Evidence |
|---|---|---|
| FR1, NFR1, NFR2 | Pass | `AuthTest`, plus role and CSRF checks over HTTP |
| FR2, FR3 | Pass | `AdminTest` |
| FR4 to FR7, NFR6 | Pass | `ImportTest` |
| FR8 to FR10, NFR8 | Pass | `EngagementTest` (one test runs real Python), `ml/tests` |
| FR11 to FR13 | Pass | `DashboardTest`, browser check |
| FR14 to FR16 | Pass | `ReportTest` |
| NFR3 | Pass | 200 students: dashboard 0.4 s, reports 0.5 s or less, analysis 4.2 s, PDF export 2.0 s |
| NFR4 | Not tested with a real teacher | Needs a person who has not seen the system |
| NFR5 | Partly | No sideways scroll on 21 pages at 375, 768 and 1280 px in Chromium. Edge and Firefox not tested |
| NFR7 | Pass on synthetic data only | 90.75% on 400 test records. The score table alone gets 94% |
| NFR9 | Pass | Semesters, courses and sections are rows, not columns |
| NFR10 | Pass | Only free and open source packages |

Open: run `setup.bat` once on the demo laptop.
