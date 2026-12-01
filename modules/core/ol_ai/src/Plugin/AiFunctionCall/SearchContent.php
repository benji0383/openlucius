<?php

declare(strict_types=1);

namespace Drupal\ol_ai\Plugin\AiFunctionCall;

use Drupal\Core\Plugin\Context\ContextDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\ai\Attribute\FunctionCall;

/**
 * Searches OpenLucius content in the current user's groups.
 */
#[FunctionCall(
  id: 'ol_ai:search_content',
  function_name: 'ol_search_content',
  name: 'OpenLucius: search content',
  description: 'Searches messages, tasks, posts, notebooks, files, stories and comments in the groups the current user belongs to. All keywords must match (title or text). Leave keywords empty to get the newest items. Results are newest first and contain a short snippet; use ol_get_item for the full text and comments.',
  group: 'information_tools',
  context_definitions: [
    'keywords' => new ContextDefinition(
      data_type: 'string',
      label: new TranslatableMarkup('Keywords'),
      description: new TranslatableMarkup('Space-separated words that must all appear. Use the language of the content. Optional.'),
      required: FALSE,
    ),
    'content_type' => new ContextDefinition(
      data_type: 'string',
      label: new TranslatableMarkup('Content type'),
      description: new TranslatableMarkup('Restrict to one type. Omit to search all types.'),
      required: FALSE,
      constraints: [
        'AllowedValues' => ['message', 'task', 'post', 'notebook', 'file', 'story', 'comment'],
      ],
    ),
    'group_id' => new ContextDefinition(
      data_type: 'integer',
      label: new TranslatableMarkup('Group ID'),
      description: new TranslatableMarkup('Restrict to one group (see ol_list_my_groups). Optional.'),
      required: FALSE,
    ),
    'limit' => new ContextDefinition(
      data_type: 'integer',
      label: new TranslatableMarkup('Limit'),
      description: new TranslatableMarkup('Maximum number of results, 1-25. Default 10.'),
      required: FALSE,
    ),
  ],
)]
class SearchContent extends OlAiFunctionCallBase {

  /**
   * {@inheritdoc}
   */
  public function execute() {
    $type = $this->getContextValue('content_type') ?: NULL;
    $results = $this->content->search(
      $this->getContextValue('keywords'),
      $type,
      $this->intValue('group_id'),
      $this->intValue('limit') ?? 10,
    );
    $this->setResult($results, 'No matching content found in your groups.');
  }

}
