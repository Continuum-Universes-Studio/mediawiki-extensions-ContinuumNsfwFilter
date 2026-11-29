<?php

namespace ContinuumUniverses\ContinuumNsfwFilter;

use MediaWiki\Extension\Notifications\Formatters\EchoEventPresentationModel;
use MediaWiki\SpecialPage\SpecialPage;

class AgeVerificationEchoPresentationModel extends EchoEventPresentationModel {

	public function getIconType() {
		return 'placeholder';
	}

	public function getHeaderMessage() {
		$key = match ( $this->event->getType() ) {
			EchoHooks::REQUEST_EVENT => 'nsfwfilter-echo-age-verification-request-header',
			EchoHooks::APPROVED_EVENT => 'nsfwfilter-echo-age-verification-approved-header',
			EchoHooks::REJECTED_EVENT => 'nsfwfilter-echo-age-verification-rejected-header',
			EchoHooks::REVOKED_EVENT => 'nsfwfilter-echo-age-verification-revoked-header',
			default => 'nsfwfilter-echo-age-verification-request-header',
		};

		if ( $this->event->getType() === EchoHooks::REQUEST_EVENT ) {
			return $this->getMessageWithAgent( $key );
		}

		return $this->msg( $key );
	}

	public function getBodyMessage() {
		$key = match ( $this->event->getType() ) {
			EchoHooks::REQUEST_EVENT => 'nsfwfilter-echo-age-verification-request-body',
			EchoHooks::APPROVED_EVENT => 'nsfwfilter-echo-age-verification-approved-body',
			EchoHooks::REJECTED_EVENT => 'nsfwfilter-echo-age-verification-rejected-body',
			EchoHooks::REVOKED_EVENT => 'nsfwfilter-echo-age-verification-revoked-body',
			default => 'nsfwfilter-echo-age-verification-request-body',
		};

		return $this->msg( $key );
	}

	public function getPrimaryLink() {
		if ( $this->event->getType() === EchoHooks::REQUEST_EVENT ) {
			return [
				'url' => SpecialPage::getTitleFor( 'AgeVerificationQueue' )->getLocalURL(),
				'label' => $this->msg( 'nsfwfilter-ageverification-queue-link' )->text(),
			];
		}

		return [
			'url' => SpecialPage::getTitleFor( 'UserAgeVerification' )->getLocalURL(),
			'label' => $this->msg( 'nsfwfilter-ageverification-user-link' )->text(),
		];
	}
}
