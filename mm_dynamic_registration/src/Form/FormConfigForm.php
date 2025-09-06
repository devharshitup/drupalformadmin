<?php

namespace Drupal\mm_dynamic_registration\Form;

use Drupal\Core\Entity\EntityForm;
use Drupal\Core\Form\FormStateInterface;

class FormConfigForm extends EntityForm {

  public function form(array $form, FormStateInterface $form_state) {
    /** @var \Drupal\mm_dynamic_registration\Entity\FormConfig $entity */
    $entity = $this->entity;

    $form['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Label'),
      '#default_value' => $entity->label(),
      '#required' => TRUE,
    ];

    $form['id'] = [
      '#type' => 'machine_name',
      '#title' => $this->t('Form machine name'),
      '#default_value' => $entity->id(),
      '#required' => TRUE,
      '#machine_name' => [
        'exists' => '\Drupal::service("entity_type.manager")->getStorage("mm_dynamic_registration.form_config")->load',
      ],
    ];

    $form['status'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enabled'),
      '#default_value' => $entity->get('status') ?? TRUE,
    ];

    // Wrapper for dynamic fields
    $form['fields_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'mm-dr-fields-wrapper'],
    ];

    // Retrieve existing fields from entity
    $existing = $entity->get('json_definition');
    $fields = [];
    if (!empty($existing)) {
      $decoded = json_decode($existing, TRUE);
      if (is_array($decoded)) {
        $fields = $decoded;
      }
    }

    // Ensure there's at least one row for display
    if (empty($fields)) {
      $fields[] = [
        'fieldName' => '',
        'fieldLabel' => '',
        'helpText' => '',
        'fieldType' => 'text',
        'required' => FALSE,
        'defaultValue' => '',
        'showInIndividualFreebie' => FALSE,
        'showInAllFreebie' => FALSE,
      ];
    }

    // Store in form_state on first load
    if (!$form_state->has('mm_dr_fields')) {
      $form_state->set('mm_dr_fields', $fields);
    }

    $mm_dr_fields = $form_state->get('mm_dr_fields');

    $form['fields_wrapper']['rows'] = [
      '#type' => 'table',
      '#header' => [
        $this->t('Machine name'),
        $this->t('Label'),
        $this->t('Type'),
        $this->t('Required'),
        $this->t('Default'),
        $this->t('Show Individual'),
        $this->t('Show All'),
        $this->t('Help'),
        $this->t('Operations'),
      ],
    ];

    foreach ($mm_dr_fields as $i => $row) {
      $form['fields_wrapper']['rows'][$i]['fieldName'] = [
        '#type' => 'textfield',
        '#default_value' => $row['fieldName'] ?? '',
        '#attributes' => ['class' => ['small']],
        '#required' => TRUE,
      ];
      $form['fields_wrapper']['rows'][$i]['fieldLabel'] = [
        '#type' => 'textfield',
        '#default_value' => $row['fieldLabel'] ?? '',
      ];
      $form['fields_wrapper']['rows'][$i]['fieldType'] = [
        '#type' => 'select',
        '#options' => [
          'text' => $this->t('Text'),
          'email' => $this->t('Email'),
          'textarea' => $this->t('Textarea'),
          'select' => $this->t('Select'),
          'checkbox' => $this->t('Checkbox'),
        ],
        '#default_value' => $row['fieldType'] ?? 'text',
      ];
      $form['fields_wrapper']['rows'][$i]['required'] = [
        '#type' => 'checkbox',
        '#default_value' => !empty($row['required']),
      ];
      $form['fields_wrapper']['rows'][$i]['defaultValue'] = [
        '#type' => 'textfield',
        '#default_value' => $row['defaultValue'] ?? '',
      ];
      $form['fields_wrapper']['rows'][$i]['showInIndividualFreebie'] = [
        '#type' => 'checkbox',
        '#default_value' => !empty($row['showInIndividualFreebie']),
      ];
      $form['fields_wrapper']['rows'][$i]['showInAllFreebie'] = [
        '#type' => 'checkbox',
        '#default_value' => !empty($row['showInAllFreebie']),
      ];
      $form['fields_wrapper']['rows'][$i]['helpText'] = [
        '#type' => 'textfield',
        '#default_value' => $row['helpText'] ?? '',
      ];

      // Delete button
      $form['fields_wrapper']['rows'][$i]['delete'] = [
        '#type' => 'submit',
        '#value' => $this->t('Delete'),
        '#name' => 'delete_field_' . $i,
        '#submit' => [[$this, 'deleteFieldSubmit']],
        '#ajax' => [
          'callback' => '::ajaxRefreshFields',
          'wrapper' => 'mm-dr-fields-wrapper',
        ],
        // Store which row index to delete in form_state during submit
        '#limit_validation_errors' => [],
      ];
    }

    // Add field button
    $form['fields_wrapper']['add_field'] = [
      '#type' => 'submit',
      '#value' => $this->t('Add field'),
      '#submit' => [[$this, 'addFieldSubmit']],
      '#ajax' => [
        'callback' => '::ajaxRefreshFields',
        'wrapper' => 'mm-dr-fields-wrapper',
      ],
      '#limit_validation_errors' => [],
    ];

    // Preview area
    $form['preview'] = [
      '#type' => 'details',
      '#title' => $this->t('Preview of generated Form API'),
      '#open' => TRUE,
    ];
    $form['preview']['structure'] = [
      '#type' => 'textarea',
      '#description' => $this->t('This is the Form API array that will be generated (read-only).'),
      '#attributes' => ['readonly' => 'readonly', 'style' => 'min-height:200px;'],
      '#default_value' => $this->buildPreview($mm_dr_fields),
    ];

    return parent::form($form, $form_state);
  }

  /**
   * AJAX callback to refresh the fields wrapper.
   */
  public function ajaxRefreshFields(array $form, FormStateInterface $form_state) {
    return $form['fields_wrapper'];
  }

  /**
   * Submit handler for Add field.
   */
  public function addFieldSubmit(array &$form, FormStateInterface $form_state) {
    $mm_dr_fields = $form_state->get('mm_dr_fields') ?? [];
    $mm_dr_fields[] = [
      'fieldName' => '',
      'fieldLabel' => '',
      'helpText' => '',
      'fieldType' => 'text',
      'required' => FALSE,
      'defaultValue' => '',
      'showInIndividualFreebie' => FALSE,
      'showInAllFreebie' => FALSE,
    ];
    $form_state->set('mm_dr_fields', $mm_dr_fields);
    $form_state->setRebuild();
  }

  /**
   * Submit handler for Delete field buttons.
   */
  public function deleteFieldSubmit(array &$form, FormStateInterface $form_state) {
    // Determine which delete button was pressed.
    $trigger = $form_state->getTriggeringElement();
    $name = $trigger['#name'] ?? '';
    if (preg_match('/delete_field_(\d+)/', $name, $m)) {
      $index = (int) $m[1];
      $mm_dr_fields = $form_state->get('mm_dr_fields') ?? [];
      if (isset($mm_dr_fields[$index])) {
        array_splice($mm_dr_fields, $index, 1);
      }
      $form_state->set('mm_dr_fields', $mm_dr_fields);
    }
    $form_state->setRebuild();
  }

  /**
   * Builds a preview string for the Form API structure.
   */
  protected function buildPreview(array $fields) {
    $preview = [];
    foreach ($fields as $f) {
      $preview[] = [
        'name' => $f['fieldName'],
        'type' => $f['fieldType'],
        'title' => $f['fieldLabel'],
        'required' => !empty($f['required']),
        'description' => $f['helpText'] ?? '',
      ];
    }
    return print_r($preview, TRUE);
  }

  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Validate machine names uniqueness in the rows
    $mm_dr_fields = $form_state->get('mm_dr_fields') ?? [];
    $names = [];
    foreach ($mm_dr_fields as $i => $row) {
      $name = $row['fieldName'] ?? '';
      if (empty($name)) {
        $form_state->setErrorByName("fields_wrapper][rows][$i][fieldName", $this->t('Field machine name cannot be empty.'));
      } elseif (isset($names[$name])) {
        $form_state->setErrorByName("fields_wrapper][rows][$i][fieldName", $this->t('Field machine names must be unique within the form.'));
      } else {
        $names[$name] = TRUE;
      }
    }

    parent::validateForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    /** @var \Drupal\mm_dynamic_registration\Entity\FormConfig $entity */
    $entity = $this->entity;
    $values = $form_state->getValues();

    // Reconstruct fields array from table inputs
    $rows = $values['fields_wrapper']['rows'] ?? [];
    $fields = [];
    foreach ($rows as $r) {
      $fields[] = [
        'fieldName' => $r['fieldName'],
        'fieldLabel' => $r['fieldLabel'],
        'helpText' => $r['helpText'],
        'fieldType' => $r['fieldType'],
        'required' => !empty($r['required']),
        'defaultValue' => $r['defaultValue'],
        'showInIndividualFreebie' => !empty($r['showInIndividualFreebie']),
        'showInAllFreebie' => !empty($r['showInAllFreebie']),
      ];
    }

    $entity->set('label', $values['label']);
    $entity->set('id', $values['id']);
    $entity->set('json_definition', json_encode($fields, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    $entity->set('status', !empty($values['status']));
    $entity->set('changed', \Drupal::time()->getRequestTime());
    $entity->save();

    $this->messenger()->addStatus($this->t('Saved form @label', ['@label' => $values['label']]));
    $form_state->setRedirectUrl($entity->toUrl('collection'));
  }
}
