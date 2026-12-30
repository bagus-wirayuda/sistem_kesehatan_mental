DELETE FROM users WHERE local_demo=1 AND id NOT IN (SELECT user_id FROM screenings) AND id NOT IN (SELECT actor FROM revisions);
