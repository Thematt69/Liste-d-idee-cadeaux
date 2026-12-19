CREATE TABLE `lic_autorisation` (
  `id` int(11) NOT NULL,
  `id_compte` int(11) NOT NULL,
  `id_liste` int(11) NOT NULL,
  `type` enum('proprietaire','moderateur','lecteur') CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT 'lecteur' COMMENT 'proprietaire - moderateur - lecteur',
  `created_to` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lic_compte` (
  `id` int(11) NOT NULL,
  `prenom` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `motdepasse` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `mail` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `fonction` enum('client','admin') CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT 'client',
  `created_to` datetime NOT NULL DEFAULT current_timestamp(),
  `deleted_to` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lic_connexion` (
  `id` int(11) NOT NULL,
  `id_compte` int(11) NOT NULL,
  `connected_to` datetime NOT NULL DEFAULT current_timestamp(),
  `adresse_ip_v4` varchar(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL COMMENT 'Adresse IP V4'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lic_idee` (
  `id` int(11) NOT NULL,
  `id_liste` int(11) NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `commentaire` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT NULL,
  `lien` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT NULL,
  `is_buy` tinyint(1) NOT NULL DEFAULT 0,
  `buy_from` int(11) DEFAULT NULL,
  `price` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT NULL,
  `created_to` datetime NOT NULL DEFAULT current_timestamp(),
  `deleted_to` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lic_liste` (
  `id` int(11) NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `partage` enum('prive','limite','public') CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT 'prive' COMMENT 'prive - limite - public',
  `lien_partage` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci DEFAULT NULL COMMENT 'sur la page principal via URL GET',
  `created_to` datetime NOT NULL DEFAULT current_timestamp(),
  `deleted_to` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lic_notif` (
  `id` int(11) NOT NULL,
  `id_compte` int(11) NOT NULL,
  `titre` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `etat` enum('non-lu','lu') NOT NULL DEFAULT 'non-lu',
  `created_to` datetime NOT NULL DEFAULT current_timestamp(),
  `deleted_to` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `lic_autorisation`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_compte` (`id_compte`),
  ADD KEY `id_liste` (`id_liste`);

ALTER TABLE `lic_compte`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `mail` (`mail`);

ALTER TABLE `lic_connexion`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_compte` (`id_compte`);

ALTER TABLE `lic_idee`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_liste` (`id_liste`),
  ADD KEY `buy_from` (`buy_from`);

ALTER TABLE `lic_liste`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `lic_notif`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_compte` (`id_compte`);

ALTER TABLE `lic_autorisation`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `lic_compte`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `lic_connexion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `lic_idee`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `lic_liste`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `lic_notif`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `lic_autorisation`
  ADD CONSTRAINT `lic_autorisation_ibfk_1` FOREIGN KEY (`id_compte`) REFERENCES `lic_compte` (`id`),
  ADD CONSTRAINT `lic_autorisation_ibfk_2` FOREIGN KEY (`id_liste`) REFERENCES `lic_liste` (`id`);

ALTER TABLE `lic_connexion`
  ADD CONSTRAINT `lic_connexion_ibfk_1` FOREIGN KEY (`id_compte`) REFERENCES `lic_compte` (`id`);

ALTER TABLE `lic_idee`
  ADD CONSTRAINT `lic_idee_ibfk_1` FOREIGN KEY (`id_liste`) REFERENCES `lic_liste` (`id`),
  ADD CONSTRAINT `lic_idee_ibfk_2` FOREIGN KEY (`buy_from`) REFERENCES `lic_compte` (`id`);

ALTER TABLE `lic_notif`
  ADD CONSTRAINT `lic_notif_ibfk_1` FOREIGN KEY (`id_compte`) REFERENCES `lic_compte` (`id`);
