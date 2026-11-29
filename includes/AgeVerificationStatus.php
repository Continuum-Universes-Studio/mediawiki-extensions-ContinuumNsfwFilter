<?php

namespace ContinuumUniverses\ContinuumNsfwFilter;

final class AgeVerificationStatus {

	public const PENDING = 'pending';
	public const APPROVED = 'approved';
	public const REJECTED = 'rejected';
	public const REVOKED = 'revoked';

	private function __construct() {
	}

	public static function isValid( string $status ): bool {
		return in_array( $status, [
			self::PENDING,
			self::APPROVED,
			self::REJECTED,
			self::REVOKED,
		], true );
	}

	public static function isAllowedTransition( string $from, string $to ): bool {
		return match ( $from ) {
			self::PENDING => in_array( $to, [ self::APPROVED, self::REJECTED ], true ),
			self::APPROVED => $to === self::REVOKED,
			self::REJECTED => $to === self::PENDING,
			self::REVOKED => false,
			default => false,
		};
	}
}
