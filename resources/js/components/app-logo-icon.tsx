import type { SVGAttributes } from 'react';

/**
 * Keyliga mark ("Level-up K"): an indigo keycap whose K's upper arm breaks
 * out of the corner as a yellow arrow. Always drawn in brand colours, so
 * show it on its own rather than inside a coloured tile.
 */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 100 100"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <rect x="18" y="62" width="52" height="24" rx="9" fill="#3730A3" />
            <rect x="6" y="10" width="76" height="66" rx="15" fill="#4F46E5" />
            <rect x="24" y="24" width="11" height="40" rx="2" fill="#FFFFFF" />
            <polygon points="38,51 46,44 64,64 53,64" fill="#FFFFFF" />
            <polygon
                points="29.5,40.3 64.5,13.8 60.3,8.4 82.0,7.9 75.7,28.6 71.5,23.2 36.5,49.7"
                fill="#FBBF24"
            />
        </svg>
    );
}
