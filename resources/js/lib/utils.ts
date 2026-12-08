import { type ClassValue, clsx } from 'clsx';
import { twMerge } from 'tailwind-merge';

// --------------------------------------------------------------------------
// CLASS NAME MERGING
// --------------------------------------------------------------------------

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}
