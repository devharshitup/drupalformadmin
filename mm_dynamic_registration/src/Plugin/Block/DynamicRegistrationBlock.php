<?php

namespace Drupal\mm_dynamic_registration\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a Dynamic Registration block.
 *
 * @Block(
 *   id = "mm_dynamic_registration_block",
 *   admin_label = @Translation("MM Dynamic Registration Form"),
 * )
 */
class DynamicRegistrationBlock extends BlockBase implements ContainerFactoryPluginInterface {

  protected $entityTypeManager;

  public function __construct(array $configuration, $plugin_id, $plugin_definition, $entity_type_manager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->entityTypeManager = $entity_type_manager;
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static($configuration, $plugin_id, $plugin_definition, $container->get('entity_type.manager'));
  }

  public function defaultConfiguration() {
    return ['form_id' => 'demo_form'] + parent::defaultConfiguration();
  }

  public function blockForm($form, FormStateInterface $form_state) {
    $options = [];
    $storage = $this->entityTypeManager->getStorage('mm_dynamic_registration.form_config');
    $configs = $storage->loadMultiple();
    foreach ($configs as $id => $cfg) {
      $options[$id] = $cfg->label();
    }

    $form['form_id'] = [
      '#type' => 'select',
      '#title' => $this->t('Select form'),
      '#options' => $options,
      '#default_value' => $this->configuration['form_id'] ?? '',
      '#required' => TRUE,
    ];

    return $form;
  }

  public function blockSubmit($form, FormStateInterface $form_state) {
    $this->configuration['form_id'] = $form_state->getValue('form_id');
  }

  public function build() {
    $form_id = $this->configuration['form_id'] ?? NULL;
    if (!$form_id) {
      return ['#markup' => $this->t('No form selected')];
    }
    // Render the form by calling the service
    $form = \Drupal::formBuilder()->getForm('Drupal\mm_dynamic_registration\Form\MmDynamicRegistrationForm', $form_id);
    return $form;
  }
}
