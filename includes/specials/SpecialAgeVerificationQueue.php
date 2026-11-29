<?php

namespace ContinuumUniverses\ContinuumNsfwFilter;

use InvalidArgumentException;
use MediaWiki\Html\Html;
use MediaWiki\MediaWikiServices;
use MediaWiki\SpecialPage\SpecialPage;

class SpecialAgeVerificationQueue extends SpecialPage {

	public function __construct() {
		parent::__construct( 'AgeVerificationQueue', AgeVerificationReviewerService::RIGHT );
	}

	public function execute( $subPage ): void {
		$this->setHeaders();
		$services = MediaWikiServices::getInstance();
		$service = $services->get( 'ContinuumNsfwFilter.AgeVerificationService' );
		$repository = $services->get( 'ContinuumNsfwFilter.AgeVerificationRepository' );
		$userFactory = $services->getUserFactory();
		$reviewer = $this->getUser();
		$request = $this->getRequest();
		$message = null;
		$messageClass = 'mw-message-box-success';

		if ( $request->wasPosted() ) {
			if ( !$reviewer->matchEditToken( $request->getVal( 'wpEditToken' ) ) ) {
				$message = $this->msg( 'nsfwfilter-ageverification-invalid-request' )->text();
				$messageClass = 'errorbox';
			} else {
				$id = $request->getInt( 'verification_id' );
				$action = $request->getVal( 'age_action', '' );
				try {
					$changed = match ( $action ) {
						'approve' => $service->approve( $id, $reviewer ),
						'reject' => $service->reject( $id, $reviewer ),
						'revoke' => $service->revoke( $id, $reviewer ),
						default => throw new InvalidArgumentException( 'Unknown review action.' ),
					};
					if ( !$changed ) {
						$message = $this->msg( 'nsfwfilter-ageverification-stale-request' )->text();
						$messageClass = 'errorbox';
					} else {
						$message = $this->msg( 'nsfwfilter-ageverification-action-' . $action . '-done' )->text();
					}
				} catch ( InvalidArgumentException $e ) {
					$message = $this->msg( 'nsfwfilter-ageverification-action-failed' )->text();
					$messageClass = 'errorbox';
				}
			}
		}

		$status = $request->getVal( 'status', AgeVerificationStatus::PENDING );
		if ( !in_array( $status, [ AgeVerificationStatus::PENDING, AgeVerificationStatus::APPROVED ], true ) ) {
			$status = AgeVerificationStatus::PENDING;
		}
		$records = $repository->getByStatus( $status );
		$out = $this->getOutput();
		$out->addWikiMsg( 'nsfwfilter-ageverification-queue-intro' );
		if ( $message !== null ) {
			$out->addHTML( Html::element( 'div', [ 'class' => $messageClass ], $message ) );
		}
		$out->addHTML( $this->buildStatusLinks( $status ) );
		$out->addHTML( $this->buildTable( $records, $userFactory ) );
	}

	private function buildStatusLinks( string $status ): string {
		$links = [];
		foreach ( [ AgeVerificationStatus::PENDING, AgeVerificationStatus::APPROVED ] as $candidate ) {
			$links[] = Html::element(
				'a',
				[ 'href' => $this->getPageTitle()->getLocalURL( [ 'status' => $candidate ] ) ],
				$this->msg( 'nsfwfilter-ageverification-status-' . $candidate )->text()
			);
		}

		return Html::rawElement( 'p', [ 'class' => 'nsfw-age-verification-filters' ], implode( ' | ', $links ) );
	}

	private function buildTable( array $records, $userFactory ): string {
		$rows = '';
		foreach ( $records as $record ) {
			$user = $userFactory->newFromId( (int)$record->nav_user_id );
			if ( !$user->isRegistered() ) {
				continue;
			}

			$reviewerId = $record->nav_status === AgeVerificationStatus::REVOKED
				? $record->nav_revoker_id
				: $record->nav_reviewer_id;
			$reviewer = $reviewerId
				? $userFactory->newFromId( (int)$reviewerId )
				: null;
			$reviewerName = $reviewer && $reviewer->isRegistered() ? $reviewer->getName() : '';
			$actions = $this->buildActions( (int)$record->nav_id, (string)$record->nav_status );
			$reviewedAt = $record->nav_status === AgeVerificationStatus::REVOKED
				? $record->nav_revoked
				: $record->nav_reviewed;
			$rows .= Html::rawElement( 'tr', [],
				Html::element( 'td', [], $user->getName() ) .
				Html::element( 'td', [], (string)$record->nav_submitted ) .
				Html::element( 'td', [], $this->msg( 'nsfwfilter-ageverification-status-' . $record->nav_status )->text() ) .
				Html::element( 'td', [], $reviewerName ) .
				Html::element( 'td', [], (string)( $reviewedAt ?? '' ) ) .
				Html::rawElement( 'td', [], $actions )
			);
		}

		if ( $rows === '' ) {
			return Html::element( 'p', [], $this->msg( 'nsfwfilter-ageverification-queue-empty' )->text() );
		}

		$headers = [
			'username',
			'submitted',
			'status',
			'reviewer',
			'reviewed',
			'actions',
		];
		$headerHtml = '';
		foreach ( $headers as $header ) {
			$headerHtml .= Html::element( 'th', [], $this->msg( 'nsfwfilter-ageverification-queue-' . $header )->text() );
		}

		return Html::rawElement( 'table', [ 'class' => 'wikitable nsfw-age-verification-queue' ],
			Html::rawElement( 'thead', [], Html::rawElement( 'tr', [], $headerHtml ) ) .
			Html::rawElement( 'tbody', [], $rows )
		);
	}

	private function buildActions( int $id, string $status ): string {
		$actions = '';
		$availableActions = $status === AgeVerificationStatus::PENDING
			? [ 'approve', 'reject' ]
			: ( $status === AgeVerificationStatus::APPROVED ? [ 'revoke' ] : [] );
		foreach ( $availableActions as $action ) {
			$actions .= $this->buildActionForm( $id, $action );
		}

		return $actions;
	}

	private function buildActionForm( int $id, string $action ): string {
		return Html::rawElement( 'form', [ 'method' => 'post', 'class' => 'nsfw-age-verification-action' ],
			Html::hidden( 'wpEditToken', $this->getUser()->getEditToken() ) .
			Html::hidden( 'verification_id', (string)$id ) .
			Html::hidden( 'age_action', $action ) .
			Html::element( 'button', [ 'class' => 'mw-ui-button', 'type' => 'submit' ],
				$this->msg( 'nsfwfilter-ageverification-action-' . $action )->text() )
		);
	}
}
