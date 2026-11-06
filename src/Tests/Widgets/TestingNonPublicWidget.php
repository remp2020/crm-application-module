<?php

namespace Crm\ApplicationModule\Tests\Widgets;

use Crm\ApplicationModule\Models\Widget\BaseLazyWidget;

class TestingNonPublicWidget extends BaseLazyWidget
{
    public const IDENTIFIER = 'testingnonpublicwidget';

    public function identifier()
    {
        return self::IDENTIFIER;
    }
}
