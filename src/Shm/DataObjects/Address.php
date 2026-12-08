<?php

namespace Webatvantage\Bpost\Api\Shm\DataObjects;

use Webatvantage\Bpost\Api\Contracts\XmlDeserializable;
use Webatvantage\Bpost\Api\Contracts\XmlNamespace;
use Webatvantage\Bpost\Api\Contracts\XmlSerializable;
use Webatvantage\Bpost\Api\Exceptions\InvalidArgumentException;
use Webatvantage\Bpost\Api\Exceptions\InvalidLengthException;
use Webatvantage\Bpost\Api\Exceptions\InvalidValueException;
use Webatvantage\Bpost\Api\Shm\Enums\ShmNamespace;
use Webatvantage\Bpost\Api\Support\Validate;
use Webatvantage\Bpost\Api\Support\XmlElement;

/**
 * A postal address.
 *
 * The element itself is named by the subclass — a pick-up point's address is <pugoAddress>, a
 * locker's is <parcelsDepotAddress> — but the children are always in the common namespace.
 *
 * The same element sits in a different namespace depending on the box it appears in: pugoAddress
 * is unprefixed inside atBpost and international: inside atIntlPugo.
 */
class Address implements XmlDeserializable, XmlSerializable
{
	protected const string TAG_NAME = 'address';

	protected const ?XmlNamespace TAG_NAMESPACE = ShmNamespace::Common;

	public private(set) ?string $streetName = null;

	public private(set) ?string $number = null;

	public private(set) ?string $box = null;

	public private(set) ?string $postalCode = null;

	public private(set) ?string $locality = null;

	public private(set) string $countryCode = 'BE';

	/**
	 * @throws InvalidLengthException
	 */
	public function streetName(string $streetName): static
	{
		$this->streetName = Validate::maxLength('streetName', $streetName, 40);

		return $this;
	}

	/**
	 * @throws InvalidLengthException
	 */
	public function number(string|int $number): static
	{
		$this->number = Validate::maxLength('number', (string)$number, 8);

		return $this;
	}

	/**
	 * bpost documents a maximum of 8 here, but accepts 9 in practice and the library has relied on
	 * that since 3.7; see commits a7bdb27 and a97d061.
	 *
	 * The value is trimmed, and a box that is only whitespace is left out: the XSD requires at least
	 * one character that is not a space and bpost refuses the whole order otherwise.
	 *
	 * @throws InvalidLengthException
	 */
	public function box(string|int $box): static
	{
		$box = trim((string)$box);

		$this->box = $box !== '' ? Validate::maxLength('box', $box, 9) : null;

		return $this;
	}

	/**
	 * @throws InvalidLengthException
	 */
	public function postalCode(string|int $postalCode): static
	{
		$this->postalCode = Validate::maxLength('postalCode', (string)$postalCode, 40);

		return $this;
	}

	/**
	 * @throws InvalidLengthException
	 */
	public function locality(string $locality): static
	{
		$this->locality = Validate::maxLength('locality', $locality, 40);

		return $this;
	}

	/**
	 * @throws InvalidValueException
	 */
	public function countryCode(string $countryCode): static
	{
		$this->countryCode = Validate::countryCode('countryCode', $countryCode);

		return $this;
	}

	/**
	 * @throws InvalidArgumentException
	 */
	public function toXml(XmlElement $parent, ?XmlNamespace $namespace = null): XmlElement
	{
		$address = $parent->appendElement(static::TAG_NAME, $namespace ?? static::TAG_NAMESPACE);

		$address->appendText('streetName', $this->streetName, ShmNamespace::Common);
		$address->appendText('number', $this->number, ShmNamespace::Common);
		$address->appendText('box', $this->box, ShmNamespace::Common);
		$address->appendText('postalCode', $this->postalCode, ShmNamespace::Common);
		$address->appendText('locality', $this->locality, ShmNamespace::Common);
		$address->appendText('countryCode', $this->countryCode, ShmNamespace::Common);

		return $address;
	}

	public static function fromXml(XmlElement $xml): static
	{
		$address = new static();

		$address->streetName = $xml->text('streetName');
		$address->number = $xml->text('number');
		$address->box = $xml->text('box');
		$address->postalCode = $xml->text('postalCode');
		$address->locality = $xml->text('locality');
		$address->countryCode = strtoupper($xml->text('countryCode') ?? $address->countryCode);

		return $address;
	}
}
