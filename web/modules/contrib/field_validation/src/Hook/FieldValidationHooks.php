<?php

declare(strict_types=1);

namespace Drupal\field_validation\Hook;

use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\field_validation\ConstraintFieldValidationRuleBase;

/**
 * Entity field hook implementations for field_validation.
 */
class FieldValidationHooks {

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Implements hook_entity_bundle_field_info_alter().
   */
  #[Hook('entity_bundle_field_info_alter')]
  public function entityBundleFieldInfoAlter(array &$fields, EntityTypeInterface $entity_type, string $bundle): void {
    $ruleset_name = $entity_type->id() . '_' . $bundle;
    $ruleset = $this->entityTypeManager->getStorage('field_validation_rule_set')->load($ruleset_name);
    if (!$ruleset) {
      return;
    }

    foreach ($ruleset->getFieldValidationRules() as $field_validation_rule) {
      $field_name = $field_validation_rule->getFieldName();
      if (!isset($fields[$field_name])) {
        continue;
      }
      $is_constraint_rule = ($field_validation_rule instanceof ConstraintFieldValidationRuleBase);
      $validate_mode = $field_validation_rule->getConfiguration()['data']['validate_mode'] ?? "default";
      if ($is_constraint_rule && $validate_mode == "direct") {
        $constraint_name = $field_validation_rule->getConstraintName();
        $constraint_options = $field_validation_rule->getConstraintOptions();
        if ($field_constraint_name = $field_validation_rule->getDirectFieldConstraintName()) {
          $fields[$field_name]->addConstraint($field_constraint_name, $constraint_options);
        }
        elseif ($field_validation_rule->isPropertyConstraint()) {
          $property = $field_validation_rule->getColumn() ?? "value";
          $fields[$field_name]->addPropertyConstraints($property, [$constraint_name => $constraint_options]);
        }
        else {
          $fields[$field_name]->addConstraint($constraint_name, $constraint_options);
        }
      }
      else {
        $fields[$field_name]->addConstraint('FieldValidationConstraint', [
          'ruleset_name' => $ruleset_name,
          'rule_uuid' => '',
        ]);
      }
    }
  }

  /**
   * Implements hook_entity_base_field_info_alter().
   */
  #[Hook('entity_base_field_info_alter')]
  public function entityBaseFieldInfoAlter(array &$fields, EntityTypeInterface $entity_type): void {
    $rulesets = $this->entityTypeManager->getStorage('field_validation_rule_set')->loadByProperties(['entity_type' => $entity_type->id()]);
    foreach ($rulesets as $ruleset_name => $ruleset) {
      foreach ($ruleset->getFieldValidationRules() as $field_validation_rule) {
        $field_name = $field_validation_rule->getFieldName();
        if (isset($fields[$field_name])) {
          $fields[$field_name]->addConstraint('FieldValidationConstraint', [
            'ruleset_name' => $ruleset_name,
            'rule_uuid' => '',
          ]);
        }
      }
    }
  }

}
