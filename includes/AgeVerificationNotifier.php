<?php

namespace ContinuumUniverses\ContinuumNsfwFilter;

use MediaWiki\Notification\RecipientSet;
use MediaWiki\Registration\ExtensionRegistry;
use MediaWiki\User\User;

class AgeVerificationNotifier {

	public function __construct( private readonly AgeVerificationReviewerService $reviewerService ) {
	}

	public function notifySubmitted( User $applicant ): void {
		if ( !ExtensionRegistry::getInstance()->isLoaded( 'Echo' ) ) {
			return;
		}

		$reviewers = $this->reviewerService->getReviewerUsers();
		if ( !$reviewers ) {
			return;
		}

		\EchoEvent::create(
			[
				'type' => EchoHooks::REQUEST_EVENT,
				'agent' => $applicant,
				'extra' => [ 'request-status' => AgeVerificationStatus::PENDING ],
			],
			new RecipientSet( $reviewers )
		);
	}

	public function notifyReviewed( User $applicant, string $status, User $reviewer ): void {
		if ( !ExtensionRegistry::getInstance()->isLoaded( 'Echo' ) ) {
			return;
		}

		\EchoEvent::create(
			[
				'type' => EchoHooks::eventTypeForStatus( $status ),
				'agent' => $reviewer,
				'extra' => [ 'request-status' => $status ],
			],
			new RecipientSet( [ $applicant ] )
		);
	}
}
