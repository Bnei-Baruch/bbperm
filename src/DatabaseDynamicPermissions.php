<?php

namespace Drupal\bbperm;

use Drupal\Core\Database\Connection;

/**
 * Generates permissions based on database records.
 */
class DatabaseDynamicPermissions {

  /**
   * The database connection.
   *
   * @var |Drupal|Core|Database\Connection
   */
  protected $database;

  /**
   * Constructor.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * Returns permissions based on custom database table.
   *
   * @return array
   *   Array of permissions.
   */
  public function permissions(): array {
    $permissions = [];

    // Query custom table for permission data
    $query = $this->database->select('bbperm_permission_config', 'bbpc')
      ->fields('bbpc', ['id', 'name', 'title', 'description', 'restricted'])
      ->condition('status', 1)
      ->execute();

    foreach ($query as $record) {
      $permissions[$record->name] = [
        'title' => $record->title,
        'description' => $record->description,
      ];
    }

    return $permissions;
  }
}
