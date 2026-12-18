import {
    Anchor,
    CalendarDays,
    CalendarOff,
    CircleHelp,
    Clock,
    ClipboardList,
    Contact,
    House,
    ReceiptEuro,
    Sailboat,
    Settings2,
    UserCog,
    Wrench,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';

/** Icon names sent by the server navigation, mapped to Lucide components. */
const icons: Record<string, LucideIcon> = {
    anchor: Anchor,
    'calendar-days': CalendarDays,
    'calendar-off': CalendarOff,
    'clipboard-list': ClipboardList,
    clock: Clock,
    contact: Contact,
    house: House,
    'receipt-euro': ReceiptEuro,
    sailboat: Sailboat,
    'settings-2': Settings2,
    'user-cog': UserCog,
    wrench: Wrench,
};

export function navIcon(name: string): LucideIcon {
    return icons[name] ?? CircleHelp;
}
