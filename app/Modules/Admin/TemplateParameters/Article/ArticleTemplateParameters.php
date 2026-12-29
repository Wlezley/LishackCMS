<?php

declare(strict_types=1);

namespace App\Modules\Admin\TemplateParameters\Article;

use App\Entity\Language\Language;
use App\Modules\Admin\Presenters\ArticlePresenter;
use App\Modules\Admin\TemplateParameters\BaseTemplateParameters;

class ArticleTemplateParameters extends BaseTemplateParameters
{
    public ArticlePresenter $presenter;
    public Language $language;
    /** @var Language[] */
    public array $availableLanguages;
    public ?string $search;
}
