-- Age-verification requests owned by ContinuumNsfwFilter.
CREATE TABLE /*_*/nsfw_age_verification (
  nav_id INTEGER PRIMARY KEY AUTOINCREMENT,
  nav_user_id INTEGER NOT NULL,
  nav_status TEXT NOT NULL,
  nav_attested INTEGER NOT NULL DEFAULT 0,
  nav_submitted TEXT NOT NULL,
  nav_reviewed TEXT DEFAULT NULL,
  nav_reviewer_id INTEGER DEFAULT NULL,
  nav_revoked TEXT DEFAULT NULL,
  nav_revoker_id INTEGER DEFAULT NULL,
  nav_group_granted INTEGER NOT NULL DEFAULT 0,
  nav_created TEXT NOT NULL,
  nav_updated TEXT NOT NULL
);

CREATE INDEX /*i*/nsfw_age_verification_user ON /*_*/nsfw_age_verification (nav_user_id, nav_id);
CREATE INDEX /*i*/nsfw_age_verification_status ON /*_*/nsfw_age_verification (nav_status, nav_submitted);
