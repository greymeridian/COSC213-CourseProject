USE booty_bay_exchange;

START TRANSACTION;

INSERT INTO rulesets (ruleset_id, name) VALUES
    (1, 'PvP'),
    (2, 'Normal'),
    (3, 'Roleplay'),
    (15, 'Roleplay PvP');

INSERT INTO auction_houses (auction_house_id, name) VALUES
    (110, 'Alliance Auction House'),
    (111, 'Alliance Auction House'),
    (112, 'Alliance Auction House'),
    (113, 'Horde Auction House'),
    (114, 'Horde Auction House'),
    (115, 'Horde Auction House'),
    (116, 'Blackwater Auction House'),
    (117, 'Blackwater Auction House'),
    (118, 'Blackwater Auction House'),
    (119, 'Alliance Auction House'),
    (120, 'Horde Auction House'),
    (121, 'Blackwater Auction House'),
    (123, 'Alliance Auction House'),
    (124, 'Horde Auction House'),
    (125, 'Blackwater Auction House');

INSERT INTO markets (ruleset_id, auction_house_id)
SELECT r.ruleset_id, a.auction_house_id
FROM rulesets r
CROSS JOIN auction_houses a
ORDER BY r.ruleset_id, a.auction_house_id;

INSERT INTO item_classes (class_id, name) VALUES
    (0, 'Consumable'),
    (1, 'Container'),
    (2, 'Weapon'),
    (4, 'Armor'),
    (5, 'Reagent'),
    (6, 'Projectile'),
    (7, 'Trade Goods'),
    (9, 'Recipe'),
    (11, 'Quiver'),
    (12, 'Quest'),
    (13, 'Key'),
    (15, 'Miscellaneous'),
    (18, 'WoW Token');

INSERT INTO item_subclasses (class_id, subclass_id, name) VALUES
    (0, 7, 'Bandages'),
    (4, 1, 'Cloth'),
    (7, 6, 'Leather'),
    (7, 10, 'Elemental'),
    (9, 2, 'Tailoring'),
    (9, 8, 'Enchanting'),
    (15, 2, 'Pet');

COMMIT;
