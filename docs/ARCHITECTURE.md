# Architecture note

## 1. Structure

Laravel 13, PHP 8.3, MySQL 8, server-rendered Blade pages and a JSON API over the same services.

| Layer | Location | Job |
|---|---|---|
| Controllers | `Http/Controllers/Web`, `Http/Controllers/Api` | HTTP in and out. No business rules |
| Form requests | `Http/Requests` | Input validation, shared by web and API |
| Policies and scopes | `Policies`, `visibleTo()` on models | Who may see or change what |
| Services | `Services` | Business rules, transactions, locks |
| Provider adapters | `Live` | Everything that is specific to a streaming vendor |

**One visibility rule per entity.** `Course`, `Enrolment` and `LiveClass` each have a `visibleTo($user)` query scope. Lists use it directly, and the policy for a single record runs the same scope with the record id. A list and a direct URL therefore cannot disagree.

## 2. Roles

- **Administrator:** everything.
- **Lead instructor** (`courses.instructor_id`): content, all batches and all live classes of the course.
- **Batch instructor** (`batches.instructor_id`): reads the content; sees students, classes and attendance of that batch only.
- **Student:** published lessons and matching live classes of active courses with an active enrolment.

A record outside a user's reach answers **404**, not 403, with the same body as a missing record. A 403 is used when the user may see the record but not perform the action.

## 3. Database decisions

See `er-diagram.png`.

- **One active enrolment.** `active_flag` is a generated column: 1 when the status is active, otherwise NULL. The unique index on `(student_id, course_id, active_flag)` allows any number of past rows and one active row. MySQL has no partial unique index, and this gives the same result.
- **A batch must belong to the course.** Enrolments and live classes use a composite foreign key `(batch_id, course_id)`.
- **One attendance row** per student and class, by unique index.
- **Idempotent webhooks**, by unique index on `(provider, provider_event_id)`.
- **Indexes** follow the queries: classes by course, batch and start time; classes by status and start time; enrolments by batch and status; lessons by module and publish state.
- **History is not deleted.** Users are deactivated, enrolments are cancelled, and foreign keys on enrolments, classes and attendance restrict deletion.

**Transactions and locks**

| Operation | What happens together | Lock |
|---|---|---|
| Enrol, transfer, reactivate | Seat check, enrolment, history row | Batch row |
| Schedule a class | Overlap check, class, first history row | Instructor row |
| Start, complete, cancel | State check, new state, history row; on completion also the roster | Class row |
| Attendance event | Event, recalculated attendance | Class row |

## 4. Live classes

`LiveClassProvider` is the boundary: `createRoom`, `joinUrl`, `closeRoom`, `reportsAttendance`, `parseWebhook`. A new vendor needs one class and one line in `config/lms.php`. Course code does not change.

| Provider | What it does | Limits |
|---|---|---|
| `mock` | Demo room, encrypted participant ticket, signed join and leave webhooks | No audio or video. Must be off in production |
| `jitsi` | External room with an unguessable name. With a self-hosted server and a secret, a ten-minute token per participant | The public server sends no events, and a shared link works for anyone. Not tested against a self-hosted server |

**Lifecycle.** `scheduled → live → completed` or `scheduled → cancelled`. The last two are final. Administrators, the lead instructor, the batch instructor and the instructor of the class can change the state. A class can start 15 minutes early. Every change is stored with author, time and reason.

**Joining.** The page contains no room URL. The student sends `POST /join`; the server checks the enrolment and the current state, and only then returns a participant URL. Late joins are accepted while the class is live, up to 30 minutes after its planned end, and are marked late after 10 minutes. A scheduled command closes forgotten classes.

**Attendance.** It is based on provider webhooks. Events are stored in an append-only table, and the attendance row is always recalculated from all of them, so late, repeated or unordered delivery gives the same result.

- Duration is the union of connection intervals inside the class window.
- Present means connected for at least 60% of the class; less is partial.
- Opening the link alone is stored as `unverified` and never counts as attended.
- Staff can correct a value with a reason. The measured value is kept.

## 5. Required scenarios

1. **Course B link opened by a Course A student.** Page, API, download and join all answer 404, and nothing is recorded.
2. **Batch transfer.** Course access and progress do not change. Upcoming classes follow the new batch at once, because they are queried from the current batch. Attendance rows keep the batch of that time. The roster is written when a class is completed, so classes that the old batch holds later do not count against the student.
3. **Cancellation shortly before start.** The join button disappears, and a join request from an old page is refused with `class_cancelled`. The class stays under "Past and cancelled" with its reason.
4. **Late join, disconnect, rejoin.** One attendance row, several events. Joining at minute 15, leaving at 25, returning from 30 to 60 gives 40 minutes, two joins, late. *Can be verified with provider events:* when an account was connected. *Cannot be verified without them:* that the student entered the room at all, or for how long. *Cannot be verified even with them:* that the person was watching. If a leave event is missing, the time is closed at the end of the class and marked as estimated.
5. **12 lessons, 2 unpublished, 5 completed.** Progress is completed published lessons divided by published lessons: 5 / 10 = 50%. It is calculated on read. A completed lesson that is unpublished later leaves both sides of the fraction and returns when it is published again. With no published lessons the result is "No published lessons yet", neither 0% nor 100%.

**Enrolment states.** Inactive is a pause: no access, can be made active again. Cancelled is final: a returning student gets a new enrolment. Progress and attendance are kept in both cases.

## 6. Trade-offs and known gaps

- Progress and attendance rates are calculated on read. This is always correct and uses a fixed number of queries, but very large reports would need summary tables.
- Webhooks of one class are processed one at a time. This is simple and safe; a class with thousands of students would need a queue.
- Blade instead of a single-page app: less code and no build step, but most pages need a reload to show changes.
- A join link that was already issued stays valid at the vendor until it expires, even if the student is removed during the class.
- Not included: password reset, email notifications, recurring classes, in-app video, an audit log for content changes.

## 7. Before production

1. Integrate a real provider with webhooks (for example Zoom, 100ms or a self-hosted Jitsi with event forwarding), and turn off the mock.
2. Process webhooks through a queue with retries and monitoring.
3. Add password reset, two-factor sign-in for staff, and reminder emails.
4. Store files in object storage with virus scanning.
5. Run the scheduler, HTTPS, secure cookies, backups and error tracking; run tests in CI.
