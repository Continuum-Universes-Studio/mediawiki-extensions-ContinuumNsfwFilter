<?php

namespace ContinuumUniverses\ContinuumNsfwFilter;

use InvalidArgumentException;
use MediaWiki\Html\Html;
use MediaWiki\MediaWikiServices;
use MediaWiki\SpecialPage\SpecialPage;

class SpecialUserAgeVerification extends SpecialPage {

	public function __construct() {
		parent::__construct( 'UserAgeVerification', 'read' );
	}

	public function execute( $subPage ): void {
		$this->setHeaders();
		$user = $this->getUser();
		if ( !$user->isRegistered() ) {
			$this->getOutput()->redirect( SpecialPage::getTitleFor( 'Userlogin' )->getLocalURL( [
				'returnto' => $this->getPageTitle()->getPrefixedText(),
			] ) );
			return;
		}

		$service = MediaWikiServices::getInstance()->get( 'ContinuumNsfwFilter.AgeVerificationService' );
		$request = $this->getRequest();
		$message = null;
		$messageClass = 'mw-message-box-warning';

		if ( $request->wasPosted() ) {
			if ( !$user->matchEditToken( $request->getVal( 'wpEditToken' ) ) ) {
				$message = $this->msg( 'nsfwfilter-ageverification-invalid-request' )->text();
				$messageClass = 'errorbox';
			} elseif ( !$request->getCheck( 'age_attestation' ) ) {
				$message = $this->msg( 'nsfwfilter-ageverification-attestation-required' )->text();
				$messageClass = 'errorbox';
			} else {
				try {
					$record = $service->submit( $user, true );
					if ( $record ) {
						$messageKey = $record->nav_status === AgeVerificationStatus::APPROVED
							? 'nsfwfilter-ageverification-self-verified'
							: 'nsfwfilter-ageverification-submitted';
						$message = $this->msg( $messageKey )->text();
						$messageClass = 'mw-message-box-success';
					} else {
						$message = $this->msg( 'nsfwfilter-ageverification-cannot-submit' )->text();
						$messageClass = 'errorbox';
					}
				} catch ( InvalidArgumentException $e ) {
					$message = $this->msg( 'nsfwfilter-ageverification-cannot-submit' )->text();
					$messageClass = 'errorbox';
				}
			}
		}

		$state = $service->getCurrentState( $user );
		$out = $this->getOutput();
		$out->addWikiMsg( 'nsfwfilter-ageverification-intro' );
		$out->addHTML( $this->buildStateBlock( $state ) );
		if ( $message !== null ) {
			$out->addHTML( Html::element( 'div', [ 'class' => $messageClass ], $message ) );
		}

		if (
			!$state
			|| $state->nav_status === AgeVerificationStatus::REJECTED
			|| (
				$state->nav_status === AgeVerificationStatus::PENDING
				&& $service->canSelfVerify( $user )
			)
		) {
			$out->addHTML( $this->buildForm() );
		}
	}

	private function buildStateBlock( ?object $state ): string {
		$status = $state ? (string)$state->nav_status : 'not-submitted';
		return Html::rawElement(
			'div',
			[ 'class' => 'mw-message-box mw-message-box-notice nsfw-age-verification-state' ],
			Html::element( 'strong', [], $this->msg( 'nsfwfilter-ageverification-current-state' )->text() ) . ' ' .
			Html::element( 'span', [], $this->msg( 'nsfwfilter-ageverification-status-' . $status )->text() )
		);
	}

	private function buildForm(): string {
		$form = Html::openElement( 'form', [
			'action' => $this->getPageTitle()->getLocalURL(),
			'class' => 'mw-ui-form nsfw-age-verification-form',
			'method' => 'post',
		] );
		$form .= Html::hidden( 'wpEditToken', $this->getUser()->getEditToken() );
		$form .= Html::rawElement(
			'p',
			[],
			Html::element( 'input', [
				'id' => 'age-attestation',
				'name' => 'age_attestation',
				'required' => true,
				'type' => 'checkbox',
				'value' => '1',
			] ) . ' ' .
			Html::element(
				'label',
				[ 'for' => 'age-attestation' ],
				$this->msg( 'nsfwfilter-ageverification-attestation-label' )->text()
			)
		);
		$form .= Html::element(
			'button',
			[
				'class' => 'mw-ui-button mw-ui-progressive',
				'type' => 'submit',
			],
			$this->msg( 'nsfwfilter-ageverification-submit' )->text()
		);

		return $form . Html::closeElement( 'form' );
	}
}
