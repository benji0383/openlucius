<?php

declare(strict_types=1);

namespace Drupal\ol_ai\Services;

use Drupal\Core\Database\Connection;
use Drupal\Core\Database\Query\SelectInterface;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\Url;

/**
 * Read-only, group-scoped access to OpenLucius content for the AI chat.
 *
 * OpenLucius entity access handlers only check permissions; group isolation
 * is enforced in controllers. Every query in this class is therefore
 * explicitly restricted to the groups the current user is a member of, the
 * same scoping used by the site search (OlGroups::getUserGroupsIds()).
 * Never expose generic entity tools to end-users instead of this service.
 */
class OlAiContent {

  /**
   * Maximum number of items any list method returns.
   */
  public const MAX_LIMIT = 25;

  /**
   * Supported content types.
   *
   * Keys are the names exposed to the AI. 'table' is the base table, 'body'
   * the text column (NULL if none), 'path' the frontend path pattern and
   * 'comment_type' the ol_comment.entity_type value for comments on it.
   */
  public const TYPES = [
    'message' => [
      'table' => 'ol_message',
      'body' => 'body',
      'path' => '/group/{gid}/messages/{id}',
      'comment_type' => 'message',
    ],
    'task' => [
      'table' => 'ol_task',
      'body' => 'description',
      'path' => '/group/{gid}/board/task/{id}/open',
      'comment_type' => 'task',
    ],
    'post' => [
      'table' => 'ol_post',
      'body' => 'body',
      'path' => '/group/{gid}/posts',
      'comment_type' => 'post',
    ],
    'notebook' => [
      'table' => 'ol_text_doc',
      'body' => 'body',
      'path' => '/group/{gid}/notebooks/text_doc/{id}',
      'comment_type' => 'text_doc',
    ],
    'file' => [
      'table' => 'ol_file',
      'body' => NULL,
      'path' => '/group/{gid}/files',
      'comment_type' => NULL,
    ],
    'story' => [
      'table' => 'ol_story',
      'body' => 'body',
      'path' => '/group/{gid}/stream',
      'comment_type' => NULL,
    ],
  ];

  /**
   * File reference types that are UI images, not user documents.
   */
  protected const HIDDEN_FILE_TYPES = ['group_header', 'home_header', 'inline_image'];

  /**
   * Per-request cache of the current user's group IDs.
   *
   * @var int[]|null
   */
  protected ?array $groupIds = NULL;

  public function __construct(
    protected Connection $database,
    protected AccountProxyInterface $currentUser,
    protected DateFormatterInterface $dateFormatter,
  ) {}

  /**
   * Returns the IDs of the groups the current user is a member of.
   *
   * @return int[]
   *   Group IDs; empty for anonymous users or users without groups.
   */
  public function getUserGroupIds(): array {
    if ($this->groupIds === NULL) {
      $this->groupIds = [];
      if ($this->currentUser->isAuthenticated()) {
        $query = $this->database->select('ol_group_user', 'gu');
        $query->addField('gu', 'group_id');
        $query->condition('gu.member_uid', $this->currentUser->id());
        $this->groupIds = array_map('intval', $query->execute()->fetchCol());
      }
    }
    return $this->groupIds;
  }

  /**
   * Resolves the group IDs to query, validating an optional group filter.
   *
   * @param int|null $group_id
   *   Optional group to restrict to.
   *
   * @return int[]
   *   Allowed group IDs (empty means: nothing may be returned).
   */
  protected function scopeGroups(?int $group_id): array {
    $groups = $this->getUserGroupIds();
    if ($group_id) {
      return in_array($group_id, $groups, TRUE) ? [$group_id] : [];
    }
    return $groups;
  }

  /**
   * Lists the current user's groups.
   */
  public function listGroups(): array {
    $groups = $this->getUserGroupIds();
    if (!$groups) {
      return [];
    }
    $query = $this->database->select('ol_group', 'g');
    $query->fields('g', ['id', 'name', 'type', 'status']);
    $query->condition('g.id', $groups, 'IN');
    $query->orderBy('g.name');
    $rows = [];
    foreach ($query->execute() as $row) {
      $rows[] = [
        'group_id' => (int) $row->id,
        'name' => $row->name,
        'type' => $row->type,
        'archived' => !$row->status,
        'url' => $this->url('/group/{gid}/stream', (int) $row->id, 0),
      ];
    }
    return $rows;
  }

  /**
   * Searches content by keyword in the current user's groups.
   *
   * @param string|null $keywords
   *   Words to search for in title and body; empty returns the newest items.
   * @param string|null $type
   *   One of the TYPES keys, 'comment', or NULL for all types.
   * @param int|null $group_id
   *   Optional group filter.
   * @param int $limit
   *   Maximum number of results.
   */
  public function search(?string $keywords, ?string $type, ?int $group_id, int $limit = 10): array {
    $groups = $this->scopeGroups($group_id);
    if (!$groups) {
      return [];
    }
    $limit = $this->limit($limit);
    $types = $type ? [$type] : array_merge(array_keys(self::TYPES), ['comment']);
    $results = [];
    foreach ($types as $content_type) {
      if ($content_type === 'comment') {
        $results = array_merge($results, $this->searchComments($keywords, $groups, $limit));
      }
      elseif (isset(self::TYPES[$content_type])) {
        $results = array_merge($results, $this->searchType($content_type, $keywords, $groups, $limit));
      }
    }
    usort($results, fn($a, $b) => $b['_created'] <=> $a['_created']);
    $results = array_slice($results, 0, $limit);
    return array_map(function ($row) {
      unset($row['_created']);
      return $row;
    }, $results);
  }

  /**
   * Searches a single content type.
   */
  protected function searchType(string $type, ?string $keywords, array $groups, int $limit): array {
    $info = self::TYPES[$type];
    $query = $this->baseQuery($info['table'], $groups);
    if ($info['body']) {
      $query->addField('c', $info['body'], 'body');
    }
    if ($type === 'file') {
      $query->condition('c.entity_type', self::HIDDEN_FILE_TYPES, 'NOT IN');
    }
    if ($type === 'task') {
      $query->addField('c', 'done');
    }
    $this->addKeywords($query, $keywords, $info['body'] ? ['c.name', 'c.' . $info['body']] : ['c.name']);
    $query->orderBy('c.created', 'DESC');
    $query->range(0, $limit);

    $rows = [];
    foreach ($query->execute() as $row) {
      $item = [
        'type' => $type,
        'id' => (int) $row->id,
        'title' => $row->name,
        'group' => $row->group_name,
        'group_id' => (int) $row->group_id,
        'author' => $row->author,
        'created' => $this->date((int) $row->created),
      ];
      if ($type === 'task') {
        $item['completed'] = (bool) $row->done;
      }
      if (!empty($row->body)) {
        $item['snippet'] = $this->plain($row->body, 300);
      }
      $item['url'] = $this->url($info['path'], (int) $row->group_id, (int) $row->id);
      $item['_created'] = (int) $row->created;
      $rows[] = $item;
    }
    return $rows;
  }

  /**
   * Searches comments, respecting private comments.
   */
  protected function searchComments(?string $keywords, array $groups, int $limit): array {
    $query = $this->baseQuery('ol_comment', $groups);
    $query->fields('c', ['body', 'entity_id', 'entity_type']);
    $this->addPrivacyCondition($query);
    $this->addKeywords($query, $keywords, ['c.body']);
    $query->orderBy('c.created', 'DESC');
    $query->range(0, $limit);

    $rows = [];
    foreach ($query->execute() as $row) {
      $parent_type = $this->typeForCommentType($row->entity_type);
      $rows[] = [
        'type' => 'comment',
        'id' => (int) $row->id,
        'on' => $parent_type ? ['type' => $parent_type, 'id' => (int) $row->entity_id] : NULL,
        'group' => $row->group_name,
        'group_id' => (int) $row->group_id,
        'author' => $row->author,
        'created' => $this->date((int) $row->created),
        'snippet' => $this->plain($row->body, 300),
        'url' => $parent_type ? $this->url(self::TYPES[$parent_type]['path'], (int) $row->group_id, (int) $row->entity_id) : NULL,
        '_created' => (int) $row->created,
      ];
    }
    return $rows;
  }

  /**
   * Loads a single item with its full text and visible comments.
   *
   * @return array|null
   *   The item, or NULL if it does not exist or is not accessible.
   */
  public function getItem(string $type, int $id): ?array {
    if (!isset(self::TYPES[$type]) || !($groups = $this->getUserGroupIds())) {
      return NULL;
    }
    $info = self::TYPES[$type];
    $query = $this->baseQuery($info['table'], $groups);
    $query->condition('c.id', $id);
    if ($info['body']) {
      $query->addField('c', $info['body'], 'body');
    }
    if ($type === 'task') {
      $query->fields('c', ['done', 'due_date', 'assignee_uid', 'column']);
      $query->leftJoin('users_field_data', 'au', 'au.uid = c.assignee_uid');
      $query->addField('au', 'name', 'assignee');
    }
    if ($type === 'file') {
      $query->condition('c.entity_type', self::HIDDEN_FILE_TYPES, 'NOT IN');
    }
    $row = $query->execute()->fetchObject();
    if (!$row) {
      return NULL;
    }

    $item = [
      'type' => $type,
      'id' => (int) $row->id,
      'title' => $row->name,
      'group' => $row->group_name,
      'group_id' => (int) $row->group_id,
      'author' => $row->author,
      'created' => $this->date((int) $row->created),
      'changed' => $this->date((int) $row->changed),
    ];
    if ($type === 'task') {
      $item['completed'] = (bool) $row->done;
      $item['label_color'] = $row->column;
      $item['assignee'] = $row->assignee ?: NULL;
      $item['due_date'] = $row->due_date ? $this->date((int) $row->due_date, 'Y-m-d') : NULL;
    }
    if (!empty($row->body)) {
      $item['text'] = $this->plain($row->body, 8000);
    }
    if ($info['comment_type']) {
      $item['comments'] = $this->getComments($info['comment_type'], (int) $row->id, $groups);
    }
    $item['url'] = $this->url($info['path'], (int) $row->group_id, (int) $row->id);
    return $item;
  }

  /**
   * Returns visible comments on an item, oldest first.
   */
  protected function getComments(string $comment_type, int $entity_id, array $groups): array {
    $query = $this->baseQuery('ol_comment', $groups);
    $query->fields('c', ['body']);
    $query->condition('c.entity_type', $comment_type);
    $query->condition('c.entity_id', $entity_id);
    $this->addPrivacyCondition($query);
    $query->orderBy('c.created');
    $query->range(0, 50);
    $comments = [];
    foreach ($query->execute() as $row) {
      $comments[] = [
        'author' => $row->author,
        'created' => $this->date((int) $row->created),
        'text' => $this->plain($row->body, 1500),
      ];
    }
    return $comments;
  }

  /**
   * Returns recent activity stream items in the user's groups.
   */
  public function recentActivity(?int $group_id, int $limit = 10): array {
    $groups = $this->scopeGroups($group_id);
    if (!$groups) {
      return [];
    }
    $query = $this->database->select('ol_stream_item', 's');
    $query->fields('s', ['name', 'stream_body', 'group_id', 'entity_type', 'entity_id', 'created']);
    $query->condition('s.status', 1);
    $query->condition('s.group_id', $groups, 'IN');
    $query->join('ol_group', 'g', 'g.id = s.group_id');
    $query->addField('g', 'name', 'group_name');
    $query->leftJoin('users_field_data', 'u', 'u.uid = s.user_id');
    $query->addField('u', 'name', 'author');
    $query->orderBy('s.created', 'DESC');
    $query->orderBy('s.id', 'DESC');
    $query->range(0, $this->limit($limit));
    $rows = [];
    foreach ($query->execute() as $row) {
      $rows[] = [
        'when' => $this->date((int) $row->created),
        'who' => $row->author,
        'action' => str_replace('_', ' ', $row->name),
        'group' => $row->group_name,
        'group_id' => (int) $row->group_id,
        'details' => $this->plain((string) $row->stream_body, 200),
      ];
    }
    return $rows;
  }

  /**
   * Returns tasks assigned to the current user.
   */
  public function myTasks(bool $include_completed, int $limit = 20): array {
    $groups = $this->getUserGroupIds();
    if (!$groups) {
      return [];
    }
    $query = $this->baseQuery('ol_task', $groups);
    $query->fields('c', ['done', 'due_date', 'column']);
    $query->condition('c.assignee_uid', $this->currentUser->id());
    if (!$include_completed) {
      $query->condition('c.done', 1, '<>');
    }
    $query->orderBy('c.done');
    $query->orderBy('c.changed', 'DESC');
    $query->range(0, $this->limit($limit));
    $rows = [];
    foreach ($query->execute() as $row) {
      $rows[] = [
        'id' => (int) $row->id,
        'title' => $row->name,
        'group' => $row->group_name,
        'completed' => (bool) $row->done,
        'due_date' => $row->due_date ? $this->date((int) $row->due_date, 'Y-m-d') : NULL,
        'label_color' => $row->column,
        'url' => $this->url(self::TYPES['task']['path'], (int) $row->group_id, (int) $row->id),
      ];
    }
    return $rows;
  }

  /**
   * Builds a select on a content table, scoped to groups and published items.
   */
  protected function baseQuery(string $table, array $groups): SelectInterface {
    $query = $this->database->select($table, 'c');
    $query->fields('c', ['id', 'name', 'group_id', 'created', 'changed']);
    $query->condition('c.status', 1);
    $query->condition('c.group_id', $groups, 'IN');
    $query->join('ol_group', 'g', 'g.id = c.group_id');
    $query->addField('g', 'name', 'group_name');
    $query->leftJoin('users_field_data', 'u', 'u.uid = c.user_id');
    $query->addField('u', 'name', 'author');
    return $query;
  }

  /**
   * Restricts private comments to their author and the group owner.
   *
   * Mirrors OlComments::getComments().
   */
  protected function addPrivacyCondition(SelectInterface $query): void {
    $uid = $this->currentUser->id();
    $query->condition($query->orConditionGroup()
      ->condition('c.privacy', 1, '<>')
      ->isNull('c.privacy')
      ->condition('c.user_id', $uid)
      ->condition('g.user_id', $uid)
    );
  }

  /**
   * Adds an AND-of-words LIKE search over the given columns.
   */
  protected function addKeywords(SelectInterface $query, ?string $keywords, array $columns): void {
    $words = array_slice(array_filter(preg_split('/\s+/', trim((string) $keywords))), 0, 8);
    foreach ($words as $word) {
      $like = '%' . $this->database->escapeLike(mb_substr($word, 0, 64)) . '%';
      $or = $query->orConditionGroup();
      foreach ($columns as $column) {
        $or->condition($column, $like, 'LIKE');
      }
      $query->condition($or);
    }
  }

  /**
   * Maps an ol_comment.entity_type value to an exposed content type.
   */
  protected function typeForCommentType(string $comment_type): ?string {
    foreach (self::TYPES as $type => $info) {
      if ($info['comment_type'] === $comment_type) {
        return $type;
      }
    }
    return NULL;
  }

  /**
   * Converts stored HTML to trimmed plain text.
   */
  protected function plain(string $html, int $max): string {
    $text = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</li>'], "\n", $html)), ENT_QUOTES | ENT_HTML5);
    $text = trim(preg_replace("/[ \t]+/", ' ', preg_replace("/\n\s*\n+/", "\n", $text)));
    return mb_strlen($text) > $max ? mb_substr($text, 0, $max) . '…' : $text;
  }

  /**
   * Formats a timestamp in the current user's timezone.
   */
  protected function date(int $timestamp, string $format = 'Y-m-d H:i'): string {
    return $this->dateFormatter->format($timestamp, 'custom', $format);
  }

  /**
   * Builds an absolute frontend URL.
   */
  protected function url(string $pattern, int $gid, int $id): string {
    $path = str_replace(['{gid}', '{id}'], [(string) $gid, (string) $id], $pattern);
    return Url::fromUserInput($path, ['absolute' => TRUE])->toString();
  }

  /**
   * Clamps a requested limit.
   */
  protected function limit(int $limit): int {
    return max(1, min(self::MAX_LIMIT, $limit ?: 10));
  }

}
