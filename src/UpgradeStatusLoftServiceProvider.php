<?php

namespace Drupal\upgrade_status_loft;

use Drupal\Core\DependencyInjection\ServiceProviderBase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Wires the project configuration into Upgrade Status analyzers.
 */
class UpgradeStatusLoftServiceProvider extends ServiceProviderBase {

  /**
   * {@inheritdoc}
   */
  public function alter(ContainerBuilder $container) {
    foreach (['upgrade_status.deprecation_analyzer', 'upgrade_status.phpstan_analyzer'] as $service_id) {
      if ($container->hasDefinition($service_id)) {
        $container->getDefinition($service_id)->setConfigurator([
          new Reference('upgrade_status_loft.neon'),
          'configure',
        ]);
      }
    }
  }

}