<?php

namespace Crm\ApplicationModule\Tests\Widgets;

use Crm\ApplicationModule\Models\Widget\BaseLazyWidget;
use Crm\ApplicationModule\Models\Widget\PublicWidget;

#[PublicWidget]
class TestingPublicWidget extends BaseLazyWidget
{
    public const IDENTIFIER = 'testingpublicwidget';

    public function identifier()
    {
        return self::IDENTIFIER;
    }
}
