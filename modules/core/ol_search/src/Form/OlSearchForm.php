<?php

namespace Drupal\ol_search\Form;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Routing\TrustedRedirectResponse;

/**
 * Form for full-page search results.
 */
class OlSearchForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'ol_search_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $term = NULL) {

    $form['name'] = [
      '#prefix' => '<div class="row"><div class="col-12 col-md-7 offset-md-2"><div class="form-group">',
      '#type' => 'textfield',
      '#default_value' => $term,
      '#required' => TRUE,
      '#attributes' => [
        'placeholder' => t('What are you looking for..?'),
        'class' => ['form-control form-control-lg m-0'],
      ],
      '#weight' => '20',
      '#suffix' => '</div></div>',
    ];
    $form['submit'] = [
      '#prefix' => '<div class="col-12 col-md-3"><div class="form-group">',
      '#type' => 'submit',
      '#weight' => '40',
      '#attributes' => ['class' => ['btn btn-success btn-lg', 'form-control form-control-lg']],
      '#value' => $this->t('Search'),
      '#suffix' => '</div></div></div>',
    ];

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
