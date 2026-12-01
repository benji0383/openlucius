<?php

declare(strict_types=1);

namespace Drupal\ol_ai\Plugin\AiFunctionCall;

use Drupal\Core\Plugin\Context\ContextDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\ai\Attribute\FunctionCall;

/**
 * Lists tasks assigned to the current user.
 */
#[FunctionCall(
  id: 'ol_ai:my_tasks',
  function_name: 'ol_my_tasks',
  name: 'OpenLucius: my tasks',
  description: 'Lists tasks assigned to the current user across their groups, open tasks first.',
  group: 'information_tools',
  context_definitions: [
    'include_completed' => new ContextDefinition(
      data_type: 'boolean',
      label: new TranslatableMarkup('Include completed'),
      description: new TranslatableMarkup('Also return completed tasks. Default false.'),
      required: FALSE,
    ),
    'limit' => new ContextDefinition(
      data_type: 'integer',
      label: new TranslatableMarkup('Limit'),
      description: new TranslatableMarkup('Maximum number of tasks, 1-25. Default 20.'),
      required: FALSE,
    ),
  ],
)]
class MyTasks extends OlAiFunctionCallBase {

  /**
   * {@inheritdoc}
   */
  public function execute() {
    $rows = $this->content->myTasks((bool) $this->getContextValue('include_completed'), $this->intValue('limit') ?? 20);
    $this->setResult($rows, 'You have no assigned tasks.');
  }

}
