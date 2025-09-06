<?php

namespace Drupal\mm_dynamic_registration\Form;

use Drupal\Core\Config\Entity\ConfigEntityListBuilder;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Link;

class FormConfigListBuilder extends ConfigEntityListBuilder {
  public function buildHeader() {
    $header['label'] = $this->t('Label');
    $header['id'] = $this->t('Form ID');
    $header['status'] = $this->t('Status');
    return $header + parent::buildHeader();
  }

  public function buildRow(EntityInterface $entity) {
    $row['label'] = $entity->label();
    $row['id'] = $entity->id();
    $row['status'] = $entity->get('status') ? $this->t('Enabled') : $this->t('Disabled');
    return $row + parent::buildRow($entity);
  }
}
