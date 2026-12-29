<?php

declare(strict_types=1);

namespace App\Components\Admin\ArticleEditor;

use App\Components\BaseControl;
use App\Entity\User\UserRepositoryInterface;
use App\Enum\FormActionType;
use App\Exception\ArticleException;
use App\Exception\UserException;
use App\Models\Helpers\StringHelper;
use App\Models\UrlGenerator\UrlGenerator;
use App\Service\Article\ArticleService;
use App\Service\Category\CategoryService;
use Nette\Application\UI\Form;
use Nette\Utils\ArrayHash;
use Nette\Utils\DateTime;

class ArticleEditor extends BaseControl
{
    private UserRepositoryInterface $userRepository;

    private ArticleService $articleManager;

    private CategoryService $categoryManager;

    private FormActionType $formActionType;

    /** @var callable(string, int): void */
    public $onSuccess;

    /** @var callable(string): void */
    public $onError;

    public function __construct(
        UserRepositoryInterface $userRepository,
        ArticleService $articleManager,
        CategoryService $categoryManager,
        UrlGenerator $urlGenerator
    ) {
        $this->userRepository = $userRepository;
        $this->articleManager = $articleManager;
        $this->categoryManager = $categoryManager;
        $this->urlGenerator = $urlGenerator;
    }

    public function createComponentForm(): Form
    {
        $form = new Form();
        $form->setHtmlAttribute('autocomplete', 'off');

        if (!empty($this->param['id'])) {
            $form->addHidden('id', $this->param['id']);

            try {
                $this->param['category'] = $this->articleManager->getCategoryIdById((int) $this->param['id']);
                $userId = $this->param['user_id'] ?? null;
                if ($userId) {
                    $user = $this->userRepository->getById((int) $userId);
                    $this->param['user_name'] = $user?->getFullName() ?? $user?->getUserName() ?? $this->t('author.unknown');
                } else {
                    $this->param['user_name'] = $this->t('author.unknown');
                }
            } catch (ArticleException $e) {
                $this->param['category'] = CategoryService::MAIN_CATEGORY_ID;
            } catch (UserException $e) {
                $this->param['user_name'] = $this->t('author.unknown');
            }
        } else {
            try {
                $user = $this->getPresenter()->getUser()->getIdentity();
                $this->param['user_name'] = $user?->getData()['full_name'] ?? $user?->getData()['user_name'] ?? $this->t('author.system');
            } catch (\Exception $e) {
                $this->param['user_name'] = $this->t('author.system');
            }
        }

        // THE TITLE
        $form->addText('title', $this->t('form.article.title'))
            ->setHtmlAttribute('placeholder', $this->t('form.article.title'))
            ->setValue($this->param['title'] ?? '')
            ->setRequired();

        // CATEGORY
        $categorySelectOptions = $this->categoryManager->getCategorySelectData();
        $form->addSelect('category_id', $this->t('form.article.category'), $categorySelectOptions)
            ->setValue($this->param['category_id'] ?? CategoryService::MAIN_CATEGORY_ID)
            ->setRequired();

        // COMMON ATTRIBUTES
        $form->addText('name_url', $this->t('form.article.name_url'))
            ->setHtmlAttribute('placeholder', $this->t('form.article.name_url'))
            ->setValue($this->param['name_url'] ?? '');

        $form->addText('user_name', $this->t('form.article.author'))
            ->setHtmlAttribute('readonly')
            ->setValue($this->param['user_name'] ?? '');

        $form->addCheckbox('published', $this->t('form.article.published'))
            ->setHtmlAttribute('placeholder', $this->t('form.article.published'))
            ->setValue($this->param['published'] ?? 1);

        $form->addDateTime('published_at', $this->t('form.article.published_at'))
            ->setHtmlAttribute('placeholder', $this->t('form.article.published_at'))
            ->setValue($this->param['published_at'] ?? DateTime::from(null))
            ->setRequired();

        $updatedAt = 'N/A';
        if (isset($this->param['updated_at'])) {
            $updatedAt = DateTime::from($this->param['updated_at'])->format('d.m.Y h:i');
        }
        $form->addText('updated_at', $this->t('form.article.updated_at'))
            ->setHtmlAttribute('placeholder', $this->t('form.article.updated_at'))
            ->setHtmlAttribute('readonly', true)
            ->setValue($updatedAt);

        // META TAGS / SEO
        $form->addText('robots', $this->t('form.article.robots'))
            ->setHtmlAttribute('placeholder', $this->t('form.article.robots'))
            ->setValue($this->param['robots'] ?? 'index, follow');

        $form->addText('canonical_url', $this->t('form.article.canonical_url'))
            ->setHtmlAttribute('placeholder', $this->t('form.article.canonical_url'))
            ->setValue($this->param['canonical_url'] ?? '');

        $form->addText('meta_title', $this->t('form.article.meta_title'))
            ->setHtmlAttribute('placeholder', $this->t('form.article.meta_title'))
            ->setValue($this->param['meta_title'] ?? '');

        $form->addText('meta_description', $this->t('form.article.meta_description'))
            ->setHtmlAttribute('placeholder', $this->t('form.article.meta_description'))
            ->setValue($this->param['meta_description'] ?? '');

        // OPEN GRAPH PROTOCOL
        $form->addText('og_title', $this->t('form.article.og_title'))
            ->setHtmlAttribute('placeholder', $this->t('form.article.og_title'))
            ->setValue($this->param['og_title'] ?? '');

        $form->addText('og_description', $this->t('form.article.og_description'))
            ->setHtmlAttribute('placeholder', $this->t('form.article.og_description'))
            ->setValue($this->param['og_description'] ?? '');

        $form->addText('og_image', $this->t('form.article.og_image'))
            ->setHtmlAttribute('placeholder', $this->t('form.article.og_image'))
            ->setValue($this->param['og_image'] ?? '');

        $form->addText('og_type', $this->t('form.article.og_type'))
            ->setHtmlAttribute('placeholder', $this->t('form.article.og_type'))
            ->setValue($this->param['og_type'] ?? '');

        // TINY MCE
        $form->addTextArea('content', $this->t('form.article.content'))
            ->setValue($this->param['content'] ?? '');

        $saveBtnName = ($this->formActionType->isCreate())
            ? $this->t('form.article.create')
            : $this->t('form.article.save');

        $form->addSubmit('save', $saveBtnName)
            ->onClick[] = function () use ($form): void {
                $this->processSave($form->getValues());
            };

        $form->addSubmit('copy', $this->t('form.article.save-copy'))
            ->onClick[] = function () use ($form): void {
                $this->processSaveAsCopy($form->getValues());
            };

        return $form;
    }

    /** @param ArrayHash<mixed> $values */
    public function processSave(ArrayHash $values): void
    {
        $data = (array)$values;
        unset($data['user_name'], $data['updated_at']);

        if (empty($data['name_url'])) {
            $data['name_url'] = StringHelper::webalize($data['title']);
        }

        if (!StringHelper::isWebalized($data['name_url'])) {
            $data['name_url'] = StringHelper::webalize($data['name_url']);
        }

        $required = [
            ['name' => 'title', 'label.key' => 'form.article.title'],
            ['name' => 'category_id', 'label.key' => 'form.article.category_id'],
            ['name' => 'name_url', 'label.key' => 'form.article.name_url'],
            ['name' => 'published_at', 'label.key' => 'form.article.published_at'],
        ];

        foreach ($required as $item) {
            if (empty($data[$item['name']])) {
                $label = $this->t($item['label.key']);
                call_user_func($this->onError, $this->tf('error.form.missing-required.settings', $label));
                return;
            }
        }

        if ($this->formActionType->isEdit()) {
            $articleId = (int) $data['id'];
            $data['name_url'] = $this->urlGenerator->generateUniqueNameUrl($data['name_url'], $articleId);

            try {
                $this->articleManager->update($articleId, $data);
                call_user_func($this->onSuccess, $this->t('success.form.article-saved'), $articleId);
            } catch (ArticleException $e) {
                call_user_func($this->onError, $e->getMessage());
            }
        } else {
            unset($data['id']);
            $data['user_id'] = $this->getPresenter()->getUser()->getId();
            $data['name_url'] = $this->urlGenerator->generateUniqueNameUrl($data['name_url']);

            try {
                $newArticleId = $this->articleManager->create($data);
                call_user_func($this->onSuccess, $this->t('success.form.article-created'), $newArticleId);
            } catch (ArticleException $e) {
                call_user_func($this->onError, $e->getMessage());
            }
        }
    }

    /** @param ArrayHash<mixed> $values */
    public function processSaveAsCopy(ArrayHash $values): void
    {
        $this->setFormActionType(FormActionType::Create);
        $this->processSave($values);
    }

    public function render(): void
    {
        $this->getTemplate()->setFile(__DIR__ . '/ArticleEditor.latte');
        $this->getTemplate()->formActionType = $this->formActionType;
        $this->getTemplate()->render();
    }

    public function setFormActionType(FormActionType $formActionType): void
    {
        $this->formActionType = $formActionType;
    }
}
