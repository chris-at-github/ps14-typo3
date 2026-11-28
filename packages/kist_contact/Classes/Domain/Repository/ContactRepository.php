<?php

declare(strict_types=1);

namespace Kist\Contact\Domain\Repository;

use Kist\Contact\Domain\Model\Contact;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 * @extends Repository<Contact>
 */
class ContactRepository extends Repository
{
    /**
     * Contact persons with continent and country, grouped in the template by continent
     *
     * @return QueryResultInterface<int, Contact>
     */
    public function findAllWithContinentAndCountry(): QueryResultInterface
    {
        $query = $this->createQuery();
        $query->matching(
            $query->logicalAnd(
                $query->logicalNot($query->equals('continent', 0)),
                $query->logicalNot($query->equals('countryCategory', 0)),
            ),
        );
        $query->setOrderings([
            'continent.sorting' => QueryInterface::ORDER_ASCENDING,
            'countryCategory.sorting' => QueryInterface::ORDER_ASCENDING,
        ]);

        return $query->execute();
    }

    /**
     * Contact persons responsible for a country and (if the country checks postal codes) a postal code
     *
     * @return QueryResultInterface<int, Contact>
     */
    public function findByLocation(int $country, ?string $zip): QueryResultInterface
    {
        $query = $this->createDefaultLanguageQuery();
        $constraints = [
            $query->equals('locations.country', $country),
        ];

        if ($zip !== null) {
            $constraints[] = $query->equals('locations.zip', $zip);
        }

        $query->matching($query->logicalAnd(...$constraints));

        return $query->execute();
    }

    /**
     * Contact person of the vCard link (uid of the default language record, see findByLocation())
     */
    public function findOneForVcard(int $uid): ?Contact
    {
        $query = $this->createDefaultLanguageQuery();
        $query->matching($query->equals('uid', $uid));

        $contact = $query->execute()->getFirst();

        return $contact instanceof Contact ? $contact : null;
    }

    /**
     * The postal code areas exist only in the default language: without the language restriction the join works
     * for every language (as in v12), contact persons without translation are shown in the default language
     * (mixed overlay instead of the strict fallback of the site language)
     *
     * @return QueryInterface<Contact>
     */
    private function createDefaultLanguageQuery(): QueryInterface
    {
        $query = $this->createQuery();
        $querySettings = $query->getQuerySettings();
        $languageAspect = $querySettings->getLanguageAspect();
        $querySettings->setRespectSysLanguage(false);
        $querySettings->setLanguageAspect(new LanguageAspect(
            $languageAspect->getId(),
            $languageAspect->getContentId(),
            LanguageAspect::OVERLAYS_MIXED,
        ));

        return $query;
    }
}
