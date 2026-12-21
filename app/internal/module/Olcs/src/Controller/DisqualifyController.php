<?php

namespace Olcs\Controller;

use Common\FeatureToggle;
use Common\Service\Cqrs\Exception as CqrsException;
use Common\Service\Helper\FlashMessengerHelperService;
use Common\Service\Helper\FormHelperService;
use Common\Service\Script\ScriptFactory;
use Common\Service\Table\TableFactory;
use Dvsa\Olcs\Transfer\Command\Disqualification\Delete;
use Dvsa\Olcs\Transfer\Query\FeatureToggle\IsEnabled;
use Dvsa\Olcs\Transfer\Query\Person\CompaniesHouseDisqualifications;
use Laminas\View\HelperPluginManager;
use Laminas\View\Model\ViewModel;
use Olcs\Data\Mapper\CompaniesHouseDisqualification;

class DisqualifyController extends AbstractController
{
    private const int NOTES_MAX_LENGTH = 4000;

    public function __construct(
        ScriptFactory $scriptFactory,
        FormHelperService $formHelper,
        TableFactory $tableFactory,
        HelperPluginManager $viewHelperManager,
        protected FlashMessengerHelperService $flashMessengerHelper
    ) {
        parent::__construct($scriptFactory, $formHelper, $tableFactory, $viewHelperManager);
    }

    /**
     * index action
     *
     * @return ViewModel
     */
    #[\Override]
    public function indexAction()
    {
        $organisationId = (int)$this->params()->fromRoute('organisation');
        $personId = (int)$this->params()->fromRoute('person');

        if ($personId !== 0) {
            $data = $this->getPerson($personId);
        } elseif ($organisationId !== 0) {
            $data = $this->getOrganisation($organisationId);
        } else {
            throw new \RuntimeException('Must specify organisation or person');
        }
        $disqualificationId = $data['id'];
        $existingDisqualification = isset($data['isDisqualified']);

        $canCheckCompaniesHouse = $personId !== 0 && $this->canCheckCompaniesHouse();
        $isCompaniesHouseCheck = false;

        $request = $this->getRequest();
        if ($request->isPost()) {
            $data = (array)$request->getPost();
            $isCompaniesHouseCheck = $canCheckCompaniesHouse && isset($data['checkCompaniesHouse']);

            if ($isCompaniesHouseCheck) {
                $data = $this->addCompaniesHouseDisqualification($personId, $data);
            }
        }

        $formHelper = $this->formHelper;
        /* @var $form \Common\Form\Form */
        $form = $formHelper->createForm('Disqualify');
        $form->setData($data);
        $formHelper->setFormActionFromRequest($form, $request);

        if (!$canCheckCompaniesHouse) {
            $formHelper->remove($form, 'checkCompaniesHouse');
        }

        // Must be ticked if no disqualification record exists
        if ($existingDisqualification === false) {
            $validator = new \Laminas\Validator\Identical('Y');
            $validator->setMessage('form.disqualify.is-disqualified.validation');
            $formHelper->attachValidator($form, 'isDisqualified', $validator);
        }
        // Start date is required if isDisqualified is ticked
        if (isset($data['isDisqualified']) && $data['isDisqualified'] == 'N') {
            $form->getInputFilter()->get('startDate')->setRequired(false);
        }

        if (!$isCompaniesHouseCheck && $request->isPost() && $form->isValid()) {
            if ($this->saveDisqualification($form->getData(), $disqualificationId, $personId, $organisationId)) {
                return $this->closeAjax();
            }
        }
        $view = new ViewModel(['form' => $form]);
        $view->setTemplate('pages/form');

        return $this->renderView($view, 'Disqualification');
    }

    protected function canCheckCompaniesHouse(): bool
    {
        $response = $this->handleQuery(
            IsEnabled::create(['ids' => [FeatureToggle::COMPANIES_HOUSE_PEOPLE_IMPORT]])
        );

        return $response->isOk() && ($response->getResult()['isEnabled'] ?? false) === true;
    }

    protected function addCompaniesHouseDisqualification(int $personId, array $data): array
    {
        try {
            $response = $this->handleQuery(CompaniesHouseDisqualifications::create(['id' => $personId]));
            $result = $response->isOk() ? $response->getResult() : null;
        } catch (CqrsException) {
            $result = null;
        }

        if ($result === null) {
            $this->flashMessengerHelper->addCurrentErrorMessage('form.disqualify.companies-house.unavailable');

            return $data;
        }

        if (empty($result['result'])) {
            $this->flashMessengerHelper->addCurrentInfoMessage('form.disqualify.companies-house.none');

            return $data;
        }

        $found = CompaniesHouseDisqualification::mapFromResult($result);

        $this->flashMessengerHelper->addCurrentWarningMessage(
            isset($found['startDate'])
                ? 'form.disqualify.companies-house.found'
                : 'form.disqualify.companies-house.found-no-details'
        );

        $found['notes'] = $this->addToNotes((string) ($data['notes'] ?? ''), $found['notes']);

        return array_merge($data, $found);
    }

    /**
     * Pressing the button again must not repeat what is already in the notes. Lines end with CRLF, as the
     * browser will post them, so that the length cut here is the length the form validates on save
     */
    private function addToNotes(string $notes, string $found): string
    {
        $notes = trim((string) preg_replace('/\r\n|\r|\n/', "\r\n", $notes));

        if (str_contains($notes, $found)) {
            return $notes;
        }

        $checked = 'Companies House disqualified officers register, checked ' . date('d/m/Y') . '.';

        return mb_substr(trim($notes . "\r\n\r\n" . $checked . "\r\n" . $found), 0, self::NOTES_MAX_LENGTH);
    }

    /**
     * Generate the response, to return to the correct place
     *
     * @return \Laminas\Http\Response
     */
    protected function closeAjax()
    {
        // if a person param is present
        if ($this->params()->fromRoute('person')) {
            if ($this->params()->fromRoute('organisation')) {
                return $this->redirect()->toRouteAjax('operator/people', [], [], true);
            }
            if ($this->params()->fromRoute('licence')) {
                return $this->redirect()->toRouteAjax('lva-licence/people', [], [], true);
            }
            if ($this->params()->fromRoute('application')) {
                return $this->redirect()->toRouteAjax('lva-application/people', [], [], true);
            }
            if ($this->params()->fromRoute('variation')) {
                return $this->redirect()->toRouteAjax(
                    'lva-variation/people',
                    ['application' => $this->params()->fromRoute('variation')]
                );
            }
        } else {
            // disqualify operator so return to operator details page
            return $this->redirect()->toRouteAjax('operator', [], [], true);
        }

        throw new \RuntimeException('Not setup to redirect back to anywhere');
    }


    /**
     * Save the disqualification
     *
     * @param array $formData           formData
     * @param int   $disqualificationId disqualificationId
     * @param int   $personId           personId
     * @param int   $organisationId     organisationId
     *
     * @return bool Success
     */
    protected function saveDisqualification(array $formData, $disqualificationId, $personId, $organisationId)
    {
        $params = [
            'isDisqualified' => $formData['isDisqualified'],
            'period' => $formData['period'],
            'startDate' => $formData['startDate'],
            'notes' => $formData['notes'],
        ];
        // if $disqualificationId is empty then must be creating
        if (empty($disqualificationId)) {
            // if $personCdId is empty then must be creating for an organisation
            if (empty($personId)) {
                $params['organisation'] = $organisationId;
            } else {
                $params['person'] = $personId;
            }
            $command = \Dvsa\Olcs\Transfer\Command\Disqualification\Create::create($params);
        } else {
            // updating an existing disqualification
            $params['id'] = $disqualificationId;
            $params['version'] = $formData['version'];
            $params['isDisqualified'] = $formData['isDisqualified'];

            if ($params['isDisqualified'] === 'N') {
                $command = Delete::create($params);
            } else {
                $params['startDate'] = $formData['startDate'];
                $params['period'] = $formData['period'];
                $command = \Dvsa\Olcs\Transfer\Command\Disqualification\Update::create($params);
            }
        }

        $response = $this->handleCommand($command);
        if ($response->isOk()) {
            $this->flashMessengerHelper
                ->addSuccessMessage('The disqualification details have been changed');
            return true;
        } else {
            $this->flashMessengerHelper->addErrorMessage('unknown-error');
            return false;
        }
    }

    /**
     * Get Organisation(Operator) data
     *
     * @param int $id operator(organisation) ID
     *
     * @return array
     * @throws \RuntimeException
     */
    protected function getOrganisation($id)
    {
        $response = $this->handleQuery(
            \Dvsa\Olcs\Transfer\Query\Organisation\Organisation::create(['id' => $id])
        );

        if (!$response->isOk()) {
            throw new \RuntimeException('Error getting organisation');
        }

        $organisation = $response->getResult();
        $disqualification = $organisation['disqualifications'][0] ?? null;

        $data = [
            'name' => $organisation['name'],
            'id' => null,
        ];
        if ($disqualification !== null) {
            $data['isDisqualified'] = $disqualification['isDisqualified'];
            $data['startDate'] = $disqualification['startDate'];
            $data['period'] = $disqualification['period'];
            $data['notes'] = $disqualification['notes'];
            $data['id'] = $disqualification['id'];
            $data['version'] = $disqualification['version'];
        }

        return $data;
    }

    /**
     * Get Person data
     *
     * @param int $id person ID
     *
     * @return array
     * @throws \RuntimeException
     */
    protected function getPerson($id)
    {
        $response = $this->handleQuery(
            \Dvsa\Olcs\Transfer\Query\Person\Person::create(['id' => $id])
        );

        if (!$response->isOk()) {
            throw new \RuntimeException('Error getting person');
        }

        $person = $response->getResult();
        $disqualification = $person['disqualifications'][0] ?? null;

        $data = [
            'name' => $person['forename'] . ' ' . $person['familyName'],
            'id' => null,
        ];
        if ($disqualification !== null) {
            $data['isDisqualified'] = $disqualification['isDisqualified'];
            $data['startDate'] = $disqualification['startDate'];
            $data['period'] = $disqualification['period'];
            $data['notes'] = $disqualification['notes'];
            $data['id'] = $disqualification['id'];
            $data['version'] = $disqualification['version'];
        }

        return $data;
    }
}
