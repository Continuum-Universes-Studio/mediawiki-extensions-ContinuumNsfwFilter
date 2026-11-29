<?php

namespace ContinuumUniverses\ContinuumNsfwFilter;


class EchoHooks {

	public const CATEGORY = 'nsfwfilter-age-verification';
	public const REQUEST_EVENT = 'nsfwfilter-age-verification-request';
	public const APPROVED_EVENT = 'nsfwfilter-age-verification-approved';
	public const REJECTED_EVENT = 'nsfwfilter-age-verification-rejected';
	public const REVOKED_EVENT = 'nsfwfilter-age-verification-revoked';

	public static function onBeforeCreateEchoEvent(
		array &$notifications,
		array &$notificationCategories,
		array &$icons
	): void {
		$notificationCategories[self::CATEGORY] = [
			'priority' => 3,
			'tooltip' => 'echo-pref-tooltip-nsfwfilter-age-verification',
		];

		foreach ( [
			self::REQUEST_EVENT,
			self::APPROVED_EVENT,
			self::REJECTED_EVENT,
			self::REVOKED_EVENT,
		] as $eventType ) {
			$notifications[$eventType] = [
				'category' => self::CATEGORY,
				'group' => $eventType === self::REQUEST_EVENT ? 'interactive' : 'positive',
				'section' => 'alert',
				'presentation-model' => AgeVerificationEchoPresentationModel::class,
				'icon' => 'placeholder',
				'bundle' => [ 'web' => true, 'email' => true ],
			];
		}
	}

	public static function eventTypeForStatus( string $status ): string {
		return match ( $status ) {
			AgeVerificationStatus::APPROVED => self::APPROVED_EVENT,
			AgeVerificationStatus::REJECTED => self::REJECTED_EVENT,
			AgeVerificationStatus::REVOKED => self::REVOKED_EVENT,
			default => throw new \InvalidArgumentException( 'No Echo event exists for this status.' ),
		};
	}
}
