<?php

namespace ContinuumUniverses\ContinuumNsfwFilter;

use MediaWiki\MediaWikiServices;

return [
	'ContinuumNsfwFilter.AgeVerificationRepository' => static function ( MediaWikiServices $services ): AgeVerificationRepository {
		return new AgeVerificationRepository( $services->getConnectionProvider() );
	},
	'ContinuumNsfwFilter.AgeVerificationReviewerService' => static function ( MediaWikiServices $services ): AgeVerificationReviewerService {
		return new AgeVerificationReviewerService(
			$services->getConnectionProvider(),
			$services->getUserFactory()
		);
	},
	'ContinuumNsfwFilter.AgeVerificationNotifier' => static function ( MediaWikiServices $services ): AgeVerificationNotifier {
		return new AgeVerificationNotifier(
			$services->get( 'ContinuumNsfwFilter.AgeVerificationReviewerService' )
		);
	},
	'ContinuumNsfwFilter.AgeVerificationService' => static function ( MediaWikiServices $services ): AgeVerificationService {
		return new AgeVerificationService(
			$services->get( 'ContinuumNsfwFilter.AgeVerificationRepository' ),
			$services->get( 'ContinuumNsfwFilter.AgeVerificationReviewerService' ),
			$services->getUserGroupManager(),
			$services->getUserFactory(),
			$services->get( 'ContinuumNsfwFilter.AgeVerificationNotifier' )
		);
	},
];
