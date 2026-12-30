<?php

namespace Drupal\upgrade_status_loft;

use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Messenger\MessengerInterface;

/**
 * Applies the project's Upgrade Status PHPStan configuration.
 */
class NeonConfiguration {

  const BASELINE_PREFIX = '# Upgrade Status template SHA-256: ';
  const APPLIED_MARKER = '# Applied by upgrade_status_loft.';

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
   * The last configuration error.
   *
   * @var string|null
   */
  protected $error;

  /**
   * Whether the upstream template differs from the recorded baseline.
   *
   * @var bool
   */
  protected $templateChanged = FALSE;

  /**
   * Whether the last error was already logged during this request.
   *
   * @var bool
   */
  protected $errorLogged = FALSE;

  /**
   * Whether the template-change warning was already logged during this request.
   *
   * @var bool
   */
  protected $templateWarningLogged = FALSE;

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
    $this->error = NULL;
    $this->templateChanged = FALSE;
    $template_path = $this->getTemplatePath();
    $project_config_path = $this->getProjectConfigPath();

    if (!$template_path || !is_readable($template_path)) {
      $this->warn('The Upgrade Status configuration template is unavailable at @path.', $template_path ?: '(unknown)');
      return FALSE;
    }

    $active_config = @file_get_contents($template_path);
    if ($active_config === FALSE) {
      $this->warn('Could not read the Upgrade Status configuration at @path.', $template_path);
      return FALSE;
    }

    if (!is_file($project_config_path)) {
      if (!$this->saveTemplateSnapshot($template_path, $active_config)) {
        return FALSE;
      }
      $project_config = self::BASELINE_PREFIX . hash('sha256', $active_config) . "\n" . $active_config;
      if (@file_put_contents($project_config_path, $project_config) === FALSE) {
        $this->warn('Could not create the project Upgrade Status configuration at @path.', $project_config_path);
        return FALSE;
      }
      $this->messenger->addStatus(t('Created @path from the Upgrade Status template. Edit this file to customize the analysis.', ['@path' => $project_config_path]));
    }
    else {
      $project_config = @file_get_contents($project_config_path);
      if ($project_config === FALSE) {
        $this->warn('Could not read the project Upgrade Status configuration at @path.', $project_config_path);
        return FALSE;
      }
    }

    if (!$this->checkTemplateBaseline($template_path, $active_config, $project_config)) {
      return FALSE;
    }
    $managed_config = rtrim($project_config) . "\n\n" . self::APPLIED_MARKER . "\n";
    if ($this->removeAppliedMarker($active_config) === rtrim($project_config)) {
      return TRUE;
    }

    if (@file_put_contents($template_path, $managed_config) === FALSE) {
      $this->warn('Could not apply the project Upgrade Status configuration to @path.', $template_path);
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
   * Gets the project-root Upgrade Status configuration path.
   *
   * @return string
   *   The path to upgrade_status.neon.
   */
  public function getProjectConfigPath(): string {
    return $this->getProjectRoot() . '/upgrade_status.neon';
  }

  /**
   * Gets the most recent configuration error.
   *
   * @return string|null
   *   A user-facing error message, if one occurred.
   */
  public function getError(): ?string {
    return $this->error;
  }

  /**
   * Gets the template-change warning, when the upstream template has changed.
   *
   * @return string|null
   *   A user-facing warning, or NULL when the baseline still matches.
   */
  public function getTemplateWarning(): ?string {
    if (!$this->templateChanged) {
      return NULL;
    }

    return (string) t('Upgrade Status\'s default PHPStan template has changed since @path was created. Review the new template and merge any changes manually; this module does not synchronize it.', ['@path' => $this->getProjectConfigPath()]);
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
   * Checks the saved template baseline and preserves any newer upstream file.
   *
   * @param string $template_path
   *   The active Upgrade Status template path.
   * @param string $active_config
   *   The current active template contents.
   * @param string $project_config
   *   The project configuration contents.
   *
   * @return bool
   *   TRUE when the baseline can be checked, FALSE if it could not be preserved.
   */
  protected function checkTemplateBaseline(string $template_path, string $active_config, string $project_config): bool {
    if (!preg_match('/^' . preg_quote(self::BASELINE_PREFIX, '/') . '([a-f0-9]{64})$/m', $project_config, $matches)) {
      return TRUE;
    }

    $snapshot_path = $template_path . '.orig';
    if (strpos($active_config, self::APPLIED_MARKER) !== FALSE) {
      $upstream_config = is_readable($snapshot_path) ? @file_get_contents($snapshot_path) : FALSE;
    }
    elseif (rtrim($active_config) === rtrim($project_config)) {
      $upstream_config = is_readable($snapshot_path) ? @file_get_contents($snapshot_path) : FALSE;
    }
    else {
      $upstream_config = $active_config;
      if (!$this->saveTemplateSnapshot($template_path, $active_config)) {
        return FALSE;
      }
    }

    if ($upstream_config === FALSE) {
      return TRUE;
    }

    $this->templateChanged = !hash_equals(strtolower($matches[1]), hash('sha256', $upstream_config));
    if ($this->templateChanged && !$this->templateWarningLogged) {
      $message = 'Upgrade Status\'s default PHPStan template has changed since @path was created. Review the new template and merge any changes manually.';
      $this->log('warning', $message, ['@path' => $this->getProjectConfigPath()]);
      $this->templateWarningLogged = TRUE;
    }

    return TRUE;
  }

  /**
   * Saves the unmodified Upgrade Status template beside the active file.
   *
   * @param string $template_path
   *   The active Upgrade Status template path.
   * @param string $contents
   *   Template contents to preserve.
   *
   * @return bool
   *   TRUE when the snapshot is available, FALSE otherwise.
   */
  protected function saveTemplateSnapshot(string $template_path, string $contents): bool {
    $snapshot_path = $template_path . '.orig';
    if (is_readable($snapshot_path) && @file_get_contents($snapshot_path) === $contents) {
      return TRUE;
    }

    if (@file_put_contents($snapshot_path, $contents) === FALSE) {
      $this->warn('Could not preserve the Upgrade Status template at @path.', $snapshot_path);
      return FALSE;
    }

    return TRUE;
  }

  /**
   * Removes this module's marker from an applied template.
   *
   * @param string $contents
   *   Active template contents.
   *
   * @return string
   *   Contents without the trailing marker, or the original contents.
   */
  protected function removeAppliedMarker(string $contents): string {
    $suffix = "\n\n" . self::APPLIED_MARKER . "\n";
    return substr($contents, -strlen($suffix)) === $suffix ? substr($contents, 0, -strlen($suffix)) : $contents;
  }

  /**
   * Records a non-fatal configuration error.
   *
   * @param string $message
   *   The warning message.
   * @param string $path
   *   The relevant path.
   */
  protected function warn(string $message, string $path): void {
    $this->error = (string) t($message, ['@path' => $path]);
    if (!$this->errorLogged) {
      $this->log('error', $message, ['@path' => $path]);
      $this->errorLogged = TRUE;
    }
  }

  /**
   * Writes a log message, suppressing it for unrelated Drush commands.
   *
   * @param string $level
   *   The log level.
   * @param string $message
   *   The log message.
   * @param array $context
   *   The log context.
   */
  protected function log(string $level, string $message, array $context = []): void {
    if (defined('DRUSH_VERSION') && !$this->isUpgradeStatusDrushCommand()) {
      return;
    }

    $this->loggerFactory->get('upgrade_status_loft')->log($level, $message, $context);
  }

  /**
   * Determines whether the current Drush invocation runs an Upgrade Status scan.
   *
   * @return bool
   *   TRUE for Upgrade Status analysis commands, FALSE otherwise.
   */
  protected function isUpgradeStatusDrushCommand(): bool {
    $arguments = $_SERVER['argv'] ?? [];
    foreach (['upgrade_status:analyze', 'upgrade_status:checkstyle', 'us-a', 'us-cs'] as $command) {
      if (in_array($command, $arguments, TRUE)) {
        return TRUE;
      }
    }

    return FALSE;
  }

}