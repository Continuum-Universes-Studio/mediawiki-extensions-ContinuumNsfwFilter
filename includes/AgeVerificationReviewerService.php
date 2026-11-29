<?php

namespace ContinuumUniverses\ContinuumNsfwFilter;

use MediaWiki\User\User;
use MediaWiki\User\UserFactory;
use Wikimedia\Rdbms\IConnectionProvider;

class AgeVerificationReviewerService {

	public const RIGHT = 'nsfwfilter-review-age';

	/**
	 * These are the only groups to which the extension grants the review right.
	 * Permission checks still use the right, not these group names.
	 */
	private const REVIEWER_GROUPS = [
		'ageadmin',
		'sysop',
		'bureaucrat',
		'loremaster',
		'loremaster-supreme',
	];

	public function __construct(
		private readonly IConnectionProvider $connectionProvider,
		private readonly UserFactory $userFactory
	) {
	}

	public function canReview( User $user ): bool {
		return $user->isRegistered() && $user->isAllowed( self::RIGHT );
	}

	/**
	 * PermissionManager has no reverse lookup for users with a right. The group
	 * list is therefore centralized here, then every candidate is checked with
	 * the actual permission right before being returned.
	 *
	 * @return User[]
	 */
	public function getReviewerUsers(): array {
		$db = $this->connectionProvider->getReplicaDatabase();
		$rows = $db->newSelectQueryBuilder()
			->select( 'ug_user' )
			->distinct()
			->from( 'user_groups' )
			->where( [ 'ug_group' => self::REVIEWER_GROUPS ] )
			->caller( __METHOD__ )
			->fetchResultSet();

		$users = [];
		foreach ( $rows as $row ) {
			$user = $this->userFactory->newFromId( (int)$row->ug_user );
			if ( $this->canReview( $user ) ) {
				$users[$user->getId()] = $user;
			}
		}

		return array_values( $users );
	}
}
