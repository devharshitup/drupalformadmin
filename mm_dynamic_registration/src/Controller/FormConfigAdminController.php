<?php

namespace Drupal\mm_dynamic_registration\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;
use Drupal\Core\Link;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Controller for listing Dynamic Registration form configurations.
 */
class FormConfigAdminController extends ControllerBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs the controller.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager')
    );
  }

  /**
   * Builds the admin listing page for Dynamic Registration form configs.
   */
  public function listing() {
    $header = [
      $this->t('Label'),
      $this->t('Machine name'),
      $this->t('Status'),
      $this->t('Last changed'),
      $this->t('Operations'),
    ];

    $rows = [];

    /** @var \Drupal\mm_dynamic_registration\Entity\FormConfig[] $configs */
    $configs = $this->entityTypeManager
      ->getStorage('mm_dynamic_registration_form_config')
      ->loadMultiple();

    foreach ($configs as $config) {
      $operations = [
        Link::fromTextAndUrl(
          $this->t('Edit'),
          Url::fromRoute('entity.mm_dynamic_registration_form_config.edit_form', ['mm_dynamic_registration_form_config' => $config->id()])
        )->toString(),
        Link::fromTextAndUrl(
          $this->t('Delete'),
          Url::fromRoute('entity.mm_dynamic_registration_form_config.delete_form', ['mm_dynamic_registration_form_config' => $config->id()])
        )->toString(),
      ];

      $rows[] = [
        $config->label(),
        $config->id(),
        $config->status() ? $this->t('Enabled') : $this->t('Disabled'),
        \Drupal::service('date.formatter')->format($config->getChangedTime(), 'short'),
        implode(' | ', $operations),
      ];
    }

    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#empty' => $this->t('No form configurations found.'),
    ];

    // Add link to create new config.
    $build['add']
