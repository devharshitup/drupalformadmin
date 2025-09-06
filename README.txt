Mm Dynamic Registration
=======================

Module: mm_dynamic_registration
Drupal: ^10.0
Author: Harshit Shukla
Description:
------------
This module provides a dynamic registration form builder. 
Administrators can define forms via a configuration UI, store the definition as JSON, 
and render those forms on landing pages via blocks or routes.

----------------------------------------------------------------------
1. Installation
----------------------------------------------------------------------
1. Place the module in: web/modules/custom/mm_dynamic_registration
2. Enable it:
   - Admin UI: /admin/modules → "Mm Dynamic Registration"
   - Or Drush: drush en mm_dynamic_registration
3. Clear caches:
   drush cr

----------------------------------------------------------------------
2. Admin Configuration UI
----------------------------------------------------------------------
- Navigate to: /admin/config/mm-dynamic-registration/forms
- From here you can:
  * Add a new form configuration
  * Edit existing form definitions
  * Delete configurations

Each form configuration is stored as a Config Entity:
  ID:   machine-readable form_id
  JSON: field definitions
  Keys: fieldName, fieldLabel, fieldType, helpText, required, etc.

Example JSON definition (seeded on install):

[
  {
    "fieldName": "first_name",
    "fieldLabel": "Parent's First Name",
    "helpText": "Enter your given name",
    "fieldType": "text",
    "required": true,
    "defaultValue": ""
  },
  {
    "fieldName": "email",
    "fieldLabel": "Email",
    "helpText": "We'll use this to send confirmations",
    "fieldType": "email",
    "required": true,
    "defaultValue": ""
  }
]

----------------------------------------------------------------------
3. Rendering Forms
----------------------------------------------------------------------

Option A) Via Route (default page)
----------------------------------
Enable route:
  /dynamic-registration/{form_id}

Example:
  /dynamic-registration/demo_form

This calls the DynamicRegistrationForm class with the specified form_id.

Option B) Via Block
-------------------
The module provides a block:
  "Dynamic Registration Form"

1. Go to: /admin/structure/block
2. Place the block in any region
3. Configure which form_id should load (if supported)

Option C) Embed in Twig Template
--------------------------------
Inside any theme template:
  {{ drupal_form('Drupal\\mm_dynamic_registration\\Form\\DynamicRegistrationForm', 'demo_form') }}

Option D) Programmatically in PHP
---------------------------------
$form = \Drupal::formBuilder()->getForm(
  \Drupal\mm_dynamic_registration\Form\DynamicRegistrationForm::class,
  'demo_form'
);

----------------------------------------------------------------------
4. Form Alterations
----------------------------------------------------------------------

You can use hook_form_alter() in mm_dynamic_registration.module
to change the form after it is built.

Example:
---------
function mm_dynamic_registration_form_alter(&$form, \Drupal\Core\Form\FormStateInterface $form_state, $form_id) {
  if ($form_id === 'dynamic_registration_form') {
    $form['extra_notes'] = [
      '#type' => 'textfield',
      '#title' => t('Extra Notes'),
    ];
  }
}

----------------------------------------------------------------------
5. Validation Rules
----------------------------------------------------------------------
- Required fields respected
- Email validated via Drupal’s email element
- Phone field validated with Singapore format: ^([689]|6)\d{7}$

----------------------------------------------------------------------
6. Submissions
----------------------------------------------------------------------
- Submissions are saved in a custom table: mm_dynamic_registration_submissions
- Each submission is logged
- A success message is displayed on completion

----------------------------------------------------------------------
7. Permissions
----------------------------------------------------------------------
- Admin UI requires: "administer site configuration"
- End users need: "access content" (default) to submit forms

----------------------------------------------------------------------
8. Theming
----------------------------------------------------------------------
- The form is themed via hook_theme():
  Template: templates/mm-dynamic-registration-form.html.twig

Example Twig template:
----------------------
<div class="mm-dynamic-registration-form">
  {{ form }}
</div>

----------------------------------------------------------------------
9. Troubleshooting
----------------------------------------------------------------------
Error: "Call to undefined function drupal_get_path()"
- FIX: Ensure mm_dynamic_registration.module uses:
  \Drupal::service('extension.list.module')->getPath('mm_dynamic_registration')

Error: "EntityTypeIdLengthException"
- FIX: Ensure config entity ID <= 32 characters, e.g. use "mm_dr_form_config"

----------------------------------------------------------------------
10. Uninstall
----------------------------------------------------------------------
1. Remove via Admin UI: /admin/modules/uninstall
2. Or via Drush: drush pm:uninstall mm_dynamic_registration
3. Config entities will be deleted automatically.
