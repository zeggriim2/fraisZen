<?php

declare(strict_types=1);

namespace App\Expense\Domain\Service;

use App\Expense\Domain\Enum\ExpenseType;

/**
 * Règles R3 et R3 bis de la copie d'une journée, pour un jour cible donné.
 */
final class DayCopyPolicy
{
    public const SAME_TYPE = 'same_type';
    public const REMOTE_WORK_CONFLICT = 'remote_work_conflict';

    /**
     * @param string[] $sourceTypes           valeurs d'ExpenseType des frais du jour source
     * @param string[] $existingTypesOnTarget valeurs d'ExpenseType des frais déjà présents sur le jour cible
     *
     * @return array<string, string> type source => raison pour laquelle il n'est pas copié
     */
    public function skipReasons(array $sourceTypes, array $existingTypesOnTarget): array
    {
        $travel = ExpenseType::Travel->value;
        $remoteWork = ExpenseType::RemoteWork->value;

        $conflict = (in_array($travel, $sourceTypes, true) && in_array($remoteWork, $existingTypesOnTarget, true))
            || (in_array($remoteWork, $sourceTypes, true) && in_array($travel, $existingTypesOnTarget, true));

        $reasons = [];
        foreach ($sourceTypes as $type) {
            if ($conflict) {
                $reasons[$type] = self::REMOTE_WORK_CONFLICT;
            } elseif (in_array($type, $existingTypesOnTarget, true)) {
                $reasons[$type] = self::SAME_TYPE;
            }
        }

        return $reasons;
    }
}
