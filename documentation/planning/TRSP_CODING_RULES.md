# TRSP Coding Rules

These rules apply to every code change in `core/`, whether a person or an AI agent writes it.
Read this file before writing code. If a rule blocks a task, ask first. Do not work around it.

The examples point to the Edition module because it follows the current patterns cleanly:
`core/app/Http/Controllers/backend/EditionController.php`, `core/app/Models/Edition.php`,
`core/resources/views/backend/modules/edition/` and the `editions` route group in `core/routes/admin.php`.

## Confirmed Project Direction

- Use the local old TRSP project in refarence/trsp to understand functionality and business behavior. Implement confirmed features using the current project's conventions and existing components.
- Compare modules individually, record coverage and gaps, and follow the user's decisions on features to keep, adapt or omit.
- Keep reusable business rules in services so admin forms, the website and the future mobile-app ecommerce API share consistent calculations, validation rules and transactions. Keep presentation and transport-specific handling in their controllers/views.
- Optimize queries and repeated work where the reviewed flow needs improvement. Verify behavior and performance claims against the affected paths.
- Update necessary technical/planning documentation after work. Update the daily summary once at day end when requested by the user.
- Keep routine work in the existing main docs: PROJECT_PLAN/ROADMAP for scope and order, MODULE_REQUIREMENTS for behavior/gaps, WORK_LOG for evidence and TEAM_TASKS for the ordered work list. Do not create one document per correction. The user decides worker assignments; do not automatically allocate or reassign tasks.

## 1. Core Principles

1. **Readable and debuggable code only.** Another developer must be able to read, understand and debug every line.
2. **No minified code.** Do not write or paste minified, packed or one-line PHP, JavaScript, CSS or Blade. Third-party libraries that are already minified (for example in `theme/admin/assets/js/`) stay as they are, but our own code is never written that way.
3. **Follow MVC.** Route -> Controller -> Service (for business logic) -> Model -> View. Each layer does its own job (see section 2).
4. **Follow the existing patterns.** Before writing something new, find a module that already does the same thing and write it the same way. Do not invent a new style for one feature.
5. **No shortcuts.** Do not skip validation, do not bypass a service that already owns the logic, do not use raw SQL when an Eloquent model exists, do not hardcode a value the data can decide, and do not leave "temporary" code behind.
6. **Smallest safe change.** Change only what the task needs. Do not refactor or reformat unrelated code in the same change.

## 2. Where Code Goes (MVC)

| Layer | Location | Responsibility |
|---|---|---|
| Route | `core/routes/admin.php` (admin), `core/routes/pos.php` (POS), `core/routes/web.php` (website) | URL, HTTP method and route name only |
| Controller | `core/app/Http/Controllers/backend/` (admin), `core/app/Http/Controllers/` (website) | Read the request, validate, call a model or service, return a view or JSON |
| Service | `core/app/Services/` | Business logic that touches several tables or is reused, such as orders, stock, payments, shipping, cart and spam checks |
| Model | `core/app/Models/` | Table mapping, `$fillable`, relations, audit fields, small model helpers such as `Order::logAction()` |
| View | `core/resources/views/backend/modules/<module>/` | HTML and page JavaScript; no business logic |

Rules:

- Simple CRUD can stay in the controller, as in `EditionController`.
- Order, stock, payment and shipping logic belongs in the existing services (`OrderService`, `ShippingChargeService`, `SpamOrderService`, `CartService`). Extend the service; do not copy its logic into a controller.
- Inject services through the controller constructor, as `PosController` does. Do not build them with `new`, because a constructor change then breaks the caller (this caused the bKash callback crash fixed on 2026-12-19).
- Do not write database queries in Blade views. Pass the data from the controller. The existing helpers such as `can_view()` and `get_option()` are the only exceptions.

## 3. Routes

Follow the route group pattern of an existing module:

```php
Route::group(['prefix' => 'editions'], function () {
    Route::get('/', [EditionController::class, 'index'])->name('editions.index');
    Route::post('/ajax', [EditionController::class, 'ajaxIndex'])->name('editions.ajax.index');
    Route::get('/create', [EditionController::class, 'create'])->name('editions.create');
    Route::post('/store', [EditionController::class, 'store'])->name('editions.store');
    Route::get('/edit/{id}', [EditionController::class, 'edit'])->name('editions.edit');
    Route::post('/update/{id}', [EditionController::class, 'update'])->name('editions.update');
    Route::get('/delete/{id}', [EditionController::class, 'destroy'])->name('editions.destroy');
    Route::get('/all-delete', [EditionController::class, 'destroyAll'])->name('editions.destroy.all');
    Route::post('/update-status', [EditionController::class, 'updateStatus'])->name('editions.updateStatus');
    Route::get('/search', [EditionController::class, 'search'])->name('editions.search');
});
```

- Route names are `<module>.<action>`. Always use `route('name')` in PHP and Blade; never hardcode a URL.
- Admin routes sit inside the `backend` group with the `auth`, `admin` and `HasAccess` middleware.
- **Permissions:** `HasAccess` lets a non-super-admin open a route only if its URI is listed in `permissions.slug`. A new route works only for super admins until it is added to a permission. When adding routes, say so and agree with the user how permissions are added.
- Staff authorization uses live role common permissions plus additive `users.extra_permissions`, resolved by `User::effectivePermissionIds()` / `canAccessUri()`. `can_view()` uses the same resolver. Do not authorize from the legacy `user_permission` snapshot or overwrite extras when changing a user's role. A role grant removal must not leave its copied grant active unless it is explicitly saved as a user extra.
- Before adding a route name, check that it is not already used (`php artisan route:list --name=...`).

## 4. Controllers

Use the standard method names and response shapes of the existing modules:

| Method | Purpose | Response |
|---|---|---|
| `index()` | List page | `view('backend.modules.<module>.index')` |
| `ajaxIndex(Request)` | DataTable data | DataTable JSON (section 5) |
| `create()` / `edit($id)` | Form pages | View; use `findOrFail($id)` |
| `store()` / `update()` | Save the form | `response()->json(['message' => '...'], 200)` |
| `destroy($id)` | Delete one row | `['message' => '...', 'success' => true]`, or `success => false` with status 422 when it cannot be deleted |
| `destroyAll(Request)` | Bulk delete | Decode `token` (base64 JSON list of IDs), process each ID |
| `updateStatus(Request)` | Toggle active/inactive | `['message' => '...']` |
| `search(Request)` | Select2 search | Array of `['id' => ..., 'text' => ...]` |

Validation:

- Validate every input with `$request->validate([...])` at the start of the method. Add custom messages when the default text is unclear.
- Use `Rule::unique(...)->ignore($id)` on update.
- AJAX callers read the first error from `xhr.responseJSON.errors`, so validation errors must stay in Laravel's standard 422 format. When a controller returns its own error, include an `errors` key as well, for example `['errors' => ['index' => ['...']]]`.

Saving:

- Set fields one by one (`$edition->name = trim($request->name);`), as the existing code does. Do not pass `$request->all()` into a model.
- Wrap multi-step writes in `DB::transaction()`, for example an order with its items, shipping, stock and payments, or a payment with a status change.
- Call `$order->logAction('...')` after any admin change to an order.

## 5. DataTables (Server-Side List Pages)

The global script `core/resources/views/backend/include/scripts.blade.php` starts every table that has the `AjaxDataTable` class. A list page does not create its own DataTable.

**View** (see `edition/index.blade.php`):

```blade
<table class="table AjaxDataTable" style="width:100%">
    <thead>
        <tr>
            <th width="5px" class="no-sort" data-orderable="false">
                <label class="checkboxs">
                    <input type="checkbox" id="select-all" data-value="0">
                    <span class="checkmarks"></span>
                </label>
            </th>
            <th width="10px">Sl</th>
            <th class="no-sort">Name</th>
            ...
            <th class="no-sort" width="10px">Status</th>
            <th class="no-sort" width="10px">Action</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>
```

```blade
@section('script')
    <script>
        var AJAX_URL = '{{ route('editions.ajax.index') }}';
    </script>
@endsection
```

- Add extra filters through `window.AjaxDataTableFilters = { ... }`, then reload the table. The global script sends those values with every request.
- After a change, reload with `$('.AjaxDataTable').DataTable().ajax.reload(null, false);` so the current page is kept.
- Include `@include('backend.include.buttons')` in the page header for the export, print and column buttons.

**Controller `ajaxIndex()`** (see `EditionController::ajaxIndex()`):

1. Read `draw`, `start`, `length`, `order[0][column]`, `order[0][dir]` and `search[value]` from the request.
2. Map the sortable column index to a real column through a `$columns` array; never sort by a raw request value.
3. Apply the search inside one `where(function ($builder) { ... })` group.
4. Count `iTotalRecords` (all rows) and `iTotalDisplayRecords` (after search).
5. Page with `skip($row)->take($rowperpage)`.
6. Build each row as an array of cells. The first cell is the checkbox with `data-value="{id}"`, the second is the serial number `$row + $key + 1`.
7. Escape every text value with `e()`.
8. Return `draw`, `iTotalRecords`, `iTotalDisplayRecords` and `aaData`.

**Row actions** use the global handlers:

- Edit: a link to `route('<module>.edit', $id)`.
- Delete: `<a class="btn btn-danger delete-btn p-2" href="{{ route('<module>.destroy', $id) }}">`. The global script confirms, calls the URL and shows `response.message`.
- Bulk delete: a `.delete-btn-group` link to `route('<module>.destroy.all')`. The global script sends the checked IDs as `?token=`.
- Status: a `.changeStatus` badge with a `data-<module>-id` attribute, handled in the page script.

## 6. Views (Blade)

- Extend `backend.layouts.master` and use the `meta`, `content` and `script` sections.
- The page title is `<Page Name> - {{ get_option('title') }}`.
- Copy the page header markup (`page-header`, `page-title`, `table-top-head`, `page-btn`) and the form card or accordion markup from an existing page of the same type.
- Submit forms with AJAX and `FormData`, as in `edition/create.blade.php`. Show results with `Swal.fire`. Read errors from `xhr.responseJSON.errors` first, then `xhr.responseJSON.message`.
- POS pages use `toastr` and `Swal`; keep the messages the page already uses.
- Use `select2` for searchable dropdowns, with a module `search` route for remote data.
- Use the existing CSS classes. For new styling, add a small `<style>` block with page-specific class names (for example `.pos-section-title`). Do not add long inline `style=""` attributes or edit the theme CSS for one page.
- Escape output with `{{ }}`. Use `{!! !!}` only for HTML the application itself built.

## 7. JavaScript

- jQuery 3.7.1 is the page library. Use it the way the page already does; do not add another framework for one feature.
- Put page code in the `script` section inside `$(document).ready(...)`, or in named functions when the HTML calls them.
- Give functions and variables clear names (`GetDistricts`, `FillPlaceSelect`), one job per function.
- Get URLs from Blade: `'{{ route('...') }}'`.
- The CSRF header is already set by `$.ajaxSetup` in the global script.
- Chain dependent AJAX calls with promises (`.then()`), not with `setTimeout` delays.
- Every AJAX call has an `error` handler that shows a clear message to the user.
- Do not leave `console.log` debug lines behind; `console.error` inside an error handler is fine.

## 8. Helpers

Helpers live in `core/app/Helpers/helper.php` and are autoloaded. Use them instead of writing the same logic again.

| Helper | Use |
|---|---|
| `get_option($name)` | Read a setting from the `options` table (`name` / `value`) |
| `formatPrice($price)` | Show money as `৳ 1,234.00` |
| `priceAfterDiscount($product)` | Selling price after discount, rounded to whole taka. Used by cart, orders and stock |
| `calculateDiscount()`, `calculateCouponDiscount()` | Discount and coupon amounts |
| `image($src)`, `uploadImage(...)`, `uploadImages(...)` | Image URLs and uploads |
| `UserID()` | Current user ID, or 0 for guests |
| `can_view($url)`, `is_active(...)` | Sidebar permission and active-menu checks |
| `generateOrderStatusBadge($statusId)` | Order status badge HTML |
| `numberToWords()`, `convertToBengaliNumber()` | Invoice text and Bangla numbers |

Rules:

- Before writing a calculation, search `helper.php` and the services for an existing one.
- Before changing a helper, find every caller (`grep -rn "helperName(" core/`) and check them all. Helpers such as `priceAfterDiscount()` affect cart, checkout, POS, orders and stock together.
- Add a new helper only when several files need it. Wrap it in `if (!function_exists('name'))` and add a short comment on what it returns.

## 9. Models and Data

- New models follow `Edition.php`: `SoftDeletes`, an explicit `$fillable` list, and a `boot()` that fills `created_by`, `updated_by` and `deleted_by` with `Auth::id()`.
- Name relations after the related model (`products()`, `orderItems()`, `shipping()`). Check that a relation exists before using it.
- Use soft delete for business records. Restore stock when an order is deleted or cancelled, as the existing order flow does.
- Do not hardcode a value the data can decide. For example, POS decides which countries use divisions from the `cities` table instead of a fixed country ID. Fixed IDs that are part of the business rules (order statuses 0-8, payment methods, order sources) must match the lists in the planning documents.
- Secrets (payment gateway, courier, SMS and mail keys) go in `.env`, are read in a `config/*.php` file with `env()`, and are used in code with `config()`, like `config('services.bkash.app_key')`. Never hard-code them, never commit `.env`, and add each new key to `.env.example` with an empty value.

## 10. Database Changes

- Change the database structure only when a feature needs it, and record the change in `docs/TRSP_DATABASE_MASTER_PLAN.md` first.
- TRSP schema and data changes are delivered as SQL files in `core/database/sql/`, named `YYYY_MM_DD_trsp_<topic>.sql`. Each file starts with a comment that gives the purpose, the date and how to run it, like `2026_08_29_trsp_edition_foundation.sql`. Some modules also have Laravel migrations; follow the module's existing choice.
- Never edit an SQL file that has already been run. Add a new file instead.
- Data fixes on a live table (backfills, cleanups) need the user's approval before they run.

## 11. Readability Checklist

- Indent with 4 spaces in PHP, Blade and JavaScript, as the existing files do.
- One statement per line. Split long conditions and chains across lines.
- Use descriptive names; no single-letter names except loop counters.
- Comments are in English and explain *why*, not what the line already says.
- Do not add commented-out code. Leave the existing commented code alone unless the task is to clean it up.
- Do not edit legacy copies such as `*.blade.php1`, `pos_old/`, `old_*.blade.php`, `OrderServiceBck.php` and `UserController1.php`. Change the active file only.
- Do not touch `vendor/`, `node_modules/`, cache, `backup/` or generated files.

## 12. Before Calling a Change Done

1. `php -l` on every changed PHP file.
2. `php artisan view:cache` after Blade changes.
3. `php vendor/bin/phpunit` (run inside `core/`).
4. Check the result in the database when data is written; use a rolled-back transaction for dry runs.
5. List the browser checks that still need to be done.
6. Update `TRSP_WORK_LOG.md`.
