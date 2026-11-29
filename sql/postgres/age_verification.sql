-- Age-verification requests owned by ContinuumNsfwFilter.
CREATE TABLE /*_*/nsfw_age_verification (
  nav_id SERIAL PRIMARY KEY,
  nav_user_id INTEGER NOT NULL,
  nav_status varchar(16) NOT NULL,
  nav_attested SMALLINT NOT NULL DEFAULT 0,
  nav_submitted varchar(14) NOT NULL,
  nav_reviewed varchar(14) DEFAULT NULL,
  nav_reviewer_id INTEGER DEFAULT NULL,
  nav_revoked varchar(14) DEFAULT NULL,
  nav_revoker_id INTEGER DEFAULT NULL,
  nav_group_granted SMALLINT NOT NULL DEFAULT 0,
  nav_created varchar(14) NOT NULL,
  nav_updated varchar(14) NOT NULL
);

CREATE INDEX /*i*/nsfw_age_verification_user ON /*_*/nsfw_age_verification (nav_user_id, nav_id);
CREATE INDEX /*i*/nsfw_age_verification_status ON /*_*/nsfw_age_verification (nav_status, nav_submitted);
