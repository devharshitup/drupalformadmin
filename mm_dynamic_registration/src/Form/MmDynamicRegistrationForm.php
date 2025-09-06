<?php

namespace Drupal\mm_dynamic_registration\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\mm_dynamic_registration\Entity\FormConfig;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Renders a dynamic registration form by form_id.
 */
class MmDynamicRegistrationForm extends FormBase {

  protected $database;

  public function __construct(Connection $database) {
    $this->database = $database;
  }

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database')
    );
  }

  public function getFormId() {
    // Not a fixed id because multiple instances may exist; we return a generic id.
    return 'mm_dynamic_registration_dynamic_form';
  }

  /**
   * Build expects $form_state->getBuildInfo()['args'][0] to contain the form_id.
   */
  public function buildForm(array $form, FormStateInterface $form_state, $form_id = NULL) {
    if (empty($form_id)) {
      return ['#markup' => $this->t('No form configured.')];
    }

    // Load config entity by id
    $storage = \Drupal::entityTypeManager()->getStorage('mm_dynamic_registration.form_config');
    $config = $storage->load($form_id);
    if (!$config || !$config->get('status')) {
      return ['#markup' => $this->t('Form not found or disabled.')];
    }

    $json = $config->get('json_definition');
    $fields = json_decode($json, TRUE);
    if (!is_array($fields)) {
      return ['#markup' => $this->t('Invalid form definition.')];
    }

    // Build fields
    foreach ($fields as $f) {
      $name = $f['fieldName'];
      $type = $f['fieldType'] ?? 'text';
      $title = $f['fieldLabel'] ?? $name;
      $desc = $f['helpText'] ?? '';
      $default = $f['defaultValue'] ?? NULL;
      $required = !empty($f['required']);

      switch ($type) {
        case 'textarea':
          $element = [
            '#type' => 'textarea',
            '#title' => $title,
            '#default_value' => $default,
            '#description' => $desc,
            '#required' => $required,
          ];
          break;

        case 'email':
          // Use email element - HTML5 email plus built-in Drupal validation
          $element = [
            '#type' => 'email',
            '#title' => $title,
            '#default_value' => $default,
            '#description' => $desc,
            '#required' => $required,
          ];
          break;

        case 'select':
          // The admin UI currently doesn't allow options — you can extend it later.
          $element = [
            '#type' => 'select',
            '#title' => $title,
            '#options' => ['' => $this->t('- Select -')],
            '#default_value' => $default,
            '#description' => $desc,
            '#required' => $required,
          ];
          break;

        case 'checkbox':
          $element = [
            '#type' => 'checkbox',
            '#title' => $title,
            '#default_value' => !empty($default),
            '#description' => $desc,
            '#required' => $required ? TRUE : FALSE,
          ];
          break;

        default:
          // text
          $element = [
            '#type' => 'textfield',
            '#title' => $title,
            '#default_value' => $default,
            '#description' => $desc,
            '#required' => $required,
          ];
          break;
      }

      // Add special classes/attributes to help theme
      $element['#attributes']['class'][] = 'mm-dr-field';
      $form[$name] = $element;
    }

    $form['form_id'] = [
      '#type' => 'hidden',
      '#value' => $form_id,
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Submit'),
    ];

    return $form;
  }

  public function validateForm(array &$form, FormStateInterface $form_state) {
    $form_id = $form_state->getValue('form_id');
    $storage = \Drupal::entityTypeManager()->getStorage('mm_dynamic_registration.form_config');
    $config = $storage->load($form_id);
    if (!$config) {
      $this->messenger()->addError($this->t('Form configuration missing.'));
      return;
    }
    $fields = json_decode($config->get('json_definition'), TRUE);

    foreach ($fields as $f) {
      $name = $f['fieldName'];
      $type = $f['fieldType'] ?? 'text';
      $required = !empty($f['required']);
      $value = $form_state->getValue($name);

      if ($required && ($value === NULL || $value === '' || $value === [])) {
        $form_state->setErrorByName($name, $this->t('@label is required', ['@label' => $f['fieldLabel']]));
      }

      // Email check for text fields labeled email or fieldType email.
      if ($type === 'email' || strtolower($name) === 'email') {
        if (!empty($value) && !\Drupal::service('email.validator')->isValid($value)) {
          $form_state->setErrorByName($name, $this->t('Enter a valid email address.'));
        }
      }

      // Phone validation for SG 8-digit starting 6/8/9: regex ^([689]|6)\d{7}$
      if (in_array(strtolower($name), ['phone', 'mobile', 'phone_number']) || stripos($f['fieldLabel'] ?? '', 'phone') !== FALSE) {
        if (!empty($value)) {
          if (!preg_match('/^([689]|6)\d{7}$/', $value)) {
            $form_state->setErrorByName($name, $this->t('Enter a valid Singapore 8-digit number starting with 6,8 or 9.'));
          }
        }
      }
    }
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = [];
    foreach ($form_state->getValues() as $k => $v) {
      if ($k == 'form_id') {
        $form_id = $v;
        continue;
      }
      if ($k == 'submit') {
        continue;
      }
      $values[$k] = $v;
    }

    // Insert into submissions table
    $this->database->insert('mm_dynamic_registration_submissions')
      ->fields([
        'form_id' => $form_id,
        'data' => json_encode($values, JSON_UNESCAPED_UNICODE),
        'created' => \Drupal::time()->getRequestTime(),
      ])->execute();

    $this->messenger()->addStatus($this->t('Thank you — your submission was received.'));
    // Optionally redirect back to same page or keep in place.
    $form_state->setRebuild(FALSE);
  }
}
