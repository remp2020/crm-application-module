<?php

namespace Crm\ApplicationModule\Models\Widget;

/**
 * How widgets without #[PublicWidget] are resolved for signals and form submits outside admin presenters.
 */
enum NonPublicWidgetPolicyEnum: string
{
    case Allow = 'allow';
    case AllowWithWarning = 'allow_with_warning';
    case Deny = 'deny';
    case DenyWithWarning = 'deny_with_warning';
}
