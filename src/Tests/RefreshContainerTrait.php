<?php

namespace Crm\ApplicationModule\Tests;

use Nette\Database\Explorer;

trait RefreshContainerTrait
{
    public function refreshContainer()
    {
        /** @var Explorer $database */
        $database = $GLOBALS['container']->getByType(Explorer::class);
        $database->getConnection()->disconnect();

        $containerClass = $GLOBALS['container']::class;
        $GLOBALS['container'] = new $containerClass();
        $GLOBALS['container']->initialize();
        $this->container = $GLOBALS['container'];
    }
}
