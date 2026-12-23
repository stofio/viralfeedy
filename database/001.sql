SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS vf_niche (
 id TINYINT UNSIGNED PRIMARY KEY, label VARCHAR(70) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vf_account (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 handle VARCHAR(30) CHARACTER SET ascii NOT NULL UNIQUE,
 ig_id VARCHAR(40) CHARACTER SET ascii UNIQUE,
 name VARCHAR(190) NOT NULL, source_topic VARCHAR(100) NOT NULL, subtopic VARCHAR(120) NOT NULL,
 country CHAR(2), lang CHAR(2), kind CHAR(1), is_public BOOLEAN NOT NULL,
 niche TINYINT UNSIGNED, state ENUM('active','review','archive') NOT NULL,
 reason VARCHAR(120) NOT NULL, pilot TINYINT UNSIGNED UNIQUE,
 followers BIGINT UNSIGNED, measured DATE, avatar TEXT,
 FOREIGN KEY(niche) REFERENCES vf_niche(id),
 CHECK(state!='active' OR niche IS NOT NULL),
 KEY directory(state,niche,handle), KEY pilot_list(is_public,state,handle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vf_follow (
 user_id BIGINT UNSIGNED NOT NULL, account INT UNSIGNED NOT NULL,
 PRIMARY KEY(user_id,account), KEY audience(account,user_id),
 FOREIGN KEY(account) REFERENCES vf_account(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vf_post (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 media_id VARCHAR(40) CHARACTER SET ascii NOT NULL UNIQUE,
 account INT UNSIGNED NOT NULL, niche TINYINT UNSIGNED NOT NULL,
 format ENUM('image','carousel','reel','video') NOT NULL,
 published DATETIME NOT NULL, observed DATETIME NOT NULL,
 likes BIGINT UNSIGNED, views BIGINT UNSIGNED, comments BIGINT UNSIGNED,
 score DECIMAL(14,4), visible BOOLEAN NOT NULL DEFAULT 1,
 FOREIGN KEY(account) REFERENCES vf_account(id), FOREIGN KEY(niche) REFERENCES vf_niche(id),
 KEY history(account,format,published,id), KEY latest(visible,published,id),
 KEY topical(visible,niche,published,id), KEY trending(visible,score,id),
 KEY niche_score(visible,niche,score,id), KEY format_score(visible,niche,format,score,id),
 KEY most_seen(visible,views,id), KEY most_liked(visible,likes,id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vf_content (
 post BIGINT UNSIGNED PRIMARY KEY, caption MEDIUMTEXT, permalink TEXT NOT NULL,
 thumbnail TEXT, expires DATETIME, KEY refresh_media(expires),
 FOREIGN KEY(post) REFERENCES vf_post(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vf_metric (
 post BIGINT UNSIGNED NOT NULL, observed DATETIME NOT NULL,
 likes BIGINT UNSIGNED, views BIGINT UNSIGNED, comments BIGINT UNSIGNED,
 PRIMARY KEY(post,observed), KEY retention(observed),
 FOREIGN KEY(post) REFERENCES vf_post(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vf_monitor (
 account INT UNSIGNED PRIMARY KEY, hours SMALLINT UNSIGNED NOT NULL,
 due DATETIME NOT NULL, last_ok DATETIME, attempts SMALLINT UNSIGNED DEFAULT 0,
 lease CHAR(32) CHARACTER SET ascii, error VARCHAR(200),
 KEY ready(due,account), CHECK(hours IN(6,24,48,168)),
 FOREIGN KEY(account) REFERENCES vf_account(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vf_control (
 id TINYINT PRIMARY KEY, paused BOOLEAN DEFAULT 1, heartbeat DATETIME, quota TINYINT UNSIGNED,
 CHECK(id=1)
) ENGINE=InnoDB;
INSERT IGNORE INTO vf_control(id) VALUES(1);
CREATE TABLE IF NOT EXISTS vf_event (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, created DATETIME DEFAULT CURRENT_TIMESTAMP,
 action VARCHAR(80) NOT NULL, account INT UNSIGNED, detail VARCHAR(240),
 KEY recent(account,id), KEY by_action(action,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
