<?php

namespace ContinuumUniverses\ContinuumNsfwFilter;

use InvalidArgumentException;
use MediaWiki\User\UserIdentity;
use Wikimedia\Rdbms\IConnectionProvider;
use Wikimedia\Rdbms\IDatabase;

class AgeVerificationRepository {

	public const TABLE = 'nsfw_age_verification';

	public function __construct( private readonly IConnectionProvider $connectionProvider ) {
	}

	public function getLatestForUser( UserIdentity $user ): ?object {
		return $this->getLatestForUserId( $user->getId() );
	}

	public function getLatestForUserId( int $userId, ?IDatabase $db = null ): ?object {
		$db ??= $this->connectionProvider->getPrimaryDatabase();
		return $db->newSelectQueryBuilder()
			->select( '*' )
			->from( self::TABLE )
			->where( [ 'nav_user_id' => $userId ] )
			->orderBy( 'nav_id', 'DESC' )
			->limit( 1 )
			->caller( __METHOD__ )
			->fetchRow() ?: null;
	}

	public function getPending( int $limit = 200 ): array {
		return $this->getByStatus( AgeVerificationStatus::PENDING, $limit );
	}

	public function getByStatus( string $status, int $limit = 200 ): array {
		if ( !AgeVerificationStatus::isValid( $status ) ) {
			throw new InvalidArgumentException( 'Unknown age verification status.' );
		}
		$db = $this->connectionProvider->getReplicaDatabase();
		return iterator_to_array( $db->newSelectQueryBuilder()
			->select( '*' )
			->from( self::TABLE )
			->where( [ 'nav_status' => $status ] )
			->orderBy( 'nav_submitted', 'ASC' )
			->limit( $limit )
			->caller( __METHOD__ )
			->fetchResultSet(), false );
	}

	public function createPending( int $userId ): ?object {
		if ( $userId <= 0 ) {
			throw new InvalidArgumentException( 'Age verification requests require a registered user.' );
		}

		$dbw = $this->connectionProvider->getPrimaryDatabase();
		$now = wfTimestampNow();
		$dbw->startAtomic( __METHOD__ );
		try {
			// Lock the user row so two submissions cannot both pass the pending check.
			$dbw->newSelectQueryBuilder()
				->select( 'user_id' )
				->from( 'user' )
				->where( [ 'user_id' => $userId ] )
				->forUpdate()
				->caller( __METHOD__ )
				->fetchRow();

			$current = $this->getLatestForUserId( $userId, $dbw );
			if ( $current && $current->nav_status === AgeVerificationStatus::PENDING ) {
				$dbw->endAtomic( __METHOD__ );
				return null;
			}

			if ( $current && !in_array( $current->nav_status, [
				AgeVerificationStatus::REJECTED,
				], true ) ) {
				$dbw->endAtomic( __METHOD__ );
				return null;
			}

			$dbw->newInsertQueryBuilder()
				->insertInto( self::TABLE )
				->row( [
					'nav_user_id' => $userId,
					'nav_status' => AgeVerificationStatus::PENDING,
					'nav_attested' => 1,
					'nav_submitted' => $now,
					'nav_reviewed' => null,
					'nav_reviewer_id' => null,
					'nav_revoked' => null,
					'nav_revoker_id' => null,
					'nav_created' => $now,
					'nav_updated' => $now,
				] )
				->caller( __METHOD__ )
				->execute();
			$id = (int)$dbw->insertId();
			$record = $this->getById( $id, $dbw );
			$dbw->endAtomic( __METHOD__ );
			return $record;
		} catch ( \Throwable $e ) {
			$dbw->cancelAtomic( __METHOD__ );
			throw $e;
		}
	}

	public function getById( int $id, ?IDatabase $db = null ): ?object {
		$db ??= $this->connectionProvider->getPrimaryDatabase();
		return $db->newSelectQueryBuilder()
			->select( '*' )
			->from( self::TABLE )
			->where( [ 'nav_id' => $id ] )
			->limit( 1 )
			->caller( __METHOD__ )
			->fetchRow() ?: null;
	}

	public function transition(
		int $id,
		string $fromStatus,
		string $toStatus,
		int $reviewerId,
		bool $groupGranted = false
	): ?object {
		if ( !AgeVerificationStatus::isValid( $fromStatus ) || !AgeVerificationStatus::isValid( $toStatus ) ) {
			throw new InvalidArgumentException( 'Unknown age verification status.' );
		}
		if ( !AgeVerificationStatus::isAllowedTransition( $fromStatus, $toStatus ) ) {
			throw new InvalidArgumentException( 'Invalid age verification state transition.' );
		}

		$dbw = $this->connectionProvider->getPrimaryDatabase();
		$now = wfTimestampNow();
		$dbw->startAtomic( __METHOD__ );
		try {
			$current = $this->getById( $id, $dbw );
			if ( !$current || $current->nav_status !== $fromStatus ) {
				$dbw->endAtomic( __METHOD__ );
				return null;
			}

			$set = [
				'nav_status' => $toStatus,
				'nav_updated' => $now,
			];
			if ( $toStatus === AgeVerificationStatus::APPROVED || $toStatus === AgeVerificationStatus::REJECTED ) {
				$set['nav_reviewed'] = $now;
				$set['nav_reviewer_id'] = $reviewerId;
				$set['nav_group_granted'] = $groupGranted ? 1 : 0;
			} elseif ( $toStatus === AgeVerificationStatus::REVOKED ) {
				$set['nav_revoked'] = $now;
				$set['nav_revoker_id'] = $reviewerId;
			}

			$dbw->newUpdateQueryBuilder()
				->update( self::TABLE )
				->set( $set )
				->where( [ 'nav_id' => $id, 'nav_status' => $fromStatus ] )
				->caller( __METHOD__ )
				->execute();
			if ( !$dbw->affectedRows() ) {
				$dbw->endAtomic( __METHOD__ );
				return null;
			}

			$updated = $this->getById( $id, $dbw );
			$dbw->endAtomic( __METHOD__ );
			return $updated;
		} catch ( \Throwable $e ) {
			$dbw->cancelAtomic( __METHOD__ );
			throw $e;
		}
	}
}
