<?php

declare(strict_types=1);

namespace CommonTest\Form\Elements\Types;

use Common\Form\Elements\Types\Address;
use Common\Form\Elements\Types\PostcodeSearch;
use DMS\PHPUnitExtensions\ArraySubset\Assert;
use Laminas\Form\Element\Text;

/**
 * PostcodeTest
 */
final class PostcodeTest extends \PHPUnit\Framework\TestCase
{
    public function testConstructorPostcodeElement(): void
    {
        $sut = new PostcodeSearch('foo');

        $postcodeElement = $sut->get('postcode');
        $this->assertInstanceOf(Text::class, $postcodeElement);

        $attributes = $postcodeElement->getAttributes();
        $this->assertArraySubsetRecursive(
            [
                'class' => 'short js-input',
                'data-container-class' => 'inline postcode-search__input',
            ],
            $attributes
        );
        $this->assertMatchesRegularExpression('/postcodeInput[0-9]/', $attributes['id']);
    }

    public function testConstructorPostcodeElementNumberIsIncremented(): void
    {
        $sut1 = new PostcodeSearch('foo');
        $sut2 = new PostcodeSearch('bar');

        $this->assertNotEquals(
            $sut1->get('postcode')->getAttributes()['id'],
            $sut2->get('postcode')->getAttributes()['id']
        );
    }

    public function testNullAddressTypeResetsContextualLabels(): void
    {
        $search = new PostcodeSearch('searchPostcode');
        $search->setAddressType(Address::TYPE_HOME);
        $search->setAddressType(null);

        self::assertSame('Address postcode', $search->get('postcode')->getLabel());
        self::assertSame('Find address', $search->get('search')->getLabel());
        self::assertSame(
            ['postcode.error.not-available', 'Enter address manually'],
            $search->get('manual-link')->getTokens()
        );
    }

    private function assertArraySubsetRecursive(array $subset, array $array): void
    {
        foreach ($subset as $key => $value) {
            $this->assertArrayHasKey($key, $array);
            if (is_array($value)) {
                $this->assertArraySubsetRecursive($value, $array[$key]);
            } else {
                $this->assertEquals($value, $array[$key]);
            }
        }
    }
}
