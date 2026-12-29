<?php

declare(strict_types=1);

namespace App\Modules\Admin\TemplateParameters\Article;

use App\Components\Admin\ArticleEditor\ArticleEditor;

class ArticleEditorTemplateParameters extends ArticleTemplateParameters
{
    public ArticleEditor $control;
    public string $articleURL;
    public string $notInCategoryError;
}
