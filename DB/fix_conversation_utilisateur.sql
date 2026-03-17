DROP TABLE IF EXISTS conversation_utilisateur;
CREATE TABLE conversation_utilisateur (
    id_conversation INT NOT NULL,
    id_utilisateur INT NOT NULL,
    PRIMARY KEY (id_conversation, id_utilisateur),
    FOREIGN KEY (id_conversation) REFERENCES conversation(id_conversation),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id)
);
