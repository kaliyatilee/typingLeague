import type { SVGAttributes } from 'react';

/** Keyliga mark: a keycap with a "K". */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 40 40"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
        >
            <path
                fillRule="evenodd"
                d="M8 3h24a6 6 0 0 1 6 6v18a6 6 0 0 1-6 6v1a3 3 0 0 1-3 3H11a3 3 0 0 1-3-3v-1a6 6 0 0 1-6-6V9a6 6 0 0 1 6-6ZM12 11h4v7.2L23 11h5.4l-8.2 8.3 8.4 9.7h-5.3l-6.1-7.1-1.2 1.2V29h-4Z"
            />
        </svg>
    );
}
