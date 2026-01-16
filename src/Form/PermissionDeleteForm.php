<?php

namespace Drupal\bbperm\Form;

use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Confirmation form for deleting a permission.
 */
class PermissionDeleteForm extends ConfirmFormBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The permission ID.
   *
   * @var int
   */
  protected $id;

  /**
   * The permission record.
   *
   * @var object
   */
  protected $record;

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
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'bbperm_permission_delete_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $id = NULL) {
    $this->id = $id;
    
    $this->record = $this->database->select('bbperm_permission_config', 'bpc')
      ->fields('bpc')
      ->condition('id', $id)
      ->execute()
      ->fetchObject();

    if (!$this->record) {
      $this->messenger()->addError($this->t('Permission not found.'));
      return $this->redirect('bbperm.permission_list');
    }

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion() {
    return $this->t('Are you sure you want to delete the permission %name?', [
      '%name' => $this->record->title,
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl() {
    return new Url('bbperm.permission_list');
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->database->delete('bbperm_permission_config')
      ->condition('id', $this->id)
      ->execute();

    $this->messenger()->addMessage($this->t('Permission %name has been deleted.', [
      '%name' => $this->record->title,
    ]));

    // Clear cache so permissions are updated
    drupal_flush_all_caches();

    $form_state->setRedirect('bbperm.permission_list');
  }

}
