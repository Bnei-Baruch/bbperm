<?php

namespace Drupal\bbperm\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for listing permission configurations.
 */
class PermissionListController extends ControllerBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructor.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('database')
    );
  }

  /**
   * Displays the permission list.
   */
  public function listPermissions() {
    $header = [
      'name' => $this->t('Machine Name'),
      'title' => $this->t('Title'),
      'category' => $this->t('Category'),
      'status' => $this->t('Status'),
      'restricted' => $this->t('Restricted'),
      'operations' => $this->t('Operations'),
    ];

    $rows = [];
    
    $results = $this->database->select('bbperm_permission_config', 'bpc')
      ->fields('bpc')
      ->orderBy('category')
      ->orderBy('weight')
      ->execute();

    foreach ($results as $record) {
      $edit_url = Url::fromRoute('bbperm.permission_edit', ['id' => $record->id]);
      $delete_url = Url::fromRoute('bbperm.permission_delete', ['id' => $record->id]);

      $rows[] = [
        'name' => $record->name,
        'title' => $record->title,
        'category' => $record->category,
        'status' => $record->status ? $this->t('Active') : $this->t('Inactive'),
        'restricted' => $record->restricted ? $this->t('Yes') : $this->t('No'),
        'operations' => [
          'data' => [
            '#type' => 'operations',
            '#links' => [
              'edit' => [
                'title' => $this->t('Edit'),
                'url' => $edit_url,
              ],
              'delete' => [
                'title' => $this->t('Delete'),
                'url' => $delete_url,
              ],
            ],
          ],
        ],
      ];
    }

    $build['add_link'] = [
      '#type' => 'link',
      '#title' => $this->t('Add new permission'),
      '#url' => Url::fromRoute('bbperm.permission_add'),
      '#attributes' => ['class' => ['button', 'button--primary']],
      '#prefix' => '<div class="action-links">',
      '#suffix' => '</div>',
    ];

    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#empty' => $this->t('No permissions found. <a href="@add">Add a permission</a>.', [
        '@add' => Url::fromRoute('bbperm.permission_add')->toString(),
      ]),
    ];

    return $build;
  }

}
