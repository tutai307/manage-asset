# Discovery log

Append-only record of what the customer told us, when. **Never edit or delete an entry** — if
something turns out to be wrong, append a new entry that corrects it. This log is how we tell the
difference between "the customer said so" and "we assumed so", which is the difference that matters
when a requirement is disputed three sprints later.

One entry per session, newest at the bottom.

---

## Template

```markdown
## YYYY-MM-DD — Session N: <topic>

**Asked about:** the questions put to the customer
**Learned:**
- fact, in the customer's own words where possible
- fact
**Decided:** decisions that came out of this, and who made them
**Artefacts received:** files, photos, form templates — with where they are stored
**Open:** questions asked but not answered
**Assumptions made:** anything we filled in ourselves, and whether the customer was told
**Backlog impact:** items created, changed or parked
```

---

## 2026-07-29 — Session 0: project setup

**Asked about:** nothing yet — this entry records the starting state, not a customer conversation.

**Decided (by the delivery team, confirmed by the customer):**
- Laravel 12.64 on PHP 8.2, Blade + Livewire 4 + Tailwind 4, PHPUnit 11 — see
  [ADR-0002](../architecture/adr/0002-blade-livewire-over-inertia.md)
- Delivery follows Agile/Scrum with 1-week sprints; the customer is the sole stakeholder and
  talks to a single agent
- All repository documentation is written in English; conversation with the customer is Vietnamese

**Open — nothing about the problem domain is known yet.**

---

## 2026-07-29 → 07-30 — Sessions 1–3: the original topic (parked)

The first request was a different product for the same competition. It was replaced in Session 4
and is not part of ENGLISH BUDDY. The facts that still apply:

- The project is a **"sản phẩm sáng tạo" (creative/innovation) competition entry**. The real
  audience is the **jury**, so novelty and a visible, measured result matter more than
  administrative completeness.
- The full record of those sessions is in git history (commit `0d4c3a0`), should the topic ever
  return.

---

## 2026-09-17 — Session 4: topic change

**Learned — stated by the customer:**
- The competition topic has been **changed**. The new request: a **website that supports students
  learning bilingually (học song ngữ)**.
- The requesting teacher has **no clear requirements** and is relying on the customer to define the
  product.
- The customer has no product idea yet and asked for a proposed set of basic features for a
  competition entry, and whether AI should be used.

**Decided:** nothing yet. The electricity/AC direction (Sessions 1–3) is **parked, not deleted** —
it is kept in this log in case the topic change is reversed. `vision.md` still describes the old
topic and must be rewritten once the new direction is confirmed.

**Proposed by the delivery lead (awaiting the customer's decision):**
- One coherent pipeline rather than a feature list: teacher uploads a lesson → AI drafts a bilingual
  pack (subject glossary, scaffolded reading, quiz) → **teacher reviews and approves** → students
  learn with language support that fades over time → teacher dashboard shows which terms the class
  struggles with.
- AI is used where it does something a static site cannot, always with a teacher approval step
  before AI-generated content reaches students.

**Open (blocking):**
- Which competition, its rules and judging criteria; whether AI use is mandatory; submission date
  (previously November 2026 — still valid?).
- What "song ngữ" means at this school: teaching subjects (Maths, Physics…) in English, or learning
  English itself? Which subjects and grades?
- Students' devices and internet access at school.
- Whether to keep this repository (named `manage-asset`) or start a new one.

**Assumptions made:** none binding.

**Backlog impact:** none — the old direction is parked and the new one is not yet defined.

---

## 2026-09-17 — Session 5: new topic confirmed

**Learned — confirmed by the customer:**
1. The teacher's request, in the customer's words: software that helps students "học song ngữ bằng
   tiếng Anh bằng các câu lệnh cơ bản giao tiếp" — learning bilingually through **basic
   communicative English sentences/phrases**.
2. **Same competition** as before. **AI is expected** — it is there to raise the creativity score.
3. **Subject: English** (the English subject itself, not other subjects taught in English).
   → This corrects the Session 4 proposal, which assumed subject terminology (Maths, Physics…).
4. **Device: computer by default**, usable at school or at home; no restriction.
5. The customer **accepted the proposed direction** (teacher-approved, AI-drafted learning content
   with fading Vietnamese support and a teacher dashboard), now adapted to communicative English.

**Decided:**
- The electricity/AC topic (Sessions 1–3) is **parked**. `vision.md` rewritten for the new topic.
- The central AI feature becomes **role-play conversation practice** in everyday situations, since
  the goal is communication, not vocabulary lists.

**Open:**
- Exact submission date (previously "November 2026").
- Grade(s) and textbook in use (e.g. Global Success 10/11/12?) — decides the topic list.
- Meaning of "câu lệnh": everyday communicative sentences in general, or specifically classroom
  language/instructions? Delivery lead's reading: communicative sentence patterns.
- Who pays for AI API usage, and the budget.
- How many students/classes can join a trial, and whether the teacher will run a pre/post test.

**Assumptions made:** none binding.

**Backlog impact:** vision rewritten; epics to be drafted once grade/textbook and deadline are known.

---

## 2026-09-17 — Session 6: level, content, AI key, trial

**Learned — confirmed by the customer:**
1. **Deadline: as soon as possible.** No exact date given; plan for the shortest path to a usable
   product and a trial.
2. **Students are THCS (lower secondary, grades 6–9)**, not THPT. No specific textbook — the product
   builds **its own set of communication topics** aimed at improving everyday communication.
   ⚠️ Conflicts with Session 2 ("THPT Đông Mai"). Asked the customer to clarify; building for THCS
   level (roughly CEFR A1–A2) as instructed.
3. Confirmed reading of "câu lệnh cơ bản giao tiếp": **everyday communicative sentences**, not
   classroom instructions.
4. **AI: the customer provides an OpenRouter API key**, placed in `.env`. Cost is the customer's
   concern, not the delivery team's.
5. **The teacher agrees to a trial with 1–2 classes and a pre/post test.**

**Decided:**
- Backlog drafted (AM-E01..E06) and sprint 1 proposed — see `backlog.md` and `docs/sprints/sprint-01/`.
- The key is entered by the customer into `.env` (git-ignored); it is never pasted into chat,
  committed, or written into any doc.

**Assumptions made (flagged to customer):**
- Starter list of 12 THCS topics, drafted by the delivery team; teacher to review.
- Teacher creates student accounts (no public self-registration) — protects minors' data.

**Backlog impact:** AM-E01..E06, AM-001..AM-013, AM-T01..T02 created.

---

## 2026-09-18 — Session 7: mixed-language screens

**Learned:** the customer found the interface hard to use because English and Vietnamese were mixed
on the same screen, and asked for a proper multi-language mode (English and Vietnamese).

**Decided:** AM-014 added to sprint 1 — a VI/EN switch for the whole interface, remembered per
account. English and Vietnamese sentence pairs remain in both modes because they are the learning
content, not interface text.

**Backlog impact:** AM-014 created (3 SP), added to sprint 1.

---

## 2026-09-20 — Session 8: navigation and visual design

**Learned:** the customer found the product too plain, with no clear menu, and then judged the
first redesign "too gradient-heavy" and asked for UI/UX guidance to be applied properly.

**Decided:**
- AM-015 added to sprint 1: role-based dashboard, sidebar navigation, conversation history.
- Visual direction: one accent colour (steel blue), flat bordered surfaces, no gradients, semantic
  colour reserved for state, emoji used only as topic identity.
- The customer also asked for more features; a proposal list was given, nothing built yet.

**Open:** which of the proposed features to build after sprint 1.

**Backlog impact:** AM-015 created (5 SP).

---

## 2026-09-20 — Session 9: feature order approved

**Learned:** the customer approved the proposed order — voice practice, AI feedback, pre/post test,
teacher statistics — with "ok làm đi".

**Decided:** sprint 2 opened with AM-006, AM-007, AM-008 (hint added because it shares the screen
and the same AI client). AM-013 and AM-012 follow once the customer has seen these.

**Assumptions made:** hints are not stored, so they do not appear in teacher statistics yet; flagged
on AM-008.

**Backlog impact:** AM-006, AM-007, AM-008 detailed and built; AM-T02 closed inside AM-006.

---

## 2026-09-21 — Session 10: API key supplied

**Learned:** the customer put the OpenRouter key in `.env`.

**Decided:** ADR-0003 accepted with `anthropic/claude-haiku-4.5` after a measured comparison of
three models; `google/gemini-2.5-flash` recorded as the fallback.

**Backlog impact:** AM-T01 done. AM-005, AM-007, AM-008 verified against the live API.

---

## 2026-09-22 — Session 11: follow the Global Success books, grades 6-9

**Learned — from the customer:**
1. The product must cover **grades 6, 7, 8 and 9**, not one grade.
2. It must follow the **Tiếng Anh Global Success** books: practice for the **four skills** per unit,
   plus **review / practice tests / exams by unit and by term**.
3. Each grade gets its own content: a student sees the lessons of their own grade.
4. The customer asked the delivery team to fetch the book material from the internet.

**Decided:**
- ADR-0005: store the **syllabus structure only**; never copy text, exercises or audio from the
  books. All practice content is generated fresh and teacher-approved. This was put to the customer
  as a legal and competition-credibility matter.
- Unit titles for all four grades were looked up from public references and seeded (48 units).
  ⚠️ The teacher must still check them against the printed books.
- Phase 1 built now: syllabus browsing per grade, one-click AI drafting of a lesson pack per unit,
  teacher publish/unpublish.

**Open:** the four-skills practice and the test/exam engine are large; scope and order to be agreed
with the customer.

**Backlog impact:** AM-016 and AM-017 created and built; AM-E07 (four skills) and AM-E08
(tests and exams) created as epics to be broken down.

---

## 2026-09-23 — Session 12: "why is there no four-skills practice, and why is AI writing it?"

**Learned — the customer pushed back on two things:**
1. The four skills had been *listed* in the backlog, not built. Fair: only speaking (role-play) and
   a little listening (text-to-speech) existed.
2. "AI gen hộ" is not the same as following the book.

**Decided:**
- The delivery lead accepted both points. Content alignment is now anchored on **AM-022**: each unit
  holds the **vocabulary list and grammar point** that the class is learning, typed or approved by
  the teacher (AI may suggest a starting list, but `focus_approved` is only set when the teacher
  saves). Exercise generation is **refused** while that list is empty.
- Reading, listening and writing practice built this session, each restricted to the unit word list
  and marked automatically (writing is marked by the AI).
- ADR-0005 stands: the structure and the word list come from the teacher and public references; no
  textbook text, exercise or audio is copied.

**Backlog impact:** AM-022 created and built; AM-018, AM-019, AM-020 built. Sprint 3 opened.

---

## 2026-09-23 — Session 13: stop making teachers generate content

**Learned:** the customer asked for a **full seeder of lesson content for every grade**, with
teachers editing the parts they want — generating unit by unit with AI costs their time and effort.

**Decided (AM-023):**
- Content is drafted **once, by us**, with two commands, and the output is committed as seed data.
  A new installation gets 48 units of vocabulary and 144 exercises without any AI call.
- Seeders are non-destructive: a teachers approved word list or edited exercise is never
  overwritten on re-seed.
- Teachers can edit every part of an exercise in the UI, and generation remains available for extra
  material.

**Backlog impact:** AM-023 created and built; AM-009 closed (covered by AM-017).

---

## 2026-10-21 — Session 14: school level settled

**Learned — confirmed by the customer:** the product is for **THCS, grades 6–9**. This resolves the
conflict between Session 2 ("THPT Đông Mai") and Session 6. The school's name is not recorded until
the customer gives it.

**Decided:** `vision.md`, `CLAUDE.md` and the README describe THCS 6–9 only.

**Backlog impact:** none.

---

## 2026-10-21 — Session 15: hosting and budget

**Learned — from the customer:**
- The app is hosted on **Railway**.
- The total budget for the entry is **5,000,000 VND**, covering research, development, hosting, the
  domain and AI usage.

**Decided:** a funding notice for the school was drafted with this split: research 600,000 ·
development and testing 1,200,000 · Railway 12 months 1,700,000 · `.vn` domain 500,000 ·
OpenRouter credit 1,000,000. The document itself is customer material and lives in the gitignored
`docs/customer-data/`.

**Open:** the AI credit covers roughly two months of a two-class trial; who tops it up after that.

**Backlog impact:** none.

---

## 2026-10-21 — Session 16: cartoon companions and a video-call role-play

**Learned — from the customer:** the speaker buttons were silent on their machine (AM-B01, fixed
with an in-page voice, ADR-0006). They then asked for the AI role-play to feel like a video call
with a fun cartoon character that each student chooses.

**Decided — confirmed by the customer:**
- Four original characters: **Miu** (cheerful cat), **Robo** (clumsy funny robot), **Dino** (silly
  dinosaur), **Oli** (calm, wise owl who speaks like a patient teacher). No licensed characters.
- Each character has **one voice of its own**; there is no separate voice picker.
- The character's **personality shapes the AI's tone**, but it still plays the scenario's role at
  A1–A2. Only the character's name and personality are added to the prompt; no student data.
- A student **chooses once** and the app remembers it; the choice can be changed before each call.
- The call is **hands-free**: when the character finishes speaking the microphone opens, and what
  the student says is sent when they stop. Pause, hint and a typing fallback remain.
- The character's line is shown as a **subtitle that the student can hide**; the transcript stays
  available.

**Backlog impact:** AM-024 (choose a companion) and AM-025 (video-call role-play) created.

---

## 2026-10-25 — Session 17: teachers set specific work

**Learned — from the customer:** setting work for students was hard to follow and relied too much
on AI drafts, whose exercises were often not sensible. Teachers want to set specific work, for
example by uploading a photo or file of a test and having the system turn it into exercises.

**Decided — confirmed by the customer:**
- Uploads accept **only tests the teacher or school wrote**, never pages from the Global Success
  books (ADR-0005 stands). The teacher confirms this, and that the test has no student details.
- Work is **assigned per class, with an optional due date**, and the teacher sees who has done it.
  Open unit practice stays available to the whole grade.
- Uploads are **photos and PDFs**; Word files later if needed.
- New question types: **put words in order, rewrite a sentence, matching, pronunciation/stress**.
- Teachers can also **write an exercise themselves**; AI drafting stays as one option.

**Backlog impact:** AM-026 to AM-029 created; design in ADR-0007.

---

## 2026-10-25 — Session 18: one AI button, no drafts, cuter companions

**Learned — from the customer:** the "Draft" badge and the "Create practice" plus "New exercise"
pair on each skill were confusing; AI-made work should be one button and deletable. Speaking in a
unit should be AI-made situations practised with the companions. The companions should look
cuter (chibi, 3D-like). During a call the student's own words should not appear as a subtitle,
because it breaks the one-to-one feel; only the companion has subtitles.

**Decided — confirmed by the customer:**
- One "Create with AI" button per skill. What the AI makes belongs to the teacher and reaches
  students **only when assigned** — assigning is the review step required by rule 8, so there is
  no draft badge or publish button for exercises.
- A teacher deletes their own exercises (and old unreviewed drafts), unless a student has already
  handed one in; then they remove the assignment instead.
- AI speaking lessons are opened to the whole grade with one "Open to students" button, and are
  called straight from the unit's Speaking card.

**Backlog impact:** AM-025, AM-027 and AM-028 refined; ADR-0007 amended.

---

## 2026-11-08 — Session 19: passwords and separate sign-in pages

**Learned — from the customer:** students should be able to change their own password, an
administrator should be able to change a teacher's, and students should sign in on a different
page from teachers and administrators.

**Decided — confirmed by the customer:** the three requests above. The details are recorded as
`@assumption` on each story.

**Backlog impact:** AM-030, AM-031 and AM-032 created.

---

## 2026-11-08 — Session 20: public user guide and landing page

**Learned — from the customer:** they want documentation on how to use the software, available as a
public address inside the site itself, and a landing page that introduces the software.

**Decided — confirmed by the customer:** the two requests above.

**Assumptions made:** the landing page takes `/` and the dashboard moves to `/dashboard`; the guide
is at `/guide`; both are bilingual and need no account. The customer was told.

**Backlog impact:** AM-033 and AM-034 created under new epic AM-E09.

---

## 2026-12-05 — Session 21: remove the user guide

**Decision:** the customer asked to delete the user guide. The `/guide` page, its Vietnamese and
English text, and its links from the landing page, the sign-in pages and the app menu are removed.
The landing page stays.

**Backlog impact:** AM-034 marked Removed.

---

## 2026-12-06 — Session 22: two interfaces, one per role

**Learned — from the customer:** the whole interface should be redesigned. The student side should
feel lively, and the teacher and administrator side should look like professional software: clear,
with no icon that does not earn its place. Neither side may look machine-generated ("vibe-coded").
This replaces the single visual direction of Session 8 for the student side; the Session 8 lesson
("too gradient-heavy") still holds for both sides.

**Decided — confirmed by the customer:**
- Students: solid colour blocks plus the existing companion characters. Each skill has one fixed
  colour, buttons are thick and press down, the companion appears on the home page and on results,
  and the learning streak is shown.
- Teachers and administrators: neutral surfaces, one accent colour, dense and clear layouts, icons
  only in the navigation.
- The interface follows the **role**, not the page: a teacher sees the professional interface even
  on the learning pages.
- Delivered in rounds the customer reviews: design system and shells with the student home page,
  then student screens, then teacher and administrator screens, then public and sign-in pages.

**Assumptions made:** no gradients, glass effects, or decorative emoji on either side. Points or
stars were mentioned in the option the customer chose, but the app stores no points and the rule
for earning them is a business rule, so none are shown until the customer decides it.

**Backlog impact:** AM-036 and AM-037 created under new epic AM-E10.

---

## 2026-12-06 — Session 23: one companion for the whole journey, levels, instant voice

**Learned — from the customer:**
- The student should choose one of the four AI companions to accompany them through the whole
  learning journey, and be able to switch to another one.
- The chosen companion's voice must be the voice of every word and sound in the app, new words
  included.
- The companion should behave differently at four student levels, from weak to strong.
- Loading the companions' voices is far too slow; sound must play smoothly and at once.

**Diagnosis shared with the customer:** each companion voice ran inside the student's browser and
downloaded about 60 MB on first use, then made every sentence on the student's own computer; word
buttons used another, fixed voice.

**Decided — confirmed by the customer:**
- The **student chooses their own level**; four levels named plainly: Cơ bản, Trung bình, Khá, Giỏi
  (Basic, Average, Good, Excellent).
- A level changes **speech speed, sentence length and difficulty, Vietnamese support and how
  mistakes are corrected** (all four offered aspects).
- Speech is **made on the server and cached** (free, same voices), not by a paid voice service.

**Assumptions made (told to the customer):** the student chooses the companion on the first visit
and can change it from the account menu; staff pages use a default voice; students who already had
a companion keep it and only pick a level; the three Vietnamese-support buttons on topic pages stay
and only their starting position follows the level.

**Backlog impact:** AM-038, AM-039, AM-040 and AM-041 created under new epic AM-E11.
[ADR-0008](../architecture/adr/0008-server-side-speech.md) supersedes ADR-0006.

---

## 2026-12-06 — Session 24: the home page follows the school programme

**Learned — from the customer:** the student home page should follow progress through the Global
Success programme; the conversation topics are only extra practice. It should show how far the
student is in the programme, suggest what to study today, and show assigned work.

**Decided — confirmed by the customer:**
- The unit being studied is **set by the teacher for the class**; without one, it is the first unit
  the student has not finished.
- A unit is **finished** when the student knows at least 80% of its words in the flashcards **and**
  reaches at least 2 stars in its vocabulary quiz. Skill exercises do not count towards it.

**Assumptions made:** today's plan has at most three tasks (words or quiz, the unit's open
exercises, speaking on the unit's topic); a student ahead of the class is offered the next unit.

**Backlog impact:** AM-042 created under AM-E07.

---

## 2026-12-07 — Session 25: teachers assigned to classes, homeroom teachers

**Learned — from the customer:** teachers must be assigned to classes and managed by the school
leadership (BGH) or the administrator. A class also has a homeroom teacher (GVCN); when the
homeroom teacher does not teach English, they may only view the students and their learning in
that class.

**Decided — confirmed by the customer:**
- School leadership and administrator are **one role** (the existing admin role, renamed).
- **Only the class's English teacher** adds students and resets student passwords (answer as given;
  see open question below).
- A homeroom teacher who does not teach English sees **programme progress** and **exercise scores and
  assignments** only — not AI conversations, not written answers.
- A class may have **several English teachers** with equal rights.

**Assumptions made:** a duty is per class, so one person can be English teacher of one class and
homeroom teacher of another; English teacher rights win when both duties are held in one class; one
homeroom teacher per class; teachers stop creating classes; existing class owners become the class's
English teacher.

**Follow-up, same day:** the school leader keeps adding students and resetting their passwords;
who may read AI conversations stays as it is today (only the student).

**Backlog impact:** AM-043, AM-044 and AM-045 created under new epic AM-E12.
[ADR-0009](../architecture/adr/0009-class-duties.md) proposed.

## 2026-12-08 — Session 26: streak bug and the class streak race

**Customer report:** a student who had studied was told they had no streak.
**Cause found:** the streak counted only role-play messages and revealed sentence meanings; flashcards,
word quizzes and exercises were ignored, and flashcard progress kept only its latest day.
**Decision:** every kind of practice records a learning day; past days are recovered where the data
still exists.

**Request:** a streak race by class.
**Interpretation (@assumption, to confirm):** classmates race within their own class on the student
home page, showing names and streak lengths only.

**Backlog impact:** AM-046 (bug) and AM-047 created under AM-E11.


## 2026-12-07 — Session 28: a realistic term of practice and more dashboard charts

**Request:** use the English marks in the school's score sheets to create learning data from October
until now, as realistic as possible.
**Decision (customer):** on both the development and production databases, kept as part of the
record, no removal command.
**Interpretation:** stronger students practise more often and score higher; only reading and listening
attempts, flashcard progress, sentence patterns opened and learning days are created, never text a
student would have written. Students with no mark take their class average.

**Request:** many more charts for school leaders and teachers, as clear and professional as possible.

**Also:** the administrator account's English-teacher duty in 9A was removed.

**Backlog impact:** AM-049 and AM-050 created under AM-E12.

**Follow-up, same day:** a strong student who had used the app was skipped, and speaking, writing
and grammar & vocabulary showed no marks. Explained: writing needs whole texts a student never wrote;
speaking is the role-play, which the skills chart did not count; there were no grammar & vocabulary
exercises at all.
**Decision (customer):** the skills chart takes speaking from role-play reviews; role-plays are
generated; each English teacher gets a vocabulary check per unit, assigned to the class; writing stays
empty. The skipped student gets a regular history before her own first day.

**Request, same day:** the administrator must be able to add or remove students. Adding already
existed on the class page; removing is added for school leaders only (@assumption). AM-051 created.

## 2026-12-07 — Session 29: achievements and classmates as friends

**Request:** an achievements section with original titles that make practice fun; a congratulation
pop-up when a student earns one after an activity; classmates are automatically friends and can
congratulate and like each other.

**Proposal accepted:** about thirty badges in tiers (bronze, silver, gold, diamond) across learning
streak, vocabulary, speaking, skills, improvement, the programme, assigned work, the class and the
companion, plus a few secret ones; badges are never taken back; there are badges for improvement, not
only for strong students. The pop-up shows the badge with the companion congratulating in English; a
student who already qualifies for several badges at launch sees one summary instead of many pop-ups.

**Decisions (customer):**
- Classmates congratulate each other only with reactions and preset bilingual cheers, never free text.
- A new badge appears in the class feed automatically; the student can hide it.
- Classmates see each other's badges and learning streak, never marks.
- All three phases are built: badges, pop-up and collection; the class feed with reactions, cheers
  and notifications; badges given by teachers, pinned badges and teacher statistics.

**@assumption, flagged to the customer:**
- "Best friend of a companion" counts ten calls with that companion, since the date a companion was
  chosen is not recorded.
- A teacher can hide a post from the class feed and turn the class's congratulations off.
- Badges earned from activity before launch are given without appearing in the class feed.

**Backlog impact:** epic AM-E13 with AM-053 to AM-056.

## 2026-12-07 — Session 30: the next school year

**Question:** what happens when students move up a grade next year?

**Proposal accepted (customer asked for a recommendation and agreed to all of it):**
- Only school leaders move a class up, once, at the end of the year.
- Students who leave school after grade 9 have their account locked at once and deleted, with
  their practice, a year later; a school leader can delete them earlier.
- Classes can be reshuffled: by default the whole class goes to one class a grade up, and each
  student can be placed in another class of next year, including the same grade to repeat it.
- Badges, the learning streak, known words and history stay with the student. The class feed and
  the streak race start again with the new class.
- The old class is archived with its school year (e.g. "6A · 2026–2027"): readable, never changed.
  The new class starts with no current unit; school leaders assign its teachers.

**@assumption:** the school year turns over on 1 August.

**Backlog impact:** AM-057 in epic AM-E12.

## 2026-12-08 — Session 31: the trial's four classes

**Request:** put the production data right — keep classes 6D, 7C, 8A and 9G, the trial classes, with
their data running from July to today.

**Decisions (customer):**
- The trial is four classes, one in each grade: 6D, 7C, 8A, 9G. Every other class is removed from
  production, with the accounts of the students only it holds; teacher accounts stay.
- The practice history starts on 1 July 2026 and runs to yesterday. It is cleared and written again
  in one pass, so one draw covers the whole trial instead of two that meet on 1 October.
- One student in 9G has really used the app. Her records are protected: nothing of hers from the
  first day of her own practice on is touched, and her account is never deleted. She is named on the
  command line (`--keep`), never in this repository.

**Backlog impact:** AM-061 created under AM-E06; AM-049 superseded in part (its start date and its
"no removal command" assumption).

## 2026-12-09 — Session 31: the homework the trial classes did

**Request:** show what the four trial classes practised — the test papers the school already loaded
in, set by the English teachers from July to today, about one a week, with the students handing them
in at the time.

**Decisions (customer):**
- The papers are the ones already in the system. The seeder never chooses a paper for a class: it
  uses the papers that class was already given, in the order the school gave them.
- Those papers are re-dated across the trial, one about every week, and set by the class's own
  English teacher rather than by whoever loaded them in.
- A week with no paper left is filled with the unit's vocabulary check or its own reading or
  listening practice, so each class has roughly one piece of homework a week.

**Found in production:** the 30 uploaded papers were all still drafts, dated 7–8 December, already
given to the four classes (6D 8, 7C 7, 8A 6, 9G 7) with no hand-in. A paper is published as it is
set, because a class cannot do a draft.

**Noted, not fixed:** 20 of the 30 uploads are filed under grade 6 although their own titles name
Tiếng Anh 7, 8 or 9 — the upload form's grade, not the paper's. It does not affect the trial, since
each class sits the papers it was given; raised as a defect for the exercise library.

**Backlog impact:** AM-062 created under AM-E06.

## 2026-12-09 — Session 31: the trial's badges

**Report:** none of the four trial classes shows any badge.

**Found:** every student held badges (1,863 in all), but `achievements:backfill` keeps caught-up
badges out of the class feed and dates them the moment it runs, so the feed was empty and every
badge was dated 9 December.

**Decision (customer):** date each such badge to the day the student reached it during the trial and
post it to the class feed then (option A, over flipping them into the feed as of today or leaving
them as they are).

**Backlog impact:** AM-063 created under AM-E06.

## 2026-12-25 — Session 32: daily practice for a second competition

**Request:** a new, practical feature for another creative-product competition (name, rules and
deadline not given yet). After comparing several ideas the customer asked for pronunciation
practice, then for something like Duolingo, within the Global Success programme and with grammar
exercises, as its own module named "Luyện tập hằng ngày".

**Decisions (customer):**
- No new running cost: only the Railway host and the existing AI plan. So pronunciation is practised,
  not scored: no scoring service, no speech model on the server.

**@assumption, to confirm:** the rules marked so in AM-066. The interface and characters are our own;
only the idea of short daily rounds is borrowed.

**Backlog impact:** AM-066 created under AM-E07.

## 2026-12-25 — Session 33: teachers review daily practice content

**Report:** a live grade 9 question marked "My community preserves traditional crafts" wrong and
taught "preserve".

**Decision (customer):** daily practice content must be reviewed by teachers.

**Found in production:** the live decks were drafted again on 7 and 9 December and differ from the
shipped file, so the list of left-out questions, made from that file, matched 6 of the 560 live ones.
A read-through of the live questions found 172 more doubtful ones.

**@assumption, to confirm:** the rules marked so in AM-067.

**Backlog impact:** AM-067 created under AM-E07.

## 2026-12-28 — Session 34: a mistake notebook instead of daily practice

**Report:** a teacher found a Duolingo-like feature odd here, asked who writes the questions, noted
that AI makes mistakes, and said teachers have no time to review content for four grades.

**Decision (customer):** build another feature, "Sổ lỗi sai", on work teachers already set.

**Proposed with it and built:** daily practice is hidden, not deleted, and grammar flashcards lose
their practice questions.

**@assumption, to confirm:** the rules marked so in AM-068.

**Backlog impact:** AM-068 created under AM-E07; AM-066 and AM-067 switched off.

## 2026-12-28 — Session 35: fix mistakes at once, with the text and the pages

**Request (customer):** wrong answers should come up for fixing at once; questions about a reading text
must quote it; better still, show a picture of the original test.

**Found in production:** the uploaded test files are gone, because the server's disk is emptied at every
deployment. Several pronunciation and stress questions have a wrong answer key; reported to the customer.

**Backlog impact:** AM-069 created under AM-E07.
