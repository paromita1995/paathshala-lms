# Walkthrough

Screenshots of the seeded demo data. The exact steps are in the [README](../README.md#demonstrate-each-workflow).

## Setup and administration

Sign in. The demo accounts are shown only when `LMS_SHOW_DEMO_ACCOUNTS` is on.

![login](screenshots/01-login.png)

Administrator dashboard: counts, active courses and the next classes.

![admin dashboard](screenshots/02-admin-dashboard.png)

Course page: modules, lessons with publish state, batches, students with progress and attendance.

![admin course](screenshots/03-admin-course.png)

New lesson. The fields follow the lesson type.

![lesson form](screenshots/04-lesson-form.png)

Enrolments with search and filters. Kabir is paused.

![enrolments](screenshots/05-enrolments.png)

Users with search, role filter and pagination.

![users](screenshots/07-users.png)

## Student: lessons and progress

Student dashboard. API Design has no published lessons, so it shows no percentage.

![student dashboard](screenshots/08-student-dashboard.png)

**Scenario 5.** 12 lessons, 2 unpublished, 5 completed: 50% (5 of 10). The unpublished lessons are not listed.

![student course](screenshots/09-student-course.png)

A lesson with its completed state.

![lesson](screenshots/11-lesson.png)

**Scenario 1.** The same student opens `/courses/2` by changing the URL: 404.

![course b blocked](screenshots/10-course-b-blocked.png)

## Live class and attendance

The class is live, so the join button is available.

![student live class](screenshots/12-student-live-class.png)

The mock room. It is labelled as a mock and sends signed webhooks.

![mock room](screenshots/13-mock-room.png)

**Scenario 4.** The student disconnected and rejoined: one row, two joins.

![instructor live attendance](screenshots/14-instructor-live-attendance.png)

A completed class. Rahul joined late and rejoined: 37 minutes. Kabir only opened the link: unverified. Demo Student 2 has no leave event: estimated.

![completed class attendance](screenshots/17-completed-class-attendance.png)

A class with the Jitsi adapter. The page says that attendance cannot be verified.

![jitsi class](screenshots/22-jitsi-class.png)

## Cancellation, transfer and restricted access

**Scenario 3.** The instructor cancels and gives a reason.

![cancel dialog](screenshots/15-cancel-dialog.png)

The student sees the reason and has no join button. The class stays in the history.

![student cancelled class](screenshots/16-student-cancelled-class.png)

**Scenario 2.** Meera was moved from Morning to Evening.

![enrolment transfer history](screenshots/06-enrolment-transfer-history.png)

Her attendance in the Morning class is still there.

![transferred student history](screenshots/20-transferred-student-history.png)

A batch instructor sees only the Evening batch and its students, and cannot edit content.

![batch instructor course](screenshots/21-batch-instructor-course.png)

Server-side validation when a class is scheduled.

![schedule validation](screenshots/18-schedule-validation.png)

## Mobile

Dashboard on a phone.

<img src="screenshots/23-mobile-dashboard.png" alt="mobile dashboard" width="320">

Course on a phone.

<img src="screenshots/24-mobile-course.png" alt="mobile course" width="320">
