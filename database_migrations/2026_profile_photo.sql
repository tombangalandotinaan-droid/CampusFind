USE campusfind;

SET @has_profile_photo := (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'profile_photo'
);

SET @add_profile_photo := IF(
  @has_profile_photo = 0,
  'ALTER TABLE users ADD COLUMN profile_photo VARCHAR(255) DEFAULT NULL COMMENT ''Relative path to uploaded profile image'' AFTER password',
  'SELECT 1'
);

PREPARE profile_photo_migration FROM @add_profile_photo;
EXECUTE profile_photo_migration;
DEALLOCATE PREPARE profile_photo_migration;
