<?php

namespace Crm\ApplicationModule\Models\Widget;

/**
 * Marks a widget that may receive signals and form submits outside admin presenters.
 * Its handlers must verify that the current user is allowed to touch the data they modify.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class PublicWidget
{
}
