<?php
// Inputs: $proprietaire (owners sorted by first name), $accountId.
$totalCount = count($proprietaire);
if ($totalCount === 0) {
    echo 'Propriétaire indisponible';
} elseif ($totalCount <= 2) {
    echo 'de ';
    foreach ($proprietaire as $index => $owner) {
        if ($index > 0) echo ' et ';
        echo $owner['id'] == $accountId ? '<strong>&thinsp;vous&thinsp;</strong>' : safe_output($owner['prenom']);
    }
} else {
    echo 'de ';
    $isUserOwner = false;
    foreach ($proprietaire as $owner) {
        if ($owner['id'] == $accountId) {
            $isUserOwner = true;
            break;
        }
    }
    echo $isUserOwner ? '<strong>&thinsp;vous&thinsp;</strong>' : safe_output($proprietaire[0]['prenom']);
    echo ' et ' . ($totalCount - 1) . ' autres';
}
