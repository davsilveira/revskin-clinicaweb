/**
 * Balãozinho escuro sobre um ícone de ação (mesmo visual da lista de Pacientes).
 * O pai precisa ter `group relative`.
 */
export function Balao({ children }) {
    return (
        <span className="absolute bottom-full left-1/2 -translate-x-1/2 mb-1 px-2 py-1 bg-gray-900 text-white text-xs rounded opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-150 pointer-events-none whitespace-nowrap z-10">
            {children}
        </span>
    );
}

/** Folha com "PDF" escrito: não confunde com o ícone de receita (folha com linhas). */
export function IconePdf({ className = 'w-6 h-6' }) {
    return (
        <svg className={className} viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path
                d="M6 2.75h8.25L19.25 7.75V20a1.25 1.25 0 01-1.25 1.25H6A1.25 1.25 0 014.75 20V4A1.25 1.25 0 016 2.75z"
                stroke="currentColor"
                strokeWidth={1.5}
                strokeLinejoin="round"
            />
            <path d="M14 2.75V8h5.25" stroke="currentColor" strokeWidth={1.5} strokeLinejoin="round" />
            <rect x="0.75" y="10" width="22.5" height="9.5" rx="1.25" fill="currentColor" />
            <text
                x="12"
                y="17.6"
                textAnchor="middle"
                fontSize="8"
                fontWeight="700"
                fontFamily="Arial, Helvetica, sans-serif"
                fill="white"
            >
                PDF
            </text>
        </svg>
    );
}
