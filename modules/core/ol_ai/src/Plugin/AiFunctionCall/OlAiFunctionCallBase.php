<?php

declare(strict_types=1);

namespace Drupal\ol_ai\Plugin\AiFunctionCall;

use Drupal\Component\Serialization\Yaml;
use Drupal\ai\Base\FunctionCallBase;
use Drupal\ai\Service\FunctionCalling\ExecutableFunctionCallInterface;
use Drupal\ai\Service\FunctionCalling\FunctionCallInterface;
use Drupal\ol_ai\Services\OlAiContent;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Base class for the read-only, group-scoped OpenLucius AI tools.
 */
abstract class OlAiFunctionCallBase extends FunctionCallBase implements ExecutableFunctionCallInterface {

  /**
   * The group-scoped content service.
   */
  protected OlAiContent $content;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): FunctionCallInterface|static {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->content = $container->get('ol_ai.content');
    return $instance;
  }

  /**
   * Stores tool results as YAML for the model.
   */
  protected function setResult(array $data, string $empty_message): void {
    $this->setOutput($data ? Yaml::encode($data) : $empty_message);
  }

  /**
   * Reads an optional positive integer context value.
   */
  protected function intValue(string $name): ?int {
    $value = $this->getContextValue($name);
    return is_numeric($value) && (int) $value > 0 ? (int) $value : NULL;
  }

}
