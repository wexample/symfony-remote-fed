<?php

namespace Wexample\SymfonyRemoteFed\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Wexample\SymfonyRemote\Helper\ClientOptionsConfigHelper;
use Wexample\SymfonyRemoteFed\Service\FedClient;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('wexample_symfony_remote_fed');

        $treeBuilder->getRootNode()
            ->children()
                ->scalarNode('url')->defaultValue(FedClient::DEFAULT_URL)->info('Where the calendar and the page of each past year are.')->end()
                ->scalarNode('user_agent')->defaultValue('generic-research-client')->info('Who asks, as the source reads it.')->end()
            ->end()
            ->append(ClientOptionsConfigHelper::createNode(timeout: 30, retries: 3, retryDelay: 5));

        return $treeBuilder;
    }
}
