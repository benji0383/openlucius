<?php

namespace Drupal\ol_search\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Routing\TrustedRedirectResponse;

/**
 * Form for navigation search in the main header.
 */
class OlSearchNavForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'ol_search_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {

    $form['name'] = [
      '#type' => 'textfield',
      '#required' => TRUE,
      '#attributes' => [
        'placeholder' => t('Search...'),
        'type' => 'search',
        'aria-label' => 'Search',
        'size' => '25',
        'class' => ['form-control mr-3 my-0 main-nav-search'],
      ],
      '#weight' => '20',
    ];
    $form['submit'] = [
      '#type' => 'submit',
      '#attributes' => ['class' => ['hidden']],
    ];
    $form['#attributes'] = ['class' => 'form-inline'];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);

    $name = Html::escape($form_state->getValue('name'));

    if (strlen($name) < 2) {
      // Set an error for the form element with a key of "title".
      $form_state->setErrorByName('name', $this->t('Search term must be at least 2 characters long.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    global $base_url;
    $name = Html::escape($form_state->getValue('name'));
    $response = new TrustedRedirectResponse($base_url . '/search/' . $name);
    $response->send();
  }

}
