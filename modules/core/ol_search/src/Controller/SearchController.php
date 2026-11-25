<?php

namespace Drupal\ol_search\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\ol_search\Form\OlSearchForm;
use Drupal\ol_search\Services\OlSearch;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for handling search page requests.
 */
class SearchController extends ControllerBase {

  /**
   * Search service.
   *
   * @var \Drupal\ol_search\Services\OlSearch
   */
  protected $search;

  /**
   * {@inheritdoc}
   */
  public function __construct(OlSearch $search) {
    $this->search = $search;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('ol_search.search')
    );
  }

  /**
   * Render the search page with results.
   *
   * @param string|null $term
   *   The search term.
   *
   * @return array
   *   A render array for the search page.
   */
  public function getSearchPage($term = NULL) {

    // Get vars.
    $search_form = \Drupal::formBuilder()->getForm(OlSearchForm::class, $term);
    $rendered_results = '';
    $total_result = '-1';

    // Get results.
    if ($term != NULL) {
      // Pager initialize.
      $pager_parameters = \Drupal::service('pager.parameters');
      $page = $pager_parameters->findPage();
      $num_per_page = 10;
      $offset = $num_per_page * $page;

      // Query and render search results.
      $items = $this->search->getSearchResults($term, $num_per_page, $offset);
      $rendered_results = $this->search->renderSearchResults($items);

      // Pager, now that we have the total number of results.
      $total_result = $this->search->getSearchResults($term, NULL, NULL, TRUE);
      $pager_manager = \Drupal::service('pager.manager');
      $pager = $pager_manager->createPager($total_result, $num_per_page);
      $pager->getCurrentPage();
    }

    $theme_vars = [
      'rendered_results' => $rendered_results,
      'search_form' => $search_form,
      'total_result' => $total_result,
    ];
    // Create a render array with the search results.
    $render[] = [
      '#theme' => 'search_page',
      '#vars' => $theme_vars,
      '#type' => 'remote',
      '#attached' => [
        'library' => [
          'ol_search/search',
        ],
        'drupalSettings' => [
          'search_term' => explode(' ', $term),
        ],
      ],
    ];
    // Add the pager to the render array, and return.
    $render[] = ['#type' => 'pager'];
    $render['#cache']['max-age'] = 0;
    return $render;
  }

}
