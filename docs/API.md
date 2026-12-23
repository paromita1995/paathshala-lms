# API

Base URL: `http://localhost:8000/api/v1`. Send `Accept: application/json`.

**Authentication.** `POST /auth/login` returns a token that is valid for 12 hours. Send it as `Authorization: Bearer <token>`. Webhooks are authenticated by signature instead.

**Times** are UTC in responses. In requests, send an offset (`2027-01-11T10:00:00+05:30`). A time without an offset is read in the user's time zone.

**Lists** are paginated: `?page=2`, with `links` and `meta` in the response.

## Errors

| Status | Meaning | Body |
|---|---|---|
| 401 | No or invalid token, or invalid webhook signature | `message` |
| 403 | The role does not allow this action | `message` |
| 404 | Does not exist, or is outside the user's courses. The body is the same | `{"message":"Not found."}` |
| 409 | A business rule refuses it | `message`, `code` |
| 422 | Invalid input | `message`, usually `errors` per field |
| 429 | Too many requests | `message` |

Codes: `already_enrolled`, `enrolment_inactive`, `enrolment_not_active`, `course_archived`, `batch_full`, `same_batch`, `invalid_transition`, `class_not_started`, `class_cancelled`, `class_ended`, `class_not_completed`, `class_not_editable`, `too_early`, `class_expired`, `instructor_busy`. With status 422: `instructor_not_assigned`, `wrong_batch`, `not_a_student`.

## Endpoints

"Staff" means an administrator, or an instructor who is assigned to that course or batch.

| Method and path | Who | Purpose |
|---|---|---|
| POST `/auth/login` | Everyone | Get a token. 5 attempts per minute |
| POST `/auth/logout` | Signed in | Delete the current token |
| GET `/me`, GET `/dashboard` | Signed in | Profile; counts and next classes for the role |
| GET `/courses?q=&status=` | Signed in | Own courses. Administrators see all |
| GET `/courses/{id}` | Can see the course | Outline. Students get published lessons only |
| POST `/courses`, PUT `/courses/{id}` | Administrator | `code`, `title`, `description`, `status`, `instructor_id` |
| POST `/courses/{id}/batches`, PUT `/batches/{id}` | Administrator | `name`, `instructor_id`, `starts_on`, `ends_on`, `capacity` |
| GET `/courses/{id}/students?q=&batch_id=` | Staff | Students with progress and attendance |
| POST `/courses/{id}/modules` | Administrator, lead instructor | `title`, `position` |
| POST `/modules/{id}/lessons`, PUT `/lessons/{id}` | Administrator, lead instructor | `title`, `type`, `body`, `external_url`, `file`, `position`, `is_published` |
| GET `/lessons/{id}`, GET `/lessons/{id}/download` | Can see the lesson | Content; file |
| PUT, DELETE `/lessons/{id}/completion` | Student | Complete or undo. Returns the progress |
| GET `/my/progress` | Student | Own progress and attendance |
| GET `/enrolments`, GET `/enrolments/{id}` | Signed in | Students: own. Instructors: assigned |
| POST `/enrolments` | Administrator | `student_id`, `course_id`, `batch_id` |
| POST `/enrolments/{id}/transfer` | Administrator | `batch_id`, `reason` |
| POST `/enrolments/{id}/status` | Administrator | `status`, `reason` |
| GET `/live-classes?when=upcoming\|past` | Signed in | Own classes |
| GET `/live-classes/{id}` | Can see the class | Details, `can_join`, recording |
| POST `/courses/{id}/live-classes`, PUT `/live-classes/{id}` | Staff | `title`, `description`, `batch_id`, `instructor_id`, `starts_at`, `ends_at`, `provider` (only when creating) |
| POST `/live-classes/{id}/start`, `/complete`, `/cancel` | Staff | Change the state. Cancel needs `reason` |
| POST `/live-classes/{id}/join` | Can see the class | Returns `join_url` while the class is live |
| PUT `/live-classes/{id}/recording` | Staff | `recording_url` |
| GET `/live-classes/{id}/attendance` | Staff | Attendance rows |
| PUT `/attendances/{id}/override` | Staff | `status`, `note`. An empty status removes the correction |
| GET, POST `/users`, PUT `/users/{id}` | Administrator | Manage accounts |
| POST `/webhooks/live/{provider}` | Provider | Join and leave events |

## Examples

**Log in**

```http
POST /auth/login
{"email": "ananya@lms.test", "password": "Password123"}

200
{"token": "1|…", "expires_at": "…", "user": {"id": 4, "name": "Ananya Das", "role": "student", …}}
```

**Enrol a student twice**

```http
POST /enrolments
{"student_id": 4, "course_id": 1, "batch_id": 1}

409
{"message": "This student is already enrolled in this course.", "code": "already_enrolled"}
```

**Complete a lesson**

```http
PUT /lessons/1/completion

200
{"progress": {"completed_lessons": 5, "published_lessons": 10, "percent": 50}}
```

**Join a cancelled class**

```http
POST /live-classes/3/join

409
{"message": "This class was cancelled.", "code": "class_cancelled"}
```

**Mock provider webhook.** `X-Mock-Signature` is the hex HMAC-SHA256 of `timestamp.body` with `LIVE_MOCK_WEBHOOK_SECRET`. A timestamp more than five minutes off is refused.

```http
POST /webhooks/live/mock
X-Mock-Timestamp: 1798000000
X-Mock-Signature: 5d1c…
{"events": [{"id": "evt-1", "type": "participant.joined", "room_id": "mock_…",
  "participant": {"external_id": 4, "connection_id": "c1"}, "occurred_at": "2026-12-23T05:00:00Z"}]}

202
{"stored": 1, "duplicate": 0, "ignored": 0}
```
