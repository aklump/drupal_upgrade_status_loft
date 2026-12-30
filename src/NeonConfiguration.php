<?php

namespace Drupal\upgrade_status_loft;

use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Messenger\MessengerInterface;

/**
 * Applies the project's Upgrade Status PHPStan configuration.
 */
class NeonConfiguration {

  /**
   * The module handler.
   *
   * @var \Drupal\Core\Extension\ModuleHandlerInterface
   */
  protected $moduleHandler;

  /**
   * The messenger.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * The logger channel factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * Constructs the configuration manager.
   *
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $module_handler
   *   The module handler.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger channel factory.
   */
  public function __construct(ModuleHandlerInterface $module_handler, MessengerInterface $messenger, LoggerChannelFactoryInterface $logger_factory) {
    $this->moduleHandler = $module_handler;
    $this->messenger = $messenger;
    $this->loggerFactory = $logger_factory;
  }

  /**
   * Applies the root upgrade_status.neon file to Upgrade Status.
   *
   * @return bool
   *   TRUE when the configuration is available and applied, FALSE otherwise.
   */
  public function apply(): bool {
    $template_path = $this->getTemplatePath();
    $project_config_path = $this->getProjectRoot() . '/upgrade_status.neon';

    if (!$template_path || !is_readable($template_path)) {
      $this->warn('The Upgrade Status configuration template is unavailable at @path.', $template_path ?: '(unknown)');
      return FALSE;
    }

    if (!is_file($project_config_path)) {
      if (!@copy($template_path, $project_config_path)) {
        $this->warn('Could not create the project Upgrade Status configuration at @path.', $project_config_path);
        return FALSE;
      }
      $this->messenger->addStatus(t('Created @path from the Upgrade Status template. Edit this file to customize the analysis.', ['@path' => $project_config_path]));
      return TRUE;
    }

    $project_config = @file_get_contents($project_config_path);
    $active_config = @file_get_contents($template_path);
    if ($project_config === FALSE || $active_config === FALSE) {
      $this->warn('Could not read the Upgrade Status configuration at @path.', $project_config_path);
      return FALSE;
    }

    if ($project_config === $active_config) {
      return TRUE;
    }

    if (!@copy($project_config_path, $template_path)) {
      $this->warn('Could not apply the project Upgrade Status configuration from @path.', $project_config_path);
      return FALSE;
    }

    $this->messenger->addStatus(t('Applied the project Upgrade Status configuration from @path.', ['@path' => $project_config_path]));
    return TRUE;
  }

  /**
   * Configures an Upgrade Status analyzer before it is used.
   *
   * @param object $analyzer
   *   An Upgrade Status analyzer service.
   */
  public function configure($analyzer): void {
    $this->apply();
  }

  /**
   * Gets the active Upgrade Status configuration text.
   *
   * @return string
   *   The active configuration, or an empty string when unavailable.
   */
  public function getActive(): string {
    $template_path = $this->getTemplatePath();
    if (!$template_path || !is_readable($template_path)) {
      return '';
    }

    $contents = @file_get_contents($template_path);
    return $contents === FALSE ? '' : $contents;
  }

  /**
   * Gets the path to Upgrade Status's active PHPStan template.
   *
   * @return string|null
   *   The template path, or NULL if Upgrade Status is unavailable.
   */
  protected function getTemplatePath(): ?string {
    $module = $this->moduleHandler->getModule('upgrade_status');
    if (!$module) {
      return NULL;
    }

    return DRUPAL_ROOT . '/' . $module->getPath() . '/deprecation_testing_template.neon';
  }

  /**
   * Gets the Composer project root, or Drupal root for non-Composer sites.
   *
   * @return string
   *   The root directory for upgrade_status.neon.
   */
  protected function getProjectRoot(): string {
    $composer_root = dirname(DRUPAL_ROOT);
    return is_file($composer_root . '/composer.json') ? $composer_root : DRUPAL_ROOT;
  }

  /**
   * Logs a non-fatal configuration warning.
   *
   * @param string $message
   *   The warning message.
   * @param string $path
   *   The relevant path.
   */
  protected function warn(string $message, string $path): void {
    $this->loggerFactory->get('upgrade_status_loft')->warning($message, ['@path' => $path]);
  }

}