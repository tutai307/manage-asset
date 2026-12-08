# ADR-0009 — Teachers get rights per class through duties

- **Status:** Accepted
- **Date:** 2026-12-07
- **Deciders:** delivery lead, customer (discovery Session 25)

## Context

Today a class has one owner (`classrooms.teacher_id`), teachers create their own classes, and the
admin sees everything. The school needs leadership to assign teachers to classes, several English
teachers per class, and a homeroom teacher who may only view the class (AM-043).

## Decision

1. Account roles stay `admin`, `teacher`, `student`. `admin` is labelled "School leader /
   Administrator".
2. A new table `classroom_staff (classroom_id, user_id, duty, timestamps)`, unique on
   `(classroom_id, user_id, duty)`, with `duty` from `App\Enums\ClassDuty`: `english_teacher`,
   `homeroom`. At most one `homeroom` per class (enforced in the assigning action).
3. Rights in a class come from duties, never from the account role alone. `ClassroomPolicy` gets
   explicit abilities — `view`, `viewProgress`, `teach` (unit, assignments, marking),
   `manageStudents`, `readStudentWork` — each resolved from the user's duties in that class, with
   the admin allowed everything except where the customer decides otherwise. `AssignmentPolicy`,
   the conversation and attempt policies and `Classroom::visibleTo()` use these abilities.
4. Migration: create the table and copy every `teacher_id` as `english_teacher`; a second
   migration drops `teacher_id`, which nothing reads any more.
5. Content rights (exercises, AI drafts) stay with the `teacher` role, because content is shared
   across classes; a homeroom-only teacher is still a `teacher` account, so authoring is limited by
   showing it only to users who hold at least one `english_teacher` duty.

## Options considered

**A. Duties per class (chosen).** One person can hold different duties in different classes.
**B. A new account role `homeroom`.** Simple, but wrong as soon as an English teacher is also a
homeroom teacher elsewhere. Rejected.

## Consequences

- Every policy test that relies on `teacher_id` must move to duties; each cell of the AM-043
  table gets a test.
- Teachers lose the "create class" button; existing classes keep working for their owners.
