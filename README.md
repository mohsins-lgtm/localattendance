# Login Attendance (local_loginattendance)

A Moodle local plugin that records attendance the moment a student logs in. Each login stores the **date, time, IP address and session ID**. Teachers see these records in a report inside their course.

Target: Moodle 4.0 and later (`$plugin->requires = 2022041900`).

## What it does

1. **Capture:** Moodle fires a `\core\event\user_loggedin` event after every successful login. The observer in `classes/observer.php` writes one row to `local_loginattendance`.
2. **Report:** Teachers open **Course → Login attendance**. The report shows:
   - a **summary per student** (days present, total logins, last login), and
   - a **daily register** (date, student, first login, last login, number of logins that day, IP).
3. **Access:** Only users with the `local/loginattendance:viewreport` capability can open the report. By default this is given to editing teachers, non-editing teachers and managers, in course context.

## Files

| File | Purpose |
|---|---|
| `version.php` | Plugin metadata |
| `db/install.xml` | Creates the `local_loginattendance` table |
| `db/events.php` | Subscribes the observer to `user_loggedin` |
| `db/access.php` | Defines the report capability and its default roles |
| `classes/observer.php` | Writes the login record; errors are logged, never shown to the user, so login is never blocked |
| `classes/privacy/provider.php` | Privacy API: data export and deletion for data-subject requests |
| `lib.php` | Adds the "Login attendance" link to course navigation |
| `report.php` | Teacher report with date filter |
| `lang/en/local_loginattendance.php` | English strings |

## Installation

1. Copy the `local_loginattendance` folder into your Moodle directory as `local/loginattendance/`.
2. Run the upgrade, either by visiting **Site administration → Notifications** or from the command line:
   ```bash
   php admin/cli/upgrade.php
   ```
3. Purge caches: **Site administration → Development → Purge all caches**.
4. Open any course as a teacher and select **Login attendance** in the course navigation.

## Limitations and decisions to review

- **Login is not the same as class attendance.** This plugin records when a student logs in to Moodle, not whether they took part in a lesson. If you need lesson-level attendance, consider Moodle's core Attendance module (mod_attendance) alongside this plugin.
- **Logins are site-wide.** A student logs in once for the whole site, so any teacher who sees the student in one of their courses sees that login. The report lists only students who hold the Student role in the course context.
- **Each login creates a row.** A student who logs in three times in a day has three rows. The report groups them into one register line per day.
- **Recording is always on.** Every login is stored, including teachers' and managers' logins. Filter by role if you want to store student logins only.
- **Data retention is not automated.** Old rows stay until deleted. Consider a scheduled cleanup (for example, after one academic year) that matches your institution's retention policy.

## Privacy and compliance

The plugin stores personal data (user ID, login time, IP address and session ID). Before using it with real students:

- **Tell students** through your privacy notice that login times and IP addresses are recorded and shown to teachers.
- **Check the legal basis** under the rules that apply to you. In India this is the Digital Personal Data Protection Act, 2023. If you have EU users, check GDPR. Confirm the details with your data protection officer or legal team, as I have not verified the current requirements.
- The plugin implements Moodle's **Privacy API** (export and deletion of a user's login records), so it works with Moodle's built-in data request tools.
- Accessibility: the report uses standard Moodle tables and form controls, so it inherits Moodle's accessibility features (WCAG 2.1 AA target). I have not audited it.

## Testing status

I wrote this plugin with Moodle's standard APIs (XMLDB schema, event observers, the Privacy API and `html_table`). **It has not been run on a live Moodle site.** Before deploying:

1. Install on a test site (Moodle 4.x) and confirm that the upgrade completes without errors.
2. Log in as a student, then check that a row appears in `local_loginattendance`.
3. Log in as a teacher of a course, open the report and confirm that the student's login appears with the correct date, time and IP.
4. Log in as a student who is not in the course, and confirm that they do not appear in the report.
5. Run **Site administration → Users → Privacy and policies → Data requests** to test export and deletion.
6. Run the Moodle Plugin Checker (`local/codechecker` / `moodle-plugin-ci`) to validate coding style.

## Uninstall

Go to **Site administration → Plugins → Plugins overview**, select **Login attendance** and choose **Uninstall**. Moodle drops the `local_loginattendance` table and removes its records.
