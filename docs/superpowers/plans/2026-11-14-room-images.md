# Room Images Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let managers upload one room image and let residents see consistently sized 4:3 room imagery before selecting a room.

**Architecture:** Add an `image_path` column to rooms, handle upload and cleanup in the existing `Manage\RoomController`, and render the image in the existing resident room-selection cards. Use the existing local storage disk and a controlled image endpoint so private local files are not exposed directly.

**Tech Stack:** Laravel, Blade, PHPUnit, existing local filesystem disk, existing CSS.

**Spec:** `docs/superpowers/specs/2026-11-14-room-images-design.md`

## Global Constraints

- One main image per room.
- Accept JPG, JPEG, PNG, and WEBP up to 4 MB.
- Display every image area at a fixed 4:3 ratio using `object-fit: cover`.
- Preserve booking routes, room status rules, authorization, validation, and payment flow.
- Delete replaced images and images belonging to deleted rooms.
- No new frontend dependency.

## Review Focus

- A very wide or very tall upload must remain inside the fixed 4:3 card without changing card height.
- A room without an image must render an equally sized placeholder, not a broken image.
- Replacing an image must delete the old storage path and retain only the new path.
- Invalid MIME/type and oversized files must be rejected without changing the room.
- Image access must verify the room exists and is reachable through the authorized manager/public booking context.

---

### Task 1: Persist and serve room images

**Files:**
- Create: migration adding `rooms.image_path`.
- Modify: `app/Models/Room.php`.
- Modify: `app/Http/Controllers/Manage/RoomController.php`.
- Create: `app/Http/Controllers/RoomImageController.php`.
- Modify: `routes/web.php`.
- Test: `tests/Feature/ManageRoomTest.php` or the existing room feature test file.

**Interfaces:**
- `Room::$fillable` includes `image_path`.
- `RoomImageController::__invoke(Room $room): Response` returns an inline image when the stored file exists, otherwise 404.
- Manager create/update accepts an optional `image` upload; replacement deletes the previous stored path.

- [ ] Add failing feature tests for image upload, replacement cleanup, invalid upload rejection, and image response.
- [ ] Run the focused tests and confirm they fail for the missing column/controller behavior.
- [ ] Add the migration, model field, controller upload/cleanup logic, and named image route.
- [ ] Run the focused tests and confirm they pass.

### Task 2: Render consistent room imagery in booking selection

**Files:**
- Modify: `resources/views/manage/rooms/form.blade.php`.
- Modify: `resources/views/resident/booking/room.blade.php`.
- Modify: `resources/css/app.css`.
- Modify: `app/Http/Controllers/Resident/BookingController.php` only if image relation/data needs loading.
- Test: resident booking and manager room feature tests.

**Interfaces:**
- Manager form uses `multipart/form-data` and exposes an optional image field plus current-image context.
- Resident room cards render either the room image route or a same-size placeholder.

- [ ] Add failing markup assertions for multipart form, image field, 4:3 media wrapper, image alt text, and placeholder.
- [ ] Run the focused tests and confirm the assertions fail.
- [ ] Implement the form and card markup plus scoped CSS using `aspect-ratio: 4 / 3` and `object-fit: cover`.
- [ ] Run focused tests and confirm they pass.

### Task 3: Final verification

- [ ] Run `vendor/bin/pint --dirty --format agent`.
- [ ] Run `php artisan migrate` only if the project workflow requires it; otherwise verify migration syntax through the feature test refresh cycle.
- [ ] Run `php artisan view:cache`.
- [ ] Run affected feature tests.
- [ ] Run `npm run build`.
- [ ] Run `php artisan test --compact`.
- [ ] Review the diff for unchanged booking/business logic and cleanup behavior.
