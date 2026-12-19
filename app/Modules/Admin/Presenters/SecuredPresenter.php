<?php

declare(strict_types=1);

namespace App\Modules\Admin\Presenters;

use App\Components\Admin\DatasetSidebar\DatasetSidebar;
use App\Components\Admin\DatasetSidebar\IDatasetSidebarFactory;
use App\Components\Pagination\IPaginationFactory;
use App\Components\Pagination\Pagination;
use App\Entity\User\UserRepositoryInterface;
use App\Models\User\UserRole;
use Webmozart\Assert\Assert;

class SecuredPresenter extends BasePresenter
{
    protected UserRole $userRole;

    /** @var IDatasetSidebarFactory @inject */
    public IDatasetSidebarFactory $datasetSidebarFactory;

    /** @var IPaginationFactory @inject */
    public IPaginationFactory $paginationFactory;

    /** @var UserRepositoryInterface @inject */
    public UserRepositoryInterface $userRepository;

    // Pagination
    private ?int $itemsPerPage = null;
    private ?int $totalItems = null;

    public function startup(): void
    {
        parent::startup();

        $user = $this->getUser();

        // TODO: TRANSLATE FLASH MESSAGES !!!
        if (!$user->isLoggedIn() && $this->getPresenter()->getName() !== 'Admin:Sign') {
            if ($this->isAjax()) {
                $this->flashMessage('Přístup odepřen: Uživatel se odhlásil', 'danger');
            }

            $this->redirect('Sign:in');
        }

        if ($user->isLoggedIn()) {
            $userId = $user->getId();
            if ($userId === null) {
                $this->logout('Uživatel byl odhlášen: Chybné ID');
            }

            $userData = $this->userRepository->getById((int) $userId);
            if ($userData === null || $userData->isDeleted() || !$userData->isEnabled()) {
                $this->logout('Uživatel byl odhlášen');
            }

            if ($user->getIdentity()?->getData()['role'] !== $userData->getRole()->value) {
                $this->logout('Uživatel byl odhlášen: Změna role');
            }
        }

        $this->userRole = new UserRole($user);
    }

    public function afterRender(): void
    {
        parent::afterRender();

        try {
            $userIdentity = $this->getUser()->getIdentity();
            Assert::notNull($userIdentity, 'User identity is null.');

            $this->getTemplate()->userData = $userIdentity->getData();
        } catch (\Exception $e) {
            // TODO: Log error or handle it gracefully
        }
    }

    private function logout(?string $message): never
    {
        $this->getUser()->logout(true);

        if ($message !== null) {
            $this->flashMessage($message, 'danger');
        }

        $this->redirect('Sign:in');
    }

    // ##########################################
    // ###             COMPONENTS             ###
    // ##########################################

    protected function createComponentDatasetSidebar(): DatasetSidebar
    {
        $control = $this->datasetSidebarFactory->create();

        return $control;
    }

    // ##########################################
    // ###             PAGINATION             ###
    // ##########################################

    protected function setPagination(int $itemsPerPage, int $totalItems): void
    {
        $this->itemsPerPage = $itemsPerPage;
        $this->totalItems = $totalItems;
    }

    protected function createComponentPagination(): Pagination
    {
        if ($this->itemsPerPage === null || $this->totalItems === null) {
            throw new \LogicException('Call setPagination() in the render method first.');
        }

        $control = $this->paginationFactory->create();
        $control->setQueryParams($this->getHttpRequest()->getQuery());
        $control->setItemsPerPage($this->itemsPerPage);
        $control->setTotalItems($this->totalItems);
        $control->setCurrentPage((int) $this->getParameter('page', 1));

        return $control;
    }
}
