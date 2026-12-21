<?php

require __DIR__ . '/../../src/Support/Validation.php';
require __DIR__ . '/../../src/Security/ListPermissions.php';

use App\Support\Validation;
use App\Security\ListPermissions;

foreach ([
    [1, true], ['42', true], [0, false], ['-1', false], ['1.0', false], [[], false],
    [str_repeat('9', 30), false],
] as [$value, $expected]) {
    if (Validation::id($value) !== $expected) {
        throw new RuntimeException('Identifier validation regression.');
    }
}
foreach ([['Texte', true], ['  ', false], ["a\0b", false], ["\xff", false], [[], false]] as [$value, $expected]) {
    if (Validation::text($value) !== $expected) {
        throw new RuntimeException('Text validation regression.');
    }
}
foreach ([['x', false], [str_repeat('x', 14), false], [str_repeat('x', 15), true], [str_repeat("\u{00e9}", 15), true], [str_repeat("\u{00e9}", 37), false], ["\xff", false], [str_repeat('x', 72), true], [str_repeat('x', 73), false], ['', false], ["a\0b", false]] as [$value, $expected]) {
    if (Validation::newPassword($value) !== $expected) {
        throw new RuntimeException('Password validation regression.');
    }
    if (!Validation::existingPassword(str_repeat('x', 73)) || Validation::existingPassword("\0")
        || !Validation::email('fixture@example.invalid') || Validation::email([]) || Validation::email('invalid')) {
        throw new RuntimeException('Login or email validation regression.');
    }
}
foreach (['prive', 'limite', 'public'] as $value) {
    if (!Validation::visibility($value)) {
        throw new RuntimeException('List visibility rejected.');
    }
}
foreach (['lecteur', 'moderateur'] as $value) {
    if (!ListPermissions::canShareAs($value)) {
        throw new RuntimeException('Sharing role rejected.');
    }
}
if (Validation::visibility([]) || Validation::visibility('PUBLIC') || ListPermissions::canShareAs('proprietaire')
    || ListPermissions::canShareAs(null)) {
    throw new RuntimeException('Unexpected list validation success.');
}
if (!ListPermissions::isOwner('proprietaire') || ListPermissions::isOwner('moderateur')
    || !ListPermissions::canEditIdeas('proprietaire') || !ListPermissions::canEditIdeas('moderateur')
    || ListPermissions::canEditIdeas('lecteur') || ListPermissions::canEditIdeas(null)
    || ListPermissions::canEditIdeas('unknown')) {
    throw new RuntimeException('List permission regression.');
}
echo "OK shared validation and list permissions\n";
