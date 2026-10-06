-- Widen the password columns so password_hash() output fits.
-- bcrypt hashes are exactly 60 characters; the old columns (varchar(20)/(50))
-- would silently truncate or reject them. Run this ONCE on the existing
-- database before/with the password_hash migration (see inc/db.php).
-- Widening a varchar column never loses data, so it is safe to re-run.

ALTER TABLE `lib_registration` MODIFY `password` varchar(255) NOT NULL;
ALTER TABLE `std_registration` MODIFY `password` varchar(255) NOT NULL;
ALTER TABLE `t_registration`   MODIFY `password` varchar(255) NOT NULL;
