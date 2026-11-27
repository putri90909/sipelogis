PsychCare screening demo - PHP Native + MySQL

Files:
- database/psychcare.sql: tables and 60 sample questions (20 each category).
- user/screening.php: user questionnaire, saves answers and result.
- user/result.php and user/history.php: saved result detail and history.
- admin/screening_questions.php: admin can edit, add, activate/deactivate questions.

Install:
1. Back up your PsychCare database.
2. Import database/psychcare.sql into MySQL using phpMyAdmin or the MySQL command line.
3. Configure config/database.php to connect to the psychcare_db database.
4. Sign in as admin and visit http://localhost/psychcare/admin/screening_questions.php.
5. User screening page: http://localhost/psychcare/user/screening.php.

The SQL file creates the screening_results and screening_answers tables used by the questionnaire and result history. If tables with these names already exist but have different columns, inspect and back up before importing.

Assumptions: config/app.php provides $pdo, require_role(), current_user(), base_url(), and e(), matching the provided PsychCare files.

Important: the questions and score summary are educational examples, not a validated instrument, official DASS-21, or a diagnosis. Use validated licensed instruments and professional oversight for real-world use.
