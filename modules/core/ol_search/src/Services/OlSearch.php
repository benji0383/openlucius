<?php

namespace Drupal\ol_search\Services;

use Drupal\Core\Url;
use Drupal\search_api\Entity\Index;

/**
 * Service for managing search functionality.
 */
class OlSearch {

  /**
   * Groups service.
   *
   * @var mixed
   */
  protected $groups;

  /**
   * Members service.
   *
   * @var mixed
   */
  protected $members;

  /**
   * Renderer service.
   *
   * @var mixed
   */
  protected $renderer;

  /**
   * Files service.
   *
   * @var mixed
   */
  protected $files;

  /**
   * Comments service.
   *
   * @var mixed
   */
  protected $comments;

  /**
   * OlSearch constructor.
   *
   * @param mixed $groups
   *   Groups service.
   * @param mixed $members
   *   Members service.
   * @param mixed $renderer
   *   Renderer service.
   * @param mixed $files
   *   Files service.
   * @param mixed $comments
   *   Comments service.
   */
  public function __construct($groups, $members, $renderer, $files, $comments) {
    $this->groups = $groups;
    $this->members = $members;
    $this->renderer = $renderer;
    $this->files = $files;
    $this->comments = $comments;
  }

  /**
   * Render search results as HTML.
   *
   * @param array $items
   *   Array of search result items.
   *
   * @return string
   *   Rendered HTML string.
   *
   * @throws \Exception
   */
  public function renderSearchResults($items) {

    global $base_url;

    $search_html = '';
    // Loop through found items and build search items.
    foreach ($items as $item) {

      // Get global data for found item.
      $originalObject = $item->getOriginalObject();
      /** @var \Drupal\Core\Entity\EntityInterface $entity */
      $entity = $originalObject->getValue();
      $entity_type = $entity->getEntityTypeId();
      $body = $item->getExcerpt();

      // Build generic vars.
      $group_id = $entity->get('group_id')->getValue();
      $group_id = $group_id['0']['value'];
      $id = $entity->get('id')->getValue();
      $id = $id['0']['value'];
      $created = $entity->get('created')->getValue();
      $created = $created['0']['value'];
      $uid = $entity->get('user_id')->getValue();
      $uid = $uid['0']['target_id'];
      $group_name = $this->groups->getGroupName($group_id);
      $user_name = $this->members->getUserName($uid);
      $title = '';

      // Check if a hooked modules must be involved.
      $item = \Drupal::moduleHandler()->invokeAll('add_search_render_data', [$entity_type, $group_id, $id]);
      // Handle if there is a match in hooked module.
      if (!empty($item)) {
        $type = $item['type'];
        $link = $item['link'];
        $body = $item['body'];
        $title = $item['title'];
        // If hooked module uses 'name' or 'body' field, then it doesn't need an extra query there.
        // Leave 'title' or 'body' empty in hook, if will be added here.
        if (!array_key_exists('title', $item)) {
          $title = $entity->get('name')->getValue();
          $title = $title['0']['value'];
        }
        if (!array_key_exists('body', $item)) {
          $body = $entity->get('body')->getValue();
          $body = $body['0']['value'];
        }
      }

      // Handle core entities.

      // Chat item.
      if ($entity_type == 'ol_chat_item') {
        $type = t('Chat');
        $link = Url::fromRoute('ol_chat.group', ['gid' => $group_id])->toString();
        $body = $entity->get('chat_body')->getValue();
        $body = $body['0']['value'];
      }
      // Folder.
      if ($entity_type == 'ol_folder') {
        $type = t('Folder');
        $link = Url::fromRoute('ol_files.group_files', ['gid' => $group_id, 'folder' => $id])->toString();
        $title = $entity->get('name')->getValue();
        $title = $title['0']['value'];
      }
      // Handle file.
      if ($entity_type == 'ol_file') {
        $type = t('File');
        $title = $entity->get('name')->getValue();
        $title = $title['0']['value'];
        $file_id = $entity->get('file_id')->getValue();
        $file_id = $file_id['0']['value'];
        $uri = $this->files->getFileUri($file_id);
        $link = Url::fromUri(\Drupal::service('file_url_generator')->generateAbsoluteString($uri));
      }
      // Handle users.
      // @todo Implement user search results.
      if ($entity_type == 'user') {
        $type = t('User');
        $uid = $entity->get('uid')->getValue();
        $uid = $uid['0']['value'];
        $link = Url::fromRoute('ol_stream.user', ['uid' => $uid])->toString();
        $title = $entity->get('name')->getValue();
        $title = $title['0']['value'];
      }
      // Handle message.
      if ($entity_type == 'ol_message') {
        $type = t('Message');
        $link = Url::fromRoute('lus_message.message', ['gid' => $group_id, 'id' => $id])->toString();
        $title = $entity->get('name')->getValue();
        $title = $title['0']['value'];
        $body = $entity->get('body')->getValue();
        $body = $body['0']['value'];
      }
      // Handle post.
      // @todo Direct link to post instead of post list page, first make lus_post.post working.
      if ($entity_type == 'ol_post') {
        $type = t('Post');
        $title = $entity->get('name')->getValue();
        $title = $title['0']['value'];
        // Check if this is a homepage post in the 'global group'.
        // (This should be done more hardened.)
        if ($group_name === 'home_') {
          $link = Url::fromRoute('ol_main.home')->toString();
        }
        else {
          $link = Url::fromRoute('lus_post.posts', ['gid' => $group_id])->toString();
        }
        $body = $entity->get('body')->getValue();
        $body = $body['0']['value'];
      }
      // Handle text docs.
      if ($entity_type == 'ol_text_doc') {
        $type = t('Boook page');
        $link = Url::fromRoute('ol_text_docs.text_doc', ['gid' => $group_id, 'id' => $id])->toString();
        $title = $entity->get('name')->getValue();
        $title = $title['0']['value'];
        $body = $entity->get('body')->getValue();
        $body = $body['0']['value'];
      }

      // Handle comment.
      if ($entity_type == 'ol_comment') {
        // Get comment data.
        $comment_data = $this->comments->getCommentData($id);
        // Edge cases fallback.
        if (empty($comment_data->entity_type)) {
          break;
        }

        // Check if an external modules must be involved to generate link for this comment.
        $link_data = \Drupal::moduleHandler()->invokeAll('add_comment_links', [$comment_data, $group_id]);

        // Return if there is a $path for this comment found via above hook.
        if (!empty($link_data['path'])) {
          $link = $link_data['path'];
        }

        // Core comments.
        if ($comment_data->entity_type == 'post') {
          $link = Url::fromRoute('lus_post.posts', ['gid' => $group_id])->toString();
        }
        if ($comment_data->entity_type == 'message') {
          $link = Url::fromRoute('lus_message.message', ['gid' => $group_id, 'id' => $comment_data->entity_id])->toString();
        }
        if ($comment_data->entity_type == 'text_doc') {
          $link = Url::fromRoute('ol_text_docs.text_doc', ['gid' => $group_id, 'id' => $comment_data->entity_id])->toString();
        }
        // Additional comment vars.
        $type = t('Comment');
        if (!empty($body = $entity->get('body')->getValue())) {
          $body = $body['0']['value'];
        }
      }
      // Set vars for theming.
      if (!empty($body)) {
        $result_row_data['body'] = htmlspecialchars_decode(strip_tags($body), ENT_QUOTES);
      }
      $result_row_data['type'] = $type;
      $result_row_data['link'] = $link;
      $result_row_data['group_name'] = $group_name;
      $result_row_data['group_id'] = $group_id;
      $result_row_data['user_name'] = $user_name;
      $result_row_data['title'] = $title;
      $result_row_data['created'] = time_elapsed_string('@' . $created);
      $result_row_data['user_picture'] = $this->members->getUserPictureUrl($uid);

      // Render the html row.
      $render = ['#theme' => 'ol_search_result', '#vars' => $result_row_data];
      $search_html .= \Drupal::service('renderer')->render($render);
    }
    return $search_html;
  }

  /**
   * Get search results from the search index.
   *
   * @param string $term
   *   The search term.
   * @param int|null $num_per_page
   *   Number of results per page.
   * @param int|null $offset
   *   Offset for pagination.
   * @param bool $get_total
   *   Whether to return total count.
   *
   * @return mixed
   *   Search result items or count.
   */
  public function getSearchResults($term, $num_per_page = NULL, $offset = NULL, $get_total = FALSE) {

    // Get index.
    $index = Index::load('ol_general');
    $query = $index->query();

    // Change the parse mode for the search.
    $parse_mode = \Drupal::service('plugin.manager.search_api.parse_mode')
      ->createInstance('direct');
    $parse_mode->setConjunction('OR');
    $query->setParseMode($parse_mode);

    // Set fulltext search keywords and fields.
    $query->keys($term);
    // "   * If this is not called, all fulltext fields will be searched".
    // $query->setFulltextFields(['chat_body','comment_body','message_body','task_description','textdoc_body','post_body']);

    // Get current users groups and organization id's.
    $user_groups = array_keys($this->groups->getUserGroupsIds());

    // Add group condition.
    $conditions2 = $query->createConditionGroup('OR');
    $conditions2->addCondition('message_group_id', $user_groups, 'IN')
      ->addCondition('comment_group_id', $user_groups, 'IN')
      ->addCondition('file_group_id', $user_groups, 'IN')
      ->addCondition('folder_group_id', $user_groups, 'IN')
      ->addCondition('message_group_id', $user_groups, 'IN')
      ->addCondition('post_group_id', $user_groups, 'IN')
      ->addCondition('textdoc_group_id', $user_groups, 'IN');
    // @todo Make this hookable for plugin modules.

    $query->addConditionGroup($conditions2);

    // Pager.
    if ($get_total == FALSE) {
      $query->range($offset, $num_per_page);
    }

    // Add sorting.
    $query->sort('search_api_relevance', 'DESC');

    // Set additional options.
    // (In this case, retrieve facets, if supported by the backend.).
    // $server = $index->getServerInstance();
    // $server->supportsFeature('search_api_facets');
    // $query->setOption('search_api_facets', ['type' => ['field' => 'type']]);.

    // Set one or more tags for the query.
    // @see hook_search_api_query_TAG_alter()
    // @see hook_search_api_results_TAG_alter()
    $query->addTag('ol_search');

    // Execute search.
    $results = $query->execute();

    // Return result data.
    if ($get_total == FALSE) {
      return $results->getResultItems();
    }
    // Return count data for pager.
    elseif ($get_total == TRUE) {
      return $results->getResultCount();
    }
  }

}
