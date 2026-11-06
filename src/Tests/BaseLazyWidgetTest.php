<?php

namespace Crm\ApplicationModule\Tests;

use Crm\ApplicationModule\Components\Widgets\SimpleWidget\SimpleWidget;
use Crm\ApplicationModule\Models\Widget\AdminWidgetContextInterface;
use Crm\ApplicationModule\Models\Widget\LazyWidgetManager;
use Crm\ApplicationModule\Models\Widget\NonPublicWidgetPolicyEnum;
use Crm\ApplicationModule\Tests\Widgets\TestingNonPublicWidget;
use Crm\ApplicationModule\Tests\Widgets\TestingPublicWidget;
use Nette\Application\UI\Presenter;

class BaseLazyWidgetTest extends CrmTestCase
{
    private LazyWidgetManager $lazyWidgetManager;

    public function setUp(): void
    {
        parent::setUp();

        $this->lazyWidgetManager = clone $this->inject(LazyWidgetManager::class);
        $this->lazyWidgetManager->setNonPublicWidgetPolicy(NonPublicWidgetPolicyEnum::Deny);
        $this->lazyWidgetManager->registerWidget('path', TestingNonPublicWidget::class);
        $this->lazyWidgetManager->registerWidget('path', TestingPublicWidget::class);
    }

    public function testFrontendPresenterCannotResolveNonPublicWidget(): void
    {
        $simpleWidget = $this->attachSimpleWidget(new class extends Presenter {
        });

        $this->assertNull($simpleWidget->getComponent(TestingNonPublicWidget::IDENTIFIER, throw: false));
    }

    public function testAllowWithWarningModeResolvesNonPublicWidget(): void
    {
        $this->lazyWidgetManager->setNonPublicWidgetPolicy(NonPublicWidgetPolicyEnum::AllowWithWarning);
        $simpleWidget = $this->attachSimpleWidget(new class extends Presenter {
        });

        $widget = $simpleWidget->getComponent(TestingNonPublicWidget::IDENTIFIER, throw: false);
        $this->assertInstanceOf(TestingNonPublicWidget::class, $widget);
        $simpleWidget->removeComponent($widget);
    }

    public function testAllowModeResolvesNonPublicWidget(): void
    {
        $this->lazyWidgetManager->setNonPublicWidgetPolicy(NonPublicWidgetPolicyEnum::Allow);
        $simpleWidget = $this->attachSimpleWidget(new class extends Presenter {
        });

        $widget = $simpleWidget->getComponent(TestingNonPublicWidget::IDENTIFIER, throw: false);
        $this->assertInstanceOf(TestingNonPublicWidget::class, $widget);
        $simpleWidget->removeComponent($widget);
    }

    public function testFrontendPresenterCanResolvePublicWidget(): void
    {
        $simpleWidget = $this->attachSimpleWidget(new class extends Presenter {
        });

        $widget = $simpleWidget->getComponent(TestingPublicWidget::IDENTIFIER, throw: false);
        $this->assertInstanceOf(TestingPublicWidget::class, $widget);
        $simpleWidget->removeComponent($widget);
    }

    public function testAdminPresenterCanResolveAnyWidget(): void
    {
        $simpleWidget = $this->attachSimpleWidget(new class extends Presenter implements AdminWidgetContextInterface {
        });

        $widget = $simpleWidget->getComponent(TestingNonPublicWidget::IDENTIFIER, throw: false);
        $this->assertInstanceOf(TestingNonPublicWidget::class, $widget);
        $simpleWidget->removeComponent($widget);
    }

    private function attachSimpleWidget(Presenter $presenter): SimpleWidget
    {
        $simpleWidget = new SimpleWidget($this->lazyWidgetManager);
        $presenter->addComponent($simpleWidget, 'simpleWidget');
        return $simpleWidget;
    }
}
