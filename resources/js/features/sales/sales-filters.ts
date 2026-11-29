import {
    Building03Icon,
    DeliveryTruck01Icon,
} from '@hugeicons/core-free-icons';
import type { TFunction } from 'i18next';

import type { FilterDefinition } from '@/components/filter-chip';

import type { SalesPageProps } from './types';

/**
 * The sales list's filter chips (MW-1.2 4103:43817): «الفرع» for the owner (the first branch by default) and
 * «الاستلام» (handed over, or confirmed and still to collect); the period chip is the FilterBar's own.
 */
export function salesFilters(
    t: TFunction,
    branches: SalesPageProps['branches'],
): FilterDefinition[] {
    const pickup: FilterDefinition = {
        key: 'pickup',
        label: t('table.pickup'),
        icon: DeliveryTruck01Icon,
        allLabel: t('table.all'),
        options: ['handed_over', 'awaiting_pickup'].map((key) => ({
            value: key,
            label: t(`table.pickup_${key}`),
        })),
    };

    return branches.length === 0
        ? [pickup]
        : [
              {
                  key: 'branch',
                  label: t('table.branch'),
                  icon: Building03Icon,
                  allLabel: branches[0]?.name ?? '',
                  options: branches.map((branch) => ({
                      value: branch.public_id,
                      label: branch.name,
                  })),
              },
              pickup,
          ];
}
