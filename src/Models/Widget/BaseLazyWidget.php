<?php

namespace Crm\ApplicationModule\Models\Widget;

use Crm\ApplicationModule\Components\Widgets\SimpleWidget\SimpleWidgetFactoryInterface;
use Crm\ApplicationModule\Models\Snippet\Control\SnippetFactory;
use Kdyby\Autowired\AutowireComponentFactories;
use Nette\Application\UI\Control;
use Nette\Application\UI\Presenter;
use Nette\ComponentModel\IComponent;
use Nette\DI\Resolver;
use Nette\UnexpectedValueException;
use Tracy\Debugger;
use Tracy\ILogger;

abstract class BaseLazyWidget extends Control implements WidgetInterface
{
    use AutowireComponentFactories;

    protected LazyWidgetManager $widgetManager;

    public function __construct(LazyWidgetManager $widgetManager)
    {
        $this->widgetManager = $widgetManager;
    }

    public function header()
    {
        // default implementation returns classname words separated by ' '
        $classnameParts = explode('\\', static::class);
        $classname = end($classnameParts);
        $pieces = array_filter(preg_split('/(?=[A-Z])/', $classname));
        return strtolower(implode(' ', $pieces));
    }

    /***
     * Used to identify component for signals
     */
    public function identifier()
    {
        // name of the extending class (with namespace), character '\' replaced by '_'
        return str_replace("\\", "_", static::class);
    }

    protected function createComponentSimpleWidget(SimpleWidgetFactoryInterface $factory)
    {
        $control = $factory->create();
        return $control;
    }

    protected function createComponentSnippet(SnippetFactory $factory)
    {
        $control = $factory->create();
        return $control;
    }

    protected function createComponent(string $name): ?IComponent
    {
        $ucName = ucfirst($name);
        $method = 'createComponent' . $ucName;
        if ($ucName !== $name && method_exists($this, $method)) {
            $reflection = $this->getReflection()->getMethod($method);
            if ($reflection->getName() !== $method) {
                return null;
            }
            $parameters = $reflection->getParameters();

            $args = [];
            if (($first = reset($parameters)) && !$first->getType()) {
                $args[] = $name;
            }

            $getter = function (string $type) {
                return $this->getComponentFactoriesLocator()->getByType($type);
            };
            $args = Resolver::autowireArguments($reflection, $args, $getter);
            $component = call_user_func_array([$this, $method], $args);
            if (!$component instanceof IComponent && !isset($this->getComponents()[$name])) {
                throw new UnexpectedValueException("Method $reflection did not return or create the desired component");
            }

            return $component;
        }

        $widget = $this->widgetManager->getWidgetByIdentifier($name);
        if ($widget && $this->canResolveWidget($widget)) {
            if (!isset($this->getComponents()[$widget->identifier()])) {
                $this->addComponent($widget, $widget->identifier());
            }
            return $widget;
        }

        return null;
    }

    /**
     * Outside admin presenters, only #[PublicWidget] widgets can be resolved by identifier
     * (i.e. receive signals and form submits).
     */
    private function canResolveWidget(WidgetInterface $widget): bool
    {
        $presenter = $this->lookup(Presenter::class, throw: false);
        if ($presenter instanceof AdminWidgetContextInterface) {
            return true;
        }

        if ((new \ReflectionClass($widget))->getAttributes(PublicWidget::class) !== []) {
            return true;
        }

        $policy = $this->widgetManager->getNonPublicWidgetPolicy();
        if ($policy === NonPublicWidgetPolicyEnum::AllowWithWarning) {
            Debugger::log(sprintf(
                "Widget '%s' was resolved for a signal/form submit outside admin presenter ('%s') "
                . "without #[PublicWidget] attribute. This will be denied by default in the next major version; "
                . "add #[PublicWidget] to the widget if it's intended for non-admin pages, "
                . "or call LazyWidgetManager::setNonPublicWidgetPolicy() with "
                . "NonPublicWidgetPolicyEnum::Deny (or ::Allow to silence this warning).",
                $widget::class,
                $presenter?->getName(),
            ), ILogger::WARNING);
        } elseif ($policy === NonPublicWidgetPolicyEnum::DenyWithWarning) {
            Debugger::log(sprintf(
                "Widget '%s' was denied a signal/form submit outside admin presenter ('%s') "
                . "because it's missing #[PublicWidget] attribute. "
                . "Add #[PublicWidget] to the widget if it's intended for non-admin pages.",
                $widget::class,
                $presenter?->getName(),
            ), ILogger::WARNING);
        }

        return match ($policy) {
            NonPublicWidgetPolicyEnum::Allow, NonPublicWidgetPolicyEnum::AllowWithWarning => true,
            NonPublicWidgetPolicyEnum::Deny, NonPublicWidgetPolicyEnum::DenyWithWarning => false,
        };
    }
}
