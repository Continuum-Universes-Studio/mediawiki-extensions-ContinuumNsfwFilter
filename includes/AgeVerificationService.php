<?php

namespace ContinuumUniverses\ContinuumNsfwFilter;

use InvalidArgumentException;
use MediaWiki\User\User;
use MediaWiki\User\UserGroupManager;
use MediaWiki\User\UserFactory;

class AgeVerificationService {

	/**
	 * Accounts created before the workflow cutoff may convert their existing
	 * Adult Reader status into an attested verification record themselves.
	 */
	private const SELF_VERIFY_REGISTRATION_CUTOFF = '20260808000000';

	public function __construct(
		private readonly AgeVerificationRepository $repository,
		private readonly AgeVerificationReviewerService $reviewerService,
		private readonly UserGroupManager $userGroupManager,
		private readonly UserFactory $userFactory,
		private readonly AgeVerificationNotifier $notifier
	) {
	}

	public function getCurrentState( User $user ): ?object {
		return $this->repository->getLatestForUser( $user );
	}

	public function submit( User $user, bool $attested ): ?object {
		if ( !$user->isRegistered() ) {
			throw new InvalidArgumentException( 'Only registered users may submit age verification.' );
		}
		if ( !$attested ) {
			throw new InvalidArgumentException( 'The age attestation is required.' );
		}

		if ( $this->canSelfVerify( $user ) ) {
			$current = $this->repository->getLatestForUser( $user );
			if ( $current && $current->nav_status === AgeVerificationStatus::PENDING ) {
				$approved = $this->selfApprove( $current, $user );
				if ( $approved ) {
					return $approved;
				}
			}
		}

		$record = $this->repository->createPending( $user->getId() );
		if ( !$record ) {
			return null;
		}

		if ( $this->canSelfVerify( $user ) ) {
			$approved = $this->selfApprove( $record, $user );
			if ( $approved ) {
				return $approved;
			}
		}

		$this->notifier->notifySubmitted( $user );
		return $record;
	}

	private function selfApprove( object $record, User $user ): ?object {
		$approved = $this->repository->transition(
			(int)$record->nav_id,
			AgeVerificationStatus::PENDING,
			AgeVerificationStatus::APPROVED,
			$user->getId(),
			false
		);
		if ( $approved ) {
			// group_granted=false is intentional: Adult Reader already exists.
			$this->notifier->notifyReviewed( $user, AgeVerificationStatus::APPROVED, $user );
		}

		return $approved;
	}

	public function approve( int $id, User $reviewer ): ?object {
		$this->assertReviewer( $reviewer );
		$record = $this->repository->getById( $id );
		if ( !$record || $record->nav_status !== AgeVerificationStatus::PENDING ) {
			return null;
		}
		$isSelfReview = (int)$record->nav_user_id === $reviewer->getId();
		if ( $isSelfReview && !$this->canSelfVerify( $reviewer ) ) {
			throw new InvalidArgumentException( 'Reviewers may not approve their own request.' );
		}

		$target = $this->userFactory->newFromId( (int)$record->nav_user_id );
		if ( !$target || !$target->isRegistered() ) {
			return null;
		}
		$groupGranted = !$isSelfReview && !in_array(
			'adultreader',
			$this->userGroupManager->getUserGroups( $target ),
			true
		);
		$updated = $this->repository->transition(
			$id,
			AgeVerificationStatus::PENDING,
			AgeVerificationStatus::APPROVED,
			$reviewer->getId(),
			$groupGranted
		);
		if ( !$updated ) {
			return null;
		}

		if ( $target && $groupGranted ) {
			$this->userGroupManager->addUserToGroup( $target, 'adultreader' );
		}
		if ( $target ) {
			$this->notifier->notifyReviewed( $target, AgeVerificationStatus::APPROVED, $reviewer );
		}

		return $updated;
	}

	public function reject( int $id, User $reviewer ): ?object {
		$this->assertReviewer( $reviewer );
		$record = $this->repository->getById( $id );
		if ( !$record || $record->nav_status !== AgeVerificationStatus::PENDING ) {
			return null;
		}
		if ( (int)$record->nav_user_id === $reviewer->getId() ) {
			throw new InvalidArgumentException( 'Reviewers may not reject their own request.' );
		}

		$target = $this->userFactory->newFromId( (int)$record->nav_user_id );
		if ( !$target || !$target->isRegistered() ) {
			return null;
		}

		$updated = $this->repository->transition(
			$id,
			AgeVerificationStatus::PENDING,
			AgeVerificationStatus::REJECTED,
			$reviewer->getId()
		);
		if ( !$updated ) {
			return null;
		}

		$this->notifier->notifyReviewed( $target, AgeVerificationStatus::REJECTED, $reviewer );

		return $updated;
	}

	public function revoke( int $id, User $reviewer ): ?object {
		$this->assertReviewer( $reviewer );
		$record = $this->repository->getById( $id );
		if ( !$record || $record->nav_status !== AgeVerificationStatus::APPROVED ) {
			return null;
		}
		if ( (int)$record->nav_user_id === $reviewer->getId() ) {
			throw new InvalidArgumentException( 'Reviewers may not revoke their own request.' );
		}
		$target = $this->userFactory->newFromId( (int)$record->nav_user_id );
		if ( !$target || !$target->isRegistered() ) {
			return null;
		}

		$updated = $this->repository->transition(
			$id,
			AgeVerificationStatus::APPROVED,
			AgeVerificationStatus::REVOKED,
			$reviewer->getId()
		);
		if ( !$updated ) {
			return null;
		}

		if ( (int)$record->nav_group_granted === 1 ) {
			$this->userGroupManager->removeUserFromGroup( $target, 'adultreader' );
		}
		$this->notifier->notifyReviewed( $target, AgeVerificationStatus::REVOKED, $reviewer );

		return $updated;
	}

	private function assertReviewer( User $reviewer ): void {
		if ( !$this->reviewerService->canReview( $reviewer ) ) {
			throw new InvalidArgumentException( 'You are not authorized to review age-verification requests.' );
		}
	}

	public function canSelfVerify( User $user ): bool {
		if ( !in_array( 'adultreader', $this->userGroupManager->getUserGroups( $user ), true ) ) {
			return false;
		}

		$registration = $user->getRegistration();
		// MediaWiki uses null for legacy accounts without a recorded
		// registration timestamp; those accounts predate this cutoff.
		return $registration === null || $registration < self::SELF_VERIFY_REGISTRATION_CUTOFF;
	}
}
