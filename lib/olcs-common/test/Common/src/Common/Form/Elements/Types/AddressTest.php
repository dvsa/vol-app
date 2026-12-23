<?php

declare(strict_types=1);

namespace CommonTest\Common\Form\Elements\Types;

use Common\Form\Elements\Types\Address;
use Common\Form\Elements\Types\PostcodeSearch;
use Laminas\Form\Element\Text;
use Laminas\Form\Fieldset;
use Laminas\Form\Form;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Address::class)]
final class AddressTest extends TestCase
{
    public function testPreparingAddressesConfiguresTheirPostcodeSearches(): void
    {
        $form = new Form('test');
        $types = ['home', 'work', 'correspondence', 'establishment', 'consultant'];
        foreach ($types as $name) {
            $address = new Address($name, [
                'label' => ucfirst($name) . ' address',
                'address_type' => 'postcode.type.' . $name,
            ]);
            $address->add(new PostcodeSearch(new \Laminas\I18n\Translator\Translator(), 'searchPostcode'));
            $form->add($address);
        }

        $form->prepare();

        foreach ($types as $name) {
            $search = $form->get($name)->get('searchPostcode');
            self::assertSame('postcode.type.' . $name, $search->getOption('address_type'));
        }
        self::assertNotSame(
            $form->get('home')->get('searchPostcode')->get('postcode')->getAttribute('id'),
            $form->get('work')->get('searchPostcode')->get('postcode')->getAttribute('id')
        );
    }

    public function testUnlabelledAddressGetsGenericLegendAndSearchLabels(): void
    {
        $form = new Form('test');
        $address = new Address('address');
        $translator = $this->createStub(\Laminas\I18n\Translator\TranslatorInterface::class);
        $translator->method('translate')->willReturnMap([
            ['postcode.input', 'default', null, '%s address postcode'],
            ['postcode.find', 'default', null, 'Find %s address'],
            ['postcode.manual_entry', 'default', null, 'Enter %s address manually'],
        ]);
        $address->add(new PostcodeSearch($translator, 'searchPostcode'));
        $form->add($address);
        $form->prepare();

        self::assertSame('postcode.address.legend', $address->getLabel());
        self::assertNull($address->get('searchPostcode')->getOption('address_type'));
        self::assertSame('Address postcode', $address->get('searchPostcode')->get('postcode')->getLabel());
        self::assertSame('Find address', $address->get('searchPostcode')->get('search')->getLabel());
        self::assertSame(
            ['postcode.error.not-available', 'Enter address manually'],
            $address->get('searchPostcode')->get('manual-link')->getTokens()
        );
    }

    public function testUseNamesAsIdsReplacesFixedIds(): void
    {
        $address = new Address('workAddress');
        $address->add($this->text('addressLine1', 'addressLine1'));
        $address->add($this->text('addressLine2', ''));
        $address->add($this->text('postcode', 'postcode'));

        $search = new Fieldset('searchPostcode');
        $search->add($this->text('postcode', 'postcodeInput1'));
        $address->add($search);

        $address->useNamesAsIds();

        $this->assertSame('workAddress[addressLine1]', $address->get('addressLine1')->getAttribute('id'));
        $this->assertSame('workAddress[postcode]', $address->get('postcode')->getAttribute('id'));
        // fields without a fixed id already render with their names as ids
        $this->assertSame('', $address->get('addressLine2')->getAttribute('id'));
        // the postcode search has its own unique ids
        $this->assertSame('postcodeInput1', $search->get('postcode')->getAttribute('id'));
    }

    private function text(string $name, string $id): Text
    {
        $text = new Text($name);
        $text->setAttribute('id', $id);

        return $text;
    }
}
