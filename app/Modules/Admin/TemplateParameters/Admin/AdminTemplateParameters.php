<?php

declare(strict_types=1);

namespace App\Modules\Admin\TemplateParameters\Admin;

use App\Entity\Language\Language;
use App\Modules\Admin\Presenters\AdminPresenter;
use App\Modules\Admin\TemplateParameters\BaseTemplateParameters;

class AdminTemplateParameters extends BaseTemplateParameters
{
    public AdminPresenter $presenter;
    public Language $language;
    /** @var Language[] */
    public array $availableLanguages;
    public ?string $search;
}
