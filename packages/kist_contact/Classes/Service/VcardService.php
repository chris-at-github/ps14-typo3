<?php

declare(strict_types=1);

namespace Kist\Contact\Service;

use Kist\Contact\Domain\Model\Contact;

/**
 * vCard 4.0 (RFC 6350) of a contact person, structure as in v12 (jeroendesloovere/vcard)
 */
final readonly class VcardService
{
    private const string LINE_BREAK = "\r\n";

    private const array GENDER = [
        'm' => 'M',
        'f' => 'F',
        'v' => 'O',
    ];

    /**
     * @param string $salutation Translated salutation (prefix of the name)
     */
    public function create(Contact $contact, string $salutation): string
    {
        $lines = [
            'BEGIN:VCARD',
            'VERSION:4.0',
            'KIND:individual',
            'FN:' . $this->escape($this->getFormattedName($contact)),
            'N:' . implode(';', [
                $this->escape($contact->getLastName()),
                $this->escape($contact->getFirstName()),
                '',
                $this->escape($salutation),
                '',
            ]),
        ];

        if ($contact->getCompany() !== '') {
            $lines[] = 'TITLE:' . $this->escape($contact->getCompany());
        }

        $lines[] = 'GENDER:' . (self::GENDER[$contact->getGender()] ?? 'U');

        if ($contact->getEmail() !== '') {
            $lines[] = 'EMAIL;TYPE=work:' . $this->escape($contact->getEmail());
        }

        foreach ([$contact->getPhone(), $contact->getMobile()] as $phone) {
            if ($phone !== '') {
                $lines[] = 'TEL;TYPE=work;VALUE=uri:tel:' . $this->formatPhone($phone);
            }
        }

        $lines[] = 'END:VCARD';

        return implode(self::LINE_BREAK, array_map($this->fold(...), $lines)) . self::LINE_BREAK;
    }

    public function getFilename(Contact $contact): string
    {
        $name = $contact->getLastName() !== '' || $contact->getFirstName() !== ''
            ? $contact->getLastName() . '-' . $contact->getFirstName()
            : $contact->getCompany();

        $name = str_replace(['ä', 'ö', 'ü', 'ß', ' '], ['ae', 'oe', 'ue', 'ss', '-'], mb_strtolower($name));
        $name = trim((string)preg_replace(['/[^0-9a-z\-]/', '/-+/'], ['', '-'], $name), '-');

        return ($name !== '' ? $name : 'contact') . '.vcf';
    }

    private function getFormattedName(Contact $contact): string
    {
        $name = trim($contact->getFirstName() . ' ' . $contact->getLastName());

        return $name !== '' ? $name : $contact->getCompany();
    }

    private function formatPhone(string $phone): string
    {
        return (string)preg_replace(['/[^0-9+\s-]/', '/[\s-]+/'], ['', '-'], trim($phone));
    }

    private function escape(string $value): string
    {
        return str_replace(['\\', ',', ';', "\r\n", "\n"], ['\\\\', '\\,', '\;', '\\n', '\\n'], $value);
    }

    /**
     * Lines longer than 75 octets are folded (RFC 6350, 3.2)
     */
    private function fold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }

        $parts = [];

        while (strlen($line) > 75) {
            $length = 75;

            // do not split a multibyte character
            while ($length > 0 && (ord($line[$length]) & 0xC0) === 0x80) {
                $length--;
            }

            $parts[] = substr($line, 0, $length);
            $line = substr($line, $length);
        }

        $parts[] = $line;

        return implode(self::LINE_BREAK . ' ', $parts);
    }
}
