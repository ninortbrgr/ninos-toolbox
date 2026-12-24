CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    username      TEXT NOT NULL UNIQUE COLLATE NOCASE,
    password_hash TEXT NOT NULL,
    is_admin      INTEGER NOT NULL DEFAULT 0,
    created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    name    TEXT NOT NULL COLLATE NOCASE,
    UNIQUE (user_id, name),
    UNIQUE (user_id, id)
);

-- Die Fremdschlüssel enthalten immer die user_id. So kann ein Eintrag auch bei
-- einem Programmierfehler nie auf Kategorien oder Ordner anderer Konten zeigen.
CREATE TABLE folders (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    category_id INTEGER NOT NULL,
    title       TEXT NOT NULL,
    image       TEXT,
    UNIQUE (user_id, id, category_id),
    FOREIGN KEY (user_id, category_id) REFERENCES categories(user_id, id)
);

-- Ein Link im Ordner hat immer die Kategorie des Ordners. Wechselt der Ordner
-- die Kategorie, zieht ON UPDATE CASCADE seine Links mit.
CREATE TABLE links (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    category_id INTEGER NOT NULL,
    folder_id   INTEGER,
    title       TEXT NOT NULL,
    url         TEXT NOT NULL,
    image       TEXT,
    FOREIGN KEY (user_id, category_id) REFERENCES categories(user_id, id),
    FOREIGN KEY (user_id, folder_id, category_id)
        REFERENCES folders(user_id, id, category_id) ON UPDATE CASCADE
);
CREATE INDEX links_by_folder ON links (user_id, folder_id, category_id);
CREATE INDEX links_by_category ON links (user_id, category_id);
CREATE INDEX folders_by_category ON folders (user_id, category_id);

CREATE TABLE login_failures (
    ip       TEXT NOT NULL,
    username TEXT NOT NULL COLLATE NOCASE,
    at       INTEGER NOT NULL
);
CREATE INDEX login_failures_by_ip ON login_failures (ip, at);
