<?php

namespace Drupal\mm_dynamic_registration\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;

/**
 * Defines the Form Config entity.
 *
/**
 * @ConfigEntityType(
 *   id = "mm_dr_form_config",
 *   label = @Translation("Dynamic Registration Form Config"),
 *   handlers = {
 *     "list_builder" = "Drupal\mm_dynamic_registration\FormConfigListBuilder",
 *     "form" = {
 *       "add" = "Drupal\mm_dynamic_registration\FormConfigForm",
 *       "edit" = "Drupal\mm_dynamic_registration\FormConfigForm",
 *       "delete" = "Drupal\mm_dynamic_registration\FormConfigDeleteForm"
 *     }
 *   },
 *   config_prefix = "mm_dr_form_config",
 *   admin_permission = "administer site configuration",
 *   entity_keys = {
 *     "id" = "id",
 *     "label" = "label",
 *     "uuid" = "uuid"
 *   },
 *   links = {
 *     "collection" = "/admin/config/mm-dynamic-registration/forms",
 *     "add-form" = "/admin/config/mm-dynamic-registration/forms/add",
 *     "edit-form" = "/admin/config/mm-dynamic-registration/forms/{mm_dr_form_config}/edit",
 *     "delete-form" = "/admin/config/mm-dynamic-registration/forms/{mm_dr_form_config}/delete"
 *   }
 * )
 */

class FormConfig extends ConfigEntityBase {
  /**
   * The form id (machine name).
   *
   * @var string
   */
  protected $id;

  /**
   * The human label.
   *
   * @var string
   */
  protected $label;

  /**
   * The JSON definition (string).
   *
   * @var string
   */
  protected $json_definition;

  /**
   * Status (enabled/disabled).
   *
   * @var bool
   */
  protected $status = TRUE;

  /**
   * Timestamp of last change.
   *
   * @var int
   */
  protected $changed;
}
