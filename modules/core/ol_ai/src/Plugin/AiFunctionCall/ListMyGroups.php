<?php

declare(strict_types=1);

namespace Drupal\ol_ai\Plugin\AiFunctionCall;

use Drupal\ai\Attribute\FunctionCall;

/**
 * Lists the groups the current user is a member of.
 */
#[FunctionCall(
  id: 'ol_ai:list_my_groups',
  function_name: 'ol_list_my_groups',
  name: 'OpenLucius: list my groups',
  description: 'Lists the OpenLucius groups (teams/projects) the current user is a member of, with their group_id. Use the group_id to filter other tools.',
  group: 'information_tools',
)]
class ListMyGroups extends OlAiFunctionCallBase {

  /**
   * {@inheritdoc}
   */
  public function execute() {
    $this->setResult($this->content->listGroups(), 'You are not a member of any group.');
  }

}
