import { useCallback } from 'react';

// --------------------------------------------------------------------------
// MOBILE MENU CLEANUP
// --------------------------------------------------------------------------

export function useMobileNavigation() {
    const cleanup = useCallback(() => {
        // Remove pointer-events style from body...
        document.body.style.removeProperty('pointer-events');
    }, []);

    return cleanup;
}
