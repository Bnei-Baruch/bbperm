<?php

namespace Drupal\bbperm\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Database\Connection;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Form for adding/editing permission configurations.
 */
class PermissionConfigForm extends FormBase {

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
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'bbperm_permission_config_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $id = NULL) {
    $record = NULL;
    
    // If editing, load existing record
    if ($id) {
      $record = $this->database->select('bbperm_permission_config', 'bpc')
        ->fields('bpc')
        ->condition('id', $id)
        ->execute()
        ->fetchObject();
    }

    $form['name'] = [
      '#type' => 'machine_name',
      '#title' => $this->t('Machine name'),
      '#default_value' => $record ? $record->name : '',
      '#required' => TRUE,
      '#disabled' => $id ? TRUE : FALSE, // Can't change machine name when editing
      '#machine_name' => [
        'exists' => [$this, 'permissionExists'],
      ],
    ];

    $form['title'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Title'),
      '#default_value' => $record ? $record->title : '',
      '#required' => TRUE,
      '#maxlength' => 255,
    ];

    $form['description'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Description'),
      '#default_value' => $record ? $record->description : '',
      '#rows' => 3,
    ];

    $form['category'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Category'),
      '#default_value' => $record ? $record->category : '',
      '#required' => TRUE,
      '#maxlength' => 128,
    ];

    $form['restricted'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Restricted permission'),
      '#description' => $this->t('Check if this is a dangerous/restricted permission.'),
      '#default_value' => $record ? $record->restricted : 0,
    ];

    $form['status'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Active'),
      '#description' => $this->t('Only active permissions are available.'),
      '#default_value' => $record ? $record->status : 1,
    ];

    $form['weight'] = [
      '#type' => 'number',
      '#title' => $this->t('Weight'),
      '#default_value' => $record ? $record->weight : 0,
    ];

    $form['id'] = [
      '#type' => 'hidden',
      '#value' => $id,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $id ? $this->t('Update') : $this->t('Save'),
      '#button_type' => 'primary',
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => \Drupal\Core\Url::fromRoute('bbperm.permission_list'),
      '#attributes' => ['class' => ['button']],
    ];

    return $form;
  }

  /**
   * Check if permission name already exists.
   */
  public function permissionExists($name) {
    $exists = $this->database->select('bbperm_permission_config', 'bpc')
      ->fields('bpc', ['id'])
      ->condition('name', $name)
      ->execute()
      ->fetchField();
    
    return (bool) $exists;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $id = $form_state->getValue('id');
    $time = \Drupal::time()->getRequestTime();

    $fields = [
      'name' => $form_state->getValue('name'),
      'title' => $form_state->getValue('title'),
      'description' => $form_state->getValue('description'),
      'category' => $form_state->getValue('category'),
      'restricted' => $form_state->getValue('restricted') ? 1 : 0,
      'status' => $form_state->getValue('status') ? 1 : 0,
      'weight' => $form_state->getValue('weight'),
      'changed' => $time,
    ];

    if ($id) {
      // Update existing record
      $this->database->update('bbperm_permission_config')
        ->fields($fields)
        ->condition('id', $id)
        ->execute();
      
      $this->messenger()->addMessage($this->t('Permission updated successfully.'));
    }
    else {
      // Insert new record
      $fields['created'] = $time;
      
      $this->database->insert('bbperm_permission_config')
        ->fields($fields)
        ->execute();
      
      $this->messenger()->addMessage($this->t('Permission created successfully.'));
    }

    // Clear cache so new permissions are recognized
    drupal_flush_all_caches();

    // Redirect to list page
    $form_state->setRedirect('bbperm.permission_list');
  }

}
