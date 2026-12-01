<?php

declare(strict_types=1);

namespace Drupal\ol_ai\Plugin\AiFunctionCall;

use Drupal\Core\Plugin\Context\ContextDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\ai\Attribute\FunctionCall;

/**
 * Loads one OpenLucius item with full text and comments.
 */
#[FunctionCall(
  id: 'ol_ai:get_item',
  function_name: 'ol_get_item',
  name: 'OpenLucius: get item',
  description: 'Returns the full text, metadata and visible comments of a single message, task, post, notebook, file or story, by type and id (as returned by ol_search_content).',
  group: 'information_tools',
  context_definitions: [
    'content_type' => new ContextDefinition(
      data_type: 'string',
      label: new TranslatableMarkup('Content type'),
      required: TRUE,
      constraints: [
        'AllowedValues' => ['message', 'task', 'post', 'notebook', 'file', 'story'],
      ],
    ),
    'id' => new ContextDefinition(
      data_type: 'integer',
      label: new TranslatableMarkup('ID'),
      required: TRUE,
    ),
  ],
)]
class GetItem extends OlAiFunctionCallBase {

  /**
   * {@inheritdoc}
   */
  public function execute() {
    $id = $this->intValue('id');
    $item = $id ? $this->content->getItem((string) $this->getContextValue('content_type'), $id) : NULL;
    $this->setResult($item ?? [], 'Item not found, or it is not in one of your groups.');
  }

}
