-- Age-verification requests owned by ContinuumNsfwFilter.
CREATE TABLE /*_*/nsfw_age_verification (
  nav_id int unsigned NOT NULL PRIMARY KEY AUTO_INCREMENT,
  nav_user_id int unsigned NOT NULL,
  nav_status varbinary(16) NOT NULL,
  nav_attested tinyint unsigned NOT NULL DEFAULT 0,
  nav_submitted varbinary(14) NOT NULL,
  nav_reviewed varbinary(14) DEFAULT NULL,
  nav_reviewer_id int unsigned DEFAULT NULL,
  nav_revoked varbinary(14) DEFAULT NULL,
  nav_revoker_id int unsigned DEFAULT NULL,
  nav_group_granted tinyint unsigned NOT NULL DEFAULT 0,
  nav_created varbinary(14) NOT NULL,
  nav_updated varbinary(14) NOT NULL
) /*$wgDBTableOptions*/;

CREATE INDEX /*i*/nsfw_age_verification_user ON /*_*/nsfw_age_verification (nav_user_id, nav_id);
CREATE INDEX /*i*/nsfw_age_verification_status ON /*_*/nsfw_age_verification (nav_status, nav_submitted);
