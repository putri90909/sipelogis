PsychCare screening demo - PHP Native + MySQL

Files:
- database/psychcare.sql: tables and legacy example questions.
- user/screening.php: user questionnaire, saves answers and result.
- user/dashboard.php: user overview with screening, counseling, education, appointment, and screening-history summaries.
- admin/screening_questions.php: read-only overview of the fixed screening instruments.

Install:
1. Back up your PsychCare database.
2. Import database/psychcare.sql into MySQL using phpMyAdmin or the MySQL command line.
3. Configure config/database.php to connect to the psychcare_db database.
4. Sign in as admin and visit http://localhost/psychcare/admin/screening_questions.php.
5. User screening page: http://localhost/psychcare/user/screening.php.
6. To add more psychologist accounts, sign in as admin and use the Pengguna menu. Newly created accounts are immediately available in the user's Ruang Curhat list.

Appointment update:
- For an existing installation, run database/migrations/2026_11_04_add_appointment_attendance.sql once in phpMyAdmin.
- New chat requests include a requested consultation date and time; admins record psychologist attendance from admin/appointments.php.

Registration update:
- For an existing installation, run database/migrations/2026_11_05_add_user_profile_fields.sql once in phpMyAdmin before using the updated registration form.
- New users provide their birth date, gender, and phone number during registration.
- Registration is limited to people aged 11 and over. Respondents aged 11–12 must confirm guardian accompaniment and consent before submitting screening.

Profile update:
- For an existing installation, run database/migrations/2026_11_05_add_user_profile_fields.sql first if it has not already been applied, then run database/migrations/2026_12_21_add_user_profile_photos.sql once in phpMyAdmin.
- Respondents can click their name in the sidebar to edit their registered name, birth date, gender, phone number, and email, and upload or remove a JPG, PNG, or WebP profile photo (maximum 2 MB).

Education article photos:
- For an existing installation, run database/migrations/2026_12_22_add_article_images.sql once in phpMyAdmin.
- Admins can add or replace an optional JPG, PNG, or WebP image for each education article (maximum 5 MB). Images appear in the user's education article cards.

Password recovery:
- For an existing installation, run database/migrations/2026_12_14_add_password_resets.sql once in phpMyAdmin.
- If a respondent forgets their password, an administrator must verify their identity, open Admin > Responden, select “Reset password”, and securely give the new password to the account owner.
- The reset form requires at least 8 characters and matching confirmation; it also invalidates any outstanding email-reset token. Email/SMTP is not required for this recovery flow.

Psychologist account name:
- The default psychologist account is named “Psikolog PUSPAGA”. For an existing installation, run database/migrations/2026_12_21_rename_demo_counselor.sql once in phpMyAdmin to update the default account name.

Instrument screening update:
- For an existing installation, run database/migrations/2026_11_05_add_general_screening_category.sql once in phpMyAdmin.
- For an existing installation, also run database/migrations/2026_11_17_add_screening_instruments.sql once in phpMyAdmin.
- Respondents aged 11–17 receive the 25-item SDQ self-report; respondents aged 18 and over receive DASS-21.
- SDQ domain and total scores are raw sums only; no severity category or interpretation is shown until its scoring key is confirmed.
- DASS-21 scores are calculated separately for depression, anxiety, and stress from the provided scoring sheet. Screening is not a diagnosis.
- Respondents see only a color indicator; individual scores and answers are shown only to the assigned psychologist after sharing consent. Admin screening reports show aggregate counts only.

Consultation result update:
- For an existing installation, run database/migrations/2026_11_05_add_consultation_results.sql once in phpMyAdmin.
- Psychologists can record a consultation summary after an attended scheduled session; the user can see the schedule and summary in their result page.

Consultation follow-up update:
- For an existing installation, run database/migrations/2026_11_05_add_consultation_followups.sql once in phpMyAdmin.
- Psychologists/admins can schedule, update, and cancel follow-ups for users with completed consultations. Users can see their upcoming appointments, reminders, notifications, and consultation history from “Jadwal Konsultasi Saya”.

Counseling room update:
- For an existing installation, run database/migrations/2026_11_05_add_counseling_room_privacy.sql once in phpMyAdmin.
- If the existing database has not yet been updated for appointment attendance, first run database/migrations/2026_11_04_add_appointment_attendance.sql.
- Users must consent to confidential chat and sharing screening results with their assigned psychologist before requesting a session. Screening results are supplementary information, not a diagnosis.
- Active chat messages refresh automatically in the browser. Access to messages and screening history is limited to the user and assigned psychologist; the admin session list shows service metadata only.
- Administrators can edit psychologist profiles in “Pengguna & Psikolog” and configure the official WhatsApp number in “Pengaturan Layanan”. Enter the number with its country code and digits only.
- The user sidebar's “Ruang Curhat” menu opens the internal consultation page; “Chat Admin WhatsApp” opens a direct chat with Admin PUSPAGA Kota Bekasi. The consultation page also includes a WhatsApp contact button.
- The Ruang Curhat request form displays counselor profiles from their saved names, professional titles, and bios, checks selected times against existing pending/active chats and scheduled follow-ups, and confirms submission before sending. The current schema has no counselor photo or availability-calendar fields, so the interface uses initials and reports availability for the selected time only.
- Psychologists can close a chat with a follow-up recommendation and private note. A user with a follow-up recommendation can contact the configured admin WhatsApp number. Confirmed schedules continue to be managed in “Jadwal Konsultasi Lanjutan” and appear in the user's consultation dashboard.
- `ubah_password.php` is a command-line-only recovery utility for the demo administrator and psychologist accounts. Select one allowed account with `PSYCHCARE_RESET_EMAIL` and set `PSYCHCARE_RESET_PASSWORD` in the local process environment, then run `php ubah_password.php`; do not place passwords in source files or run the utility through a browser.

The SQL file creates the screening_results and screening_answers tables used by the questionnaire. Users can review their screening responses and any consultation schedule/result shared by their psychologist on the result page.

Assumptions: config/app.php provides $pdo, require_role(), current_user(), base_url(), and e(), matching the provided PsychCare files.

Important: wording is based on the client-provided files. Confirm the Indonesian versions and scoring rules with the research supervisor before real-world use. Screening results are not diagnoses.
