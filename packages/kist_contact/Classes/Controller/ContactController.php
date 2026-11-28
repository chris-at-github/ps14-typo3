<?php

declare(strict_types=1);

namespace Kist\Contact\Controller;

use Kist\Contact\Domain\Repository\ContactRepository;
use Kist\Contact\Domain\Repository\CountryRepository;
use Kist\Contact\Service\VcardService;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Http\PropagateResponseException;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

final class ContactController extends ActionController
{
    public function __construct(
        private readonly ContactRepository $contactRepository,
        private readonly CountryRepository $countryRepository,
        private readonly VcardService $vcardService,
    ) {}

    /**
     * World map and contact persons per continent and country
     */
    public function listingAction(): ResponseInterface
    {
        $this->view->assignMultiple([
            'record' => $this->getRecord(),
            'contacts' => $this->contactRepository->findAllWithContinentAndCountry(),
        ]);

        return $this->htmlResponse();
    }

    /**
     * Search form; the countries (with postal code check) are passed to JavaScript as JSON
     */
    public function formAction(): ResponseInterface
    {
        $this->view->assignMultiple([
            'record' => $this->getRecord(),
            'countries' => json_encode($this->countryRepository->findAllWithLocations(), JSON_THROW_ON_ERROR | JSON_FORCE_OBJECT),
        ]);

        return $this->htmlResponse();
    }

    /**
     * Search result (AJAX request of the form)
     */
    public function searchAction(int $country = 0, ?string $zip = null): ResponseInterface
    {
        $zip = $zip !== null ? trim($zip) : null;

        $this->view->assign(
            'contacts',
            $country > 0 ? $this->contactRepository->findByLocation($country, $zip !== '' ? $zip : null) : [],
        );

        return $this->htmlResponse();
    }

    public function vcardAction(int $contact = 0): ResponseInterface
    {
        $contact = $this->contactRepository->findOneForVcard($contact);

        if ($contact === null) {
            throw new PropagateResponseException($this->responseFactory->createResponse(404), 404);
        }

        $salutation = $contact->getGender() !== ''
            ? (string)LocalizationUtility::translate('contact.salutation.' . $contact->getGender(), 'KistContact')
            : '';

        $response = $this->responseFactory->createResponse()
            ->withHeader('Content-Type', 'text/vcard; charset=utf-8')
            ->withHeader('Content-Disposition', 'attachment; filename=' . $this->vcardService->getFilename($contact))
            ->withHeader('Cache-Control', 'private, no-store')
            ->withBody($this->streamFactory->createStream($this->vcardService->create($contact, $salutation)));

        // Deliver the file directly instead of embedding it into the page
        throw new PropagateResponseException($response, 200);
    }

    /**
     * @return array<string, mixed>
     */
    private function getRecord(): array
    {
        $contentObject = $this->request->getAttribute('currentContentObject');

        return $contentObject instanceof ContentObjectRenderer ? $contentObject->data : [];
    }
}
