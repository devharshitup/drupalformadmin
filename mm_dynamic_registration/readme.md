# mm_dynamic_registration

Dynamic registration form builder for Drupal 11.2.

## Features
- Admin UI to create/edit dynamic forms at `/admin/config/mm-dynamic-registration/forms`.
- Each form stored as a single JSON blob in a Config Entity `mm_dynamic_registration.form_config`.
- Render forms via Block (place block and select form).
- Validation for required fields; email validation; Singapore phone validation (`^([689]|6)\d{7}$`).
- Submissions saved into `mm_dynamic_registration_submissions` table as JSON.
- Example demo form seeded on install.

## Install
1. Place this module under `modules/custom/mm_dynamic_registration`.
2. Run `composer require` if you add any external deps (none are required).
3. Enable the module:
   - `drush en mm_dynamic_registration -y` or enable via UI.
4. Clear caches: `drush cr`.

## Admin UI
- Visit `/admin/config/mm-dynamic-registration/forms` to add/edit forms.
- Fields: `fieldName` (machine), `fieldLabel`, `helpText`, `fieldType` (`text`, `email`, `textarea`, `select`, `checkbox`), `required`, `defaultValue`, `showInIndividualFreebie`, `showInAllFreebie`.
- Use the Add field / Delete buttons (AJAX) to manage rows.
- Preview shows the generated Form API array.

## Placing on pages
- Create a block instance of "MM Dynamic Registration Form", choose the desired form from the block settings and place it on the region or landing page.
- The block renders a live Drupal Form API form; submissions are stored in `mm_dynamic_registration_submissions`.

## DB / data
- Submissions table: `mm_dynamic_registration_submissions` (`id`, `form_id`, `data`, `created`).
- Submissions are stored as JSON in `data`.

## Security & Notes
- The module uses Form API (sanitizes inputs on output).
- Email addresses validated using Drupal's email validator.
- Phone validation uses a strict regex for SG 8-digit numbers.
- Be careful when allowing "select" options — admin UI currently does not support adding `options` to select. Extend form config to store `options` array if needed.
- The Config Entity `json_definition` is a string field so large forms are supported. Consider size and management in large deployments.

## Extensibility
- Add `options` for `select` type in admin UI.
- Add reorder (tabledrag) to change field order.
- Add conditional logic (show/hide fields based on answers).
- Add remote integration to send submissions to external CRM/email service.

## License
MIT / proprietary as required by your organization.
