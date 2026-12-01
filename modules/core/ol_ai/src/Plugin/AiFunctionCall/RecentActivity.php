<?php

declare(strict_types=1);

namespace Drupal\ol_ai\Plugin\AiFunctionCall;

use Drupal\Core\Plugin\Context\ContextDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\ai\Attribute\FunctionCall;

/**
 * Lists recent activity in the current user's groups.
 */
#[FunctionCall(
  id: 'ol_ai:recent_activity',
  function_name: 'ol_recent_activity',
  name: 'OpenLucius: recent activity',
  description: 'Returns the activity stream (what happened, by whom, when) in the groups the current user belongs to, newest first. Use for questions like "what is new" or "what happened this week".',
  group: 'information_tools',
  context_definitions: [
    'group_id' => new ContextDefinition(
      data_type: 'integer',
      label: new TranslatableMarkup('Group ID'),
      description: new TranslatableMarkup('Restrict to one group (see ol_list_my_groups). Optional.'),
      required: FALSE,
    ),
    'limit' => new ContextDefinition(
      data_type: 'integer',
      label: new TranslatableMarkup('Limit'),
      description: new TranslatableMarkup('Number of activity items, 1-25. Default 10.'),
      required: FALSE,
    ),
  ],
)]
class RecentActivity extends OlAiFunctionCallBase {

  /**
   * {@inheritdoc}
   */
  public function execute() {
    $rows = $this->content->recentActivity($this->intValue('group_id'), $this->intValue('limit') ?? 10);
    $this->setResult($rows, 'No recent activity in your groups.');
  }

}
