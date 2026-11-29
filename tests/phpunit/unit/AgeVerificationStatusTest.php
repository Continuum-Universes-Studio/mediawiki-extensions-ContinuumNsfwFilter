<?php

namespace ContinuumUniverses\ContinuumNsfwFilter\Tests\Unit;

use ContinuumUniverses\ContinuumNsfwFilter\AgeVerificationStatus;
use MediaWikiUnitTestCase;

class AgeVerificationStatusTest extends MediaWikiUnitTestCase {

	public function testAllowedTransitions(): void {
		$this->assertTrue( AgeVerificationStatus::isAllowedTransition(
			AgeVerificationStatus::PENDING,
			AgeVerificationStatus::APPROVED
		) );
		$this->assertTrue( AgeVerificationStatus::isAllowedTransition(
			AgeVerificationStatus::PENDING,
			AgeVerificationStatus::REJECTED
		) );
		$this->assertTrue( AgeVerificationStatus::isAllowedTransition(
			AgeVerificationStatus::REJECTED,
			AgeVerificationStatus::PENDING
		) );
		$this->assertTrue( AgeVerificationStatus::isAllowedTransition(
			AgeVerificationStatus::APPROVED,
			AgeVerificationStatus::REVOKED
		) );
	}

	/**
	 * @dataProvider provideInvalidTransitions
	 */
	public function testInvalidTransitionsAreRejected( string $from, string $to ): void {
		$this->assertFalse( AgeVerificationStatus::isAllowedTransition( $from, $to ) );
	}

	public static function provideInvalidTransitions(): array {
		return [
			'pending to pending' => [ AgeVerificationStatus::PENDING, AgeVerificationStatus::PENDING ],
			'approved to approved' => [ AgeVerificationStatus::APPROVED, AgeVerificationStatus::APPROVED ],
			'rejected to approved' => [ AgeVerificationStatus::REJECTED, AgeVerificationStatus::APPROVED ],
			'revoked to approved' => [ AgeVerificationStatus::REVOKED, AgeVerificationStatus::APPROVED ],
		];
	}
}
